<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api, sessao, ErroApi, type Ideia } from '../lib/api'
import { ROTULO_STATUS, STATUS, tempoRelativo, type Status } from '../lib/formatos'
import EstadoTela from '../components/EstadoTela.vue'

const logado = ref(!!sessao.token())
const senha = ref('')
const entrando = ref(false)
const erroLogin = ref('')

const ideias = ref<Ideia[]>([])
const carregando = ref(false)
const erro = ref('')
const salvando = ref<number | null>(null)

async function entrar() {
  erroLogin.value = ''
  entrando.value = true
  try {
    await api.entrar(senha.value)
    senha.value = ''
    logado.value = true
    await carregar()
  } catch (e) {
    erroLogin.value = e instanceof Error ? e.message : 'Não foi possível entrar.'
  } finally {
    entrando.value = false
  }
}

function sair() {
  sessao.sair()
  logado.value = false
  ideias.value = []
}

async function carregar() {
  carregando.value = true
  erro.value = ''
  try {
    ideias.value = (await api.listar({ ordem: 'recentes' })).ideias
  } catch (e) {
    erro.value = e instanceof Error ? e.message : 'Erro desconhecido.'
  } finally {
    carregando.value = false
  }
}

function tratarErro(e: unknown) {
  if (e instanceof ErroApi && e.status === 401) {
    sair()
    erroLogin.value = e.message
  } else {
    erro.value = e instanceof Error ? e.message : 'Erro desconhecido.'
  }
}

async function mudar(ideia: Ideia, status: Status) {
  salvando.value = ideia.id
  try {
    const { ideia: atualizada } = await api.mudarStatus(ideia.id, status)
    Object.assign(ideia, atualizada)
  } catch (e) {
    tratarErro(e)
  } finally {
    salvando.value = null
  }
}

async function excluir(ideia: Ideia) {
  if (!confirm(`Excluir a ideia "${ideia.titulo}"? Votos e comentários também somem.`)) return
  salvando.value = ideia.id
  try {
    await api.excluir(ideia.id)
    ideias.value = ideias.value.filter((i) => i.id !== ideia.id)
  } catch (e) {
    tratarErro(e)
  } finally {
    salvando.value = null
  }
}

onMounted(() => {
  if (logado.value) carregar()
})
</script>

<template>
  <section v-if="!logado" class="login">
    <p class="rotulo-mono">Área restrita</p>
    <h1>Entrar como administrador</h1>
    <p class="login__sub">Use a senha definida na variável <code>ADMIN_SENHA</code> do servidor.</p>
    <form class="login__form" @submit.prevent="entrar">
      <div class="campo">
        <label for="senha">Senha</label>
        <input id="senha" v-model="senha" type="password" autocomplete="current-password" required />
      </div>
      <p v-if="erroLogin" class="erro" role="alert">{{ erroLogin }}</p>
      <button type="submit" class="botao botao--primario" :disabled="entrando || !senha">{{ entrando ? 'Entrando…' : 'Entrar' }}</button>
    </form>
  </section>

  <section v-else class="painel">
    <header class="painel__topo">
      <div>
        <p class="rotulo-mono">Administração</p>
        <h1>Moderar ideias</h1>
      </div>
      <button type="button" class="botao" @click="sair">Sair</button>
    </header>

    <EstadoTela v-if="carregando && !ideias.length" tipo="carregando" />
    <EstadoTela v-else-if="erro" tipo="erro" :mensagem="erro" @tentar-de-novo="carregar" />
    <EstadoTela v-else-if="!ideias.length" tipo="vazio" mensagem="Quando chegarem sugestões, elas aparecem aqui." />

    <div v-else class="tabela" role="table" aria-label="Ideias">
      <div v-for="ideia in ideias" :key="ideia.id" class="linha" role="row" :class="{ 'linha--salvando': salvando === ideia.id }">
        <div class="linha__info" role="cell">
          <RouterLink :to="{ name: 'ideia', params: { id: ideia.id } }" class="linha__titulo">{{ ideia.titulo }}</RouterLink>
          <span class="linha__meta">{{ ideia.votos }} votos · {{ ideia.comentarios }} coment. · {{ tempoRelativo(ideia.criadoEm) }}</span>
        </div>
        <div class="linha__acoes" role="cell">
          <label class="sr" :for="`status-${ideia.id}`">Status de {{ ideia.titulo }}</label>
          <select
            :id="`status-${ideia.id}`"
            class="seletor"
            :value="ideia.status"
            :style="{ '--cor': `var(--st-${ideia.status})` }"
            :disabled="salvando === ideia.id"
            @change="mudar(ideia, ($event.target as HTMLSelectElement).value as Status)"
          >
            <option v-for="s in STATUS" :key="s" :value="s">{{ ROTULO_STATUS[s] }}</option>
          </select>
          <button type="button" class="excluir" :aria-label="`Excluir ${ideia.titulo}`" :disabled="salvando === ideia.id" @click="excluir(ideia)">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.sr {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
}
.login {
  max-width: 420px;
  display: grid;
  gap: 12px;
}
.login h1 {
  font-size: 34px;
  font-weight: 800;
}
.login__sub {
  color: var(--texto-2);
}
.login__sub code {
  font-family: var(--f-mono);
  font-size: 14px;
  color: var(--amarelo);
}
.login__form {
  display: grid;
  gap: 14px;
  margin-top: 12px;
}
.erro {
  color: var(--st-recusada);
  font-size: 14px;
}
.painel__topo {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 16px;
  margin-bottom: 28px;
}
.painel__topo h1 {
  font-size: clamp(30px, 5vw, 44px);
  font-weight: 800;
  margin-top: 6px;
}
.tabela {
  display: grid;
  border: 1px solid var(--linha);
  border-radius: var(--raio);
  overflow: hidden;
}
.linha {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 16px;
  background: var(--superficie);
  transition: opacity 160ms ease;
}
.linha + .linha {
  border-top: 1px solid var(--linha);
}
.linha--salvando {
  opacity: 0.55;
}
.linha__info {
  flex: 1;
  min-width: 0;
  display: grid;
  gap: 2px;
}
.linha__titulo {
  font-weight: 600;
  text-decoration: none;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.linha__titulo:hover {
  color: var(--amarelo);
}
.linha__meta {
  font-family: var(--f-mono);
  font-size: 12px;
  color: var(--texto-3);
}
.linha__acoes {
  display: flex;
  gap: 8px;
  align-items: center;
}
.seletor {
  min-height: 38px;
  padding: 0 12px;
  border-radius: 999px;
  border: 1px solid color-mix(in srgb, var(--cor) 45%, transparent);
  background: color-mix(in srgb, var(--cor) 10%, var(--fundo-2));
  color: var(--cor);
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
}
.seletor option {
  color: var(--texto);
  background: var(--fundo-2);
}
.excluir {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  border: 1px solid var(--linha);
  background: transparent;
  color: var(--texto-3);
  cursor: pointer;
  transition: color 160ms ease, border-color 160ms ease;
}
.excluir:hover {
  color: var(--st-recusada);
  border-color: var(--st-recusada);
}
.excluir svg {
  width: 18px;
  height: 18px;
}
@media (max-width: 560px) {
  .linha {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .linha__titulo {
    white-space: normal;
  }
  .seletor {
    flex: 1;
  }
}
</style>

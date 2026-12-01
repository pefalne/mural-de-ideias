<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { api, ErroApi, sessao, type Comentario, type Ideia } from '../lib/api'
import { alternarVoto } from '../lib/votos'
import { dataPorExtenso, plural, STATUS, ROTULO_STATUS, tempoRelativo, type Status } from '../lib/formatos'
import BotaoVoto from '../components/BotaoVoto.vue'
import SeloStatus from '../components/SeloStatus.vue'
import EstadoTela from '../components/EstadoTela.vue'

const props = defineProps<{ id: number }>()
const rota = useRoute()

const ideia = ref<Ideia | null>(null)
const comentarios = ref<Comentario[]>([])
const carregando = ref(true)
const erro = ref('')
const naoEncontrada = ref(false)
const votando = ref(false)
const ehAdmin = computed(() => !!sessao.token())
const recemCriada = computed(() => rota.query.nova === '1')

const form = reactive({ texto: '', autor: '' })
const comentando = ref(false)
const erroComentario = ref('')

async function carregar() {
  carregando.value = true
  erro.value = ''
  naoEncontrada.value = false
  try {
    const dados = await api.buscar(props.id)
    ideia.value = dados.ideia
    comentarios.value = dados.comentarios
    document.title = `${dados.ideia.titulo} · Mural de Ideias`
  } catch (e) {
    if (e instanceof ErroApi && e.status === 404) naoEncontrada.value = true
    else erro.value = e instanceof Error ? e.message : 'Erro desconhecido.'
  } finally {
    carregando.value = false
  }
}
watch(() => props.id, carregar, { immediate: true })

async function votar() {
  if (!ideia.value || votando.value) return
  votando.value = true
  try {
    await alternarVoto(ideia.value)
  } catch (e) {
    erro.value = e instanceof Error ? e.message : 'Não foi possível votar.'
  } finally {
    votando.value = false
  }
}

async function comentar() {
  if (!ideia.value) return
  erroComentario.value = ''
  if (form.texto.trim().length < 2) {
    erroComentario.value = 'Escreva pelo menos 2 caracteres.'
    return
  }
  comentando.value = true
  try {
    const { comentario } = await api.comentar(ideia.value.id, { ...form })
    comentarios.value.push(comentario)
    ideia.value.comentarios++
    form.texto = ''
  } catch (e) {
    erroComentario.value = e instanceof Error ? e.message : 'Não foi possível comentar.'
  } finally {
    comentando.value = false
  }
}

async function mudarStatus(novo: Status) {
  if (!ideia.value) return
  try {
    const { ideia: atualizada } = await api.mudarStatus(ideia.value.id, novo)
    ideia.value = { ...atualizada, votei: ideia.value.votei }
  } catch (e) {
    erro.value = e instanceof Error ? e.message : 'Não foi possível mudar o status.'
  }
}
</script>

<template>
  <RouterLink to="/" class="voltar">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
    Todas as ideias
  </RouterLink>

  <EstadoTela v-if="carregando && !ideia" tipo="carregando" />
  <EstadoTela v-else-if="naoEncontrada" tipo="vazio" titulo="Ideia não encontrada" mensagem="Ela pode ter sido removida ou o link está errado.">
    <RouterLink to="/" class="botao">Ver o mural</RouterLink>
  </EstadoTela>
  <EstadoTela v-else-if="erro && !ideia" tipo="erro" :mensagem="erro" @tentar-de-novo="carregar" />

  <article v-else-if="ideia" class="ideia">
    <p v-if="recemCriada" class="aviso" role="status">Ideia publicada. Compartilhe o link para juntar votos.</p>

    <header class="ideia__topo">
      <BotaoVoto :votos="ideia.votos" :votei="ideia.votei" :desabilitado="votando" @alternar="votar" />
      <div class="ideia__titulos">
        <SeloStatus :status="ideia.status" />
        <h1>{{ ideia.titulo }}</h1>
        <p class="ideia__meta">
          Enviada por <strong>{{ ideia.autor || 'Anônimo' }}</strong> em {{ dataPorExtenso(ideia.criadoEm) }}
          <template v-if="ideia.concluidaEm"> · lançada em {{ dataPorExtenso(ideia.concluidaEm) }}</template>
        </p>
      </div>
    </header>

    <p v-if="ideia.descricao" class="ideia__descricao">{{ ideia.descricao }}</p>
    <p v-else class="ideia__descricao ideia__descricao--vazia">Sem detalhes adicionais.</p>

    <p v-if="erro" class="erro-inline" role="alert">{{ erro }}</p>

    <section v-if="ehAdmin" class="painel-admin" aria-label="Controles do administrador">
      <span class="rotulo-mono">Administração · status</span>
      <div class="painel-admin__botoes">
        <button
          v-for="s in STATUS"
          :key="s"
          type="button"
          class="botao"
          :aria-pressed="ideia.status === s"
          :class="{ 'botao--primario': ideia.status === s }"
          @click="mudarStatus(s)"
        >
          {{ ROTULO_STATUS[s] }}
        </button>
      </div>
    </section>

    <section class="conversa" aria-labelledby="titulo-comentarios">
      <h2 id="titulo-comentarios">{{ plural(ideia.comentarios, 'comentário', 'comentários') }}</h2>

      <ol v-if="comentarios.length" class="comentarios">
        <li v-for="c in comentarios" :key="c.id" class="comentario" :class="{ 'comentario--equipe': c.doAdmin }">
          <div class="comentario__cabeca">
            <strong>{{ c.autor || 'Anônimo' }}</strong>
            <span v-if="c.doAdmin" class="comentario__selo">Equipe</span>
            <span class="comentario__quando">{{ tempoRelativo(c.criadoEm) }}</span>
          </div>
          <p class="comentario__texto">{{ c.texto }}</p>
        </li>
      </ol>
      <p v-else class="sem-comentarios">Ninguém comentou ainda. Conte por que essa ideia faz diferença para você.</p>

      <form class="comentar" novalidate @submit.prevent="comentar">
        <div class="campo">
          <label for="comentario">Seu comentário</label>
          <textarea id="comentario" v-model="form.texto" maxlength="1000" placeholder="Escreva com respeito. Exemplos de uso ajudam muito." />
          <span class="contador">{{ form.texto.length }}/1000</span>
        </div>
        <div class="comentar__linha">
          <div class="campo">
            <label for="nome-comentario">Nome <span class="opcional">(opcional)</span></label>
            <input id="nome-comentario" v-model="form.autor" maxlength="60" :placeholder="ehAdmin ? 'Equipe' : 'Anônimo'" />
          </div>
          <button type="submit" class="botao botao--primario" :disabled="comentando">{{ comentando ? 'Enviando…' : 'Comentar' }}</button>
        </div>
        <p v-if="erroComentario" class="erro-inline" role="alert">{{ erroComentario }}</p>
      </form>
    </section>
  </article>
</template>

<style scoped>
.voltar {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 28px;
  color: var(--texto-2);
  text-decoration: none;
  font-weight: 600;
  font-size: 15px;
}
.voltar:hover {
  color: var(--amarelo);
}
.voltar svg {
  width: 18px;
  height: 18px;
}
.ideia {
  display: grid;
  gap: 28px;
  max-width: 760px;
}
.aviso {
  padding: 12px 16px;
  border-radius: var(--raio-pequeno);
  background: var(--amarelo-sombra);
  border: 1px solid color-mix(in srgb, var(--amarelo) 35%, transparent);
  color: var(--amarelo);
  font-weight: 600;
}
.ideia__topo {
  display: flex;
  gap: 20px;
  align-items: flex-start;
}
.ideia__titulos {
  display: grid;
  gap: 12px;
  justify-items: start;
  min-width: 0;
}
.ideia__titulos h1 {
  font-size: clamp(28px, 5vw, 42px);
  font-weight: 800;
  overflow-wrap: anywhere;
}
.ideia__meta {
  color: var(--texto-3);
  font-size: 14.5px;
}
.ideia__meta strong {
  color: var(--texto-2);
}
.ideia__descricao {
  font-size: 17.5px;
  color: var(--texto);
  white-space: pre-line;
  overflow-wrap: anywhere;
  padding-left: 20px;
  border-left: 3px solid var(--amarelo);
}
.ideia__descricao--vazia {
  color: var(--texto-3);
  border-left-color: var(--linha-forte);
}
.erro-inline {
  color: var(--st-recusada);
  font-size: 14px;
}
.painel-admin {
  display: grid;
  gap: 10px;
  padding: 16px;
  border-radius: var(--raio);
  border: 1px dashed color-mix(in srgb, var(--amarelo) 45%, var(--linha));
}
.painel-admin__botoes {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.painel-admin__botoes .botao {
  min-height: 38px;
  font-size: 14px;
}
.conversa {
  display: grid;
  gap: 18px;
  padding-top: 24px;
  border-top: 1px solid var(--linha);
}
.conversa h2 {
  font-size: 22px;
}
.comentarios {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 10px;
}
.comentario {
  padding: 14px 16px;
  border-radius: var(--raio);
  background: var(--superficie);
  border: 1px solid var(--linha);
}
.comentario--equipe {
  border-color: color-mix(in srgb, var(--amarelo) 40%, var(--linha));
}
.comentario__cabeca {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  font-size: 14.5px;
}
.comentario__selo {
  font-family: var(--f-mono);
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--amarelo);
  color: var(--fundo);
}
.comentario__quando {
  color: var(--texto-3);
  font-size: 13px;
  margin-left: auto;
}
.comentario__texto {
  margin-top: 6px;
  color: var(--texto-2);
  white-space: pre-line;
  overflow-wrap: anywhere;
}
.sem-comentarios {
  color: var(--texto-3);
}
.comentar {
  display: grid;
  gap: 14px;
}
.comentar__linha {
  display: flex;
  gap: 12px;
  align-items: flex-end;
}
.comentar__linha .campo {
  flex: 1;
}
.opcional {
  font-weight: 400;
  color: var(--texto-3);
}
@media (max-width: 560px) {
  .ideia__topo {
    gap: 14px;
  }
  .comentar__linha {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>

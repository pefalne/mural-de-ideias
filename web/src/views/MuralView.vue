<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, type Ideia } from '../lib/api'
import { ROTULO_STATUS, STATUS, type Status } from '../lib/formatos'
import CartaoIdeia from '../components/CartaoIdeia.vue'
import EstadoTela from '../components/EstadoTela.vue'
import FormNovaIdeia from '../components/FormNovaIdeia.vue'

const rota = useRoute()
const roteador = useRouter()

const ideias = ref<Ideia[]>([])
const contagem = ref<Record<Status, number>>({ nova: 0, planejada: 0, em_andamento: 0, feita: 0, recusada: 0 })
const carregando = ref(true)
const erro = ref('')
const aviso = ref('')
const formAberto = ref(false)

// Filtros ficam na URL para poder compartilhar o link já filtrado.
const status = computed<Status | ''>(() => (STATUS.includes(rota.query.status as Status) ? (rota.query.status as Status) : ''))
const ordem = computed<'votos' | 'recentes'>(() => (rota.query.ordem === 'recentes' ? 'recentes' : 'votos'))
const busca = ref(typeof rota.query.busca === 'string' ? rota.query.busca : '')

const total = computed(() => Object.values(contagem.value).reduce((a, b) => a + b, 0))

let pedidoAtual = 0
async function carregar() {
  const meuPedido = ++pedidoAtual
  carregando.value = true
  erro.value = ''
  try {
    const dados = await api.listar({ status: status.value, ordem: ordem.value, busca: busca.value.trim() })
    if (meuPedido !== pedidoAtual) return
    ideias.value = dados.ideias
    contagem.value = dados.contagem
  } catch (e) {
    if (meuPedido !== pedidoAtual) return
    erro.value = e instanceof Error ? e.message : 'Erro desconhecido.'
  } finally {
    if (meuPedido === pedidoAtual) carregando.value = false
  }
}

function mudarFiltro(novo: Record<string, string | undefined>) {
  const query = { ...rota.query, ...novo }
  for (const chave of Object.keys(query)) if (!query[chave]) delete query[chave]
  roteador.replace({ query })
}

let espera: ReturnType<typeof setTimeout> | undefined
watch(busca, (valor) => {
  clearTimeout(espera)
  espera = setTimeout(() => mudarFiltro({ busca: valor.trim() || undefined }), 300)
})
watch(() => [rota.query.status, rota.query.ordem, rota.query.busca], carregar)
onMounted(carregar)
onBeforeUnmount(() => clearTimeout(espera))

function aoCriar(ideia: Ideia) {
  formAberto.value = false
  roteador.push({ name: 'ideia', params: { id: ideia.id }, query: { nova: '1' } })
}

function mostrarAviso(mensagem: string) {
  aviso.value = mensagem
  setTimeout(() => (aviso.value = ''), 4000)
}
</script>

<template>
  <section class="hero">
    <p class="rotulo-mono">Quadro público de sugestões</p>
    <h1>O que a gente <span class="destaque">constrói</span> a seguir?</h1>
    <p class="hero__sub">Mande sua ideia, vote nas que você quer ver e acompanhe o andamento. As mais votadas sobem para o topo.</p>
    <div class="hero__acoes">
      <button v-if="!formAberto" type="button" class="botao botao--primario" @click="formAberto = true">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" /></svg>
        Nova ideia
      </button>
      <span class="rotulo-mono hero__total">{{ total }} ideias · {{ contagem.feita }} lançadas</span>
    </div>
  </section>

  <FormNovaIdeia v-if="formAberto" class="bloco" @criada="aoCriar" @cancelar="formAberto = false" />

  <section class="ferramentas bloco" aria-label="Filtros">
    <div class="abas" role="tablist" aria-label="Filtrar por status">
      <button type="button" role="tab" class="aba" :aria-selected="status === ''" @click="mudarFiltro({ status: undefined })">
        Todas <span class="aba__n">{{ total }}</span>
      </button>
      <button
        v-for="s in STATUS"
        :key="s"
        type="button"
        role="tab"
        class="aba"
        :aria-selected="status === s"
        :style="{ '--cor': `var(--st-${s})` }"
        @click="mudarFiltro({ status: s })"
      >
        <span class="aba__ponto" aria-hidden="true" />{{ ROTULO_STATUS[s] }} <span class="aba__n">{{ contagem[s] }}</span>
      </button>
    </div>

    <div class="linha-busca">
      <label class="busca">
        <span class="sr">Buscar ideias</span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2" /><path d="M16 16l4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
        <input v-model="busca" type="search" placeholder="Buscar por palavra…" maxlength="80" />
      </label>
      <div class="ordem" role="group" aria-label="Ordenar">
        <button type="button" :aria-pressed="ordem === 'votos'" @click="mudarFiltro({ ordem: undefined })">Mais votadas</button>
        <button type="button" :aria-pressed="ordem === 'recentes'" @click="mudarFiltro({ ordem: 'recentes' })">Recentes</button>
      </div>
    </div>
  </section>

  <p v-if="aviso" class="aviso" role="status">{{ aviso }}</p>

  <EstadoTela v-if="carregando && !ideias.length" tipo="carregando" />
  <EstadoTela v-else-if="erro" tipo="erro" :mensagem="erro" @tentar-de-novo="carregar" />
  <EstadoTela
    v-else-if="!ideias.length"
    tipo="vazio"
    :titulo="busca || status ? 'Nenhuma ideia com esse filtro' : 'O mural está em branco'"
    :mensagem="busca || status ? 'Tente outra palavra ou limpe os filtros.' : 'Seja a primeira pessoa a sugerir algo.'"
  >
    <button v-if="busca || status" type="button" class="botao" @click="(busca = ''), mudarFiltro({ status: undefined, busca: undefined })">Limpar filtros</button>
    <button v-else type="button" class="botao botao--primario" @click="formAberto = true">Enviar ideia</button>
  </EstadoTela>
  <TransitionGroup v-else tag="ul" name="lista" class="lista" :class="{ 'lista--atualizando': carregando }">
    <li v-for="ideia in ideias" :key="ideia.id">
      <CartaoIdeia :ideia="ideia" @erro="mostrarAviso" />
    </li>
  </TransitionGroup>
</template>

<style scoped>
.sr {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
}
.hero {
  display: grid;
  gap: 14px;
  padding-bottom: 8px;
}
.hero h1 {
  font-size: clamp(36px, 7vw, 64px);
  font-weight: 800;
  max-width: 14ch;
}
.destaque {
  position: relative;
  color: var(--fundo);
  white-space: nowrap;
  z-index: 0;
}
.destaque::before {
  content: '';
  position: absolute;
  inset: 0.08em -0.12em 0.02em;
  background: var(--amarelo);
  border-radius: 0.14em;
  transform: rotate(-1.5deg);
  z-index: -1;
}
.hero__sub {
  color: var(--texto-2);
  font-size: 18px;
  max-width: 56ch;
}
.hero__acoes {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px;
  margin-top: 8px;
}
.bloco {
  margin-top: 32px;
}

.ferramentas {
  display: grid;
  gap: 14px;
}
.abas {
  display: flex;
  gap: 6px;
  overflow-x: auto;
  scrollbar-width: none;
  padding-bottom: 2px;
  margin: 0 -20px;
  padding-left: 20px;
  padding-right: 20px;
}
.abas::-webkit-scrollbar {
  display: none;
}
.aba {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  flex-shrink: 0;
  padding: 8px 14px;
  border-radius: 999px;
  border: 1px solid var(--linha);
  background: transparent;
  color: var(--texto-2);
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  transition: border-color 160ms ease, color 160ms ease, background-color 160ms ease;
}
.aba:hover {
  color: var(--texto);
  border-color: var(--linha-forte);
}
.aba[aria-selected='true'] {
  color: var(--texto);
  border-color: var(--texto-2);
  background: var(--superficie-2);
}
.aba__ponto {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--cor);
}
.aba__n {
  font-family: var(--f-mono);
  font-size: 12px;
  color: var(--texto-3);
}

.linha-busca {
  display: flex;
  gap: 10px;
}
.busca {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 14px;
  min-height: 46px;
  border-radius: 999px;
  border: 1px solid var(--linha);
  background: var(--fundo-2);
  color: var(--texto-3);
  transition: border-color 160ms ease, box-shadow 160ms ease;
}
.busca:focus-within {
  border-color: var(--amarelo);
  box-shadow: 0 0 0 3px var(--amarelo-sombra);
}
.busca svg {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}
.busca input {
  flex: 1;
  min-width: 0;
  border: 0;
  background: transparent;
  color: var(--texto);
  outline: none;
}
.ordem {
  display: flex;
  padding: 4px;
  border-radius: 999px;
  border: 1px solid var(--linha);
  background: var(--fundo-2);
}
.ordem button {
  padding: 0 14px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: var(--texto-2);
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 160ms ease, color 160ms ease;
}
.ordem button[aria-pressed='true'] {
  background: var(--amarelo);
  color: var(--fundo);
}

.aviso {
  margin-top: 16px;
  padding: 12px 16px;
  border-radius: var(--raio-pequeno);
  background: var(--amarelo-sombra);
  border: 1px solid color-mix(in srgb, var(--amarelo) 35%, transparent);
  color: var(--amarelo);
  font-weight: 600;
}

.lista {
  list-style: none;
  margin: 24px 0 0;
  padding: 0;
  display: grid;
  gap: 12px;
  transition: opacity 160ms ease;
}
.lista--atualizando {
  opacity: 0.6;
}
.lista-move {
  transition: transform 300ms var(--sai-rapido);
}
.lista-enter-active {
  transition: opacity 220ms ease, transform 220ms var(--sai-rapido);
}
.lista-enter-from {
  opacity: 0;
  transform: translateY(6px);
}
.lista-leave-active {
  display: none;
}
:deep(.estado),
:deep(.esqueletos) {
  margin-top: 24px;
}

@media (max-width: 560px) {
  .hero__sub {
    font-size: 16px;
  }
  .linha-busca {
    flex-direction: column;
  }
  .ordem {
    align-self: stretch;
  }
  .ordem button {
    flex: 1;
    min-height: 38px;
  }
}
</style>

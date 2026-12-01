<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api, type Ideia } from '../lib/api'
import { agruparPorMes, dataPorExtenso, plural } from '../lib/formatos'
import EstadoTela from '../components/EstadoTela.vue'

const novidades = ref<Ideia[]>([])
const carregando = ref(true)
const erro = ref('')

const grupos = computed(() => agruparPorMes(novidades.value, (i) => i.concluidaEm ?? i.atualizadoEm))

async function carregar() {
  carregando.value = true
  erro.value = ''
  try {
    novidades.value = (await api.novidades()).novidades
  } catch (e) {
    erro.value = e instanceof Error ? e.message : 'Erro desconhecido.'
  } finally {
    carregando.value = false
  }
}
onMounted(carregar)
</script>

<template>
  <section class="cabeca">
    <p class="rotulo-mono">Changelog</p>
    <h1>Novidades</h1>
    <p class="cabeca__sub">Ideias da comunidade que já saíram do papel. Obrigado a quem sugeriu e votou.</p>
  </section>

  <EstadoTela v-if="carregando" tipo="carregando" />
  <EstadoTela v-else-if="erro" tipo="erro" :mensagem="erro" @tentar-de-novo="carregar" />
  <EstadoTela v-else-if="!novidades.length" tipo="vazio" titulo="Nada lançado ainda" mensagem="Quando uma ideia for marcada como feita, ela aparece aqui.">
    <RouterLink to="/" class="botao">Ver ideias em votação</RouterLink>
  </EstadoTela>

  <div v-else class="linha-do-tempo">
    <section v-for="grupo in grupos" :key="grupo.mes" class="mes">
      <h2 class="mes__titulo rotulo-mono">{{ grupo.mes }}</h2>
      <ol class="entradas">
        <li v-for="item in grupo.itens" :key="item.id" class="entrada">
          <span class="entrada__marco" aria-hidden="true" />
          <time class="entrada__data" :datetime="item.concluidaEm ?? undefined">{{ dataPorExtenso(item.concluidaEm ?? item.atualizadoEm) }}</time>
          <h3>
            <RouterLink :to="{ name: 'ideia', params: { id: item.id } }">{{ item.titulo }}</RouterLink>
          </h3>
          <p v-if="item.descricao" class="entrada__descricao">{{ item.descricao }}</p>
          <p class="entrada__meta">
            Sugerida por {{ item.autor || 'Anônimo' }} · {{ plural(item.votos, 'voto', 'votos') }}
          </p>
        </li>
      </ol>
    </section>
  </div>
</template>

<style scoped>
.cabeca {
  display: grid;
  gap: 12px;
  margin-bottom: 40px;
}
.cabeca h1 {
  font-size: clamp(36px, 7vw, 60px);
  font-weight: 800;
}
.cabeca__sub {
  color: var(--texto-2);
  font-size: 18px;
  max-width: 52ch;
}
.linha-do-tempo {
  display: grid;
  gap: 36px;
  max-width: 760px;
}
.mes__titulo {
  color: var(--amarelo);
  margin-bottom: 16px;
}
.entradas {
  list-style: none;
  margin: 0;
  padding: 0 0 0 28px;
  border-left: 2px solid var(--linha);
  display: grid;
  gap: 28px;
}
.entrada {
  position: relative;
  display: grid;
  gap: 6px;
}
.entrada__marco {
  position: absolute;
  left: -36px;
  top: 4px;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: var(--fundo);
  border: 3px solid var(--amarelo);
  box-shadow: 0 0 0 4px var(--fundo);
}
.entrada__data {
  font-family: var(--f-mono);
  font-size: 12.5px;
  color: var(--texto-3);
}
.entrada h3 {
  font-size: 22px;
}
.entrada h3 a {
  text-decoration: none;
}
.entrada h3 a:hover {
  color: var(--amarelo);
}
.entrada__descricao {
  color: var(--texto-2);
  overflow-wrap: anywhere;
}
.entrada__meta {
  font-size: 13.5px;
  color: var(--st-feita);
}
</style>

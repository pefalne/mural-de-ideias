<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import type { Ideia } from '../lib/api'
import { alternarVoto } from '../lib/votos'
import { plural, tempoRelativo } from '../lib/formatos'
import BotaoVoto from './BotaoVoto.vue'
import SeloStatus from './SeloStatus.vue'

const props = defineProps<{ ideia: Ideia }>()
const emit = defineEmits<{ erro: [mensagem: string] }>()

const votando = ref(false)

async function votar() {
  if (votando.value) return
  votando.value = true
  try {
    await alternarVoto(props.ideia)
  } catch (e) {
    emit('erro', e instanceof Error ? e.message : 'Não foi possível registrar o voto.')
  } finally {
    votando.value = false
  }
}
</script>

<template>
  <article class="cartao" :class="{ 'cartao--votado': props.ideia.votei }">
    <BotaoVoto :votos="props.ideia.votos" :votei="props.ideia.votei" :desabilitado="votando" @alternar="votar" />
    <div class="cartao__corpo">
      <h3 class="cartao__titulo">
        <RouterLink :to="{ name: 'ideia', params: { id: props.ideia.id } }" class="cartao__link">{{ props.ideia.titulo }}</RouterLink>
      </h3>
      <p v-if="props.ideia.descricao" class="cartao__descricao">{{ props.ideia.descricao }}</p>
      <div class="cartao__meta">
        <SeloStatus :status="props.ideia.status" />
        <span class="cartao__info">
          {{ props.ideia.autor || 'Anônimo' }} · {{ tempoRelativo(props.ideia.criadoEm) }}
        </span>
        <span class="cartao__comentarios" :aria-label="plural(props.ideia.comentarios, 'comentário', 'comentários')">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" /></svg>
          {{ props.ideia.comentarios }}
        </span>
      </div>
    </div>
  </article>
</template>

<style scoped>
.cartao {
  position: relative;
  display: flex;
  gap: 18px;
  padding: 18px;
  border-radius: var(--raio);
  border: 1px solid var(--linha);
  background: var(--superficie);
  transition: border-color 180ms ease, background-color 180ms ease;
}
.cartao:hover {
  border-color: var(--linha-forte);
  background: var(--superficie-2);
}
.cartao--votado {
  border-color: color-mix(in srgb, var(--amarelo) 30%, var(--linha));
}
.cartao__corpo {
  flex: 1;
  min-width: 0;
  display: grid;
  gap: 8px;
  align-content: start;
}
.cartao__titulo {
  font-size: 19px;
  font-weight: 700;
}
.cartao__link {
  text-decoration: none;
}
/* O cartão inteiro é clicável; o botão de voto fica acima do link esticado. */
.cartao__link::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: var(--raio);
}
.cartao :deep(.voto) {
  position: relative;
  z-index: 1;
}
.cartao__descricao {
  color: var(--texto-2);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  overflow-wrap: anywhere;
}
.cartao__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px 14px;
  margin-top: 2px;
}
.cartao__info {
  font-size: 13.5px;
  color: var(--texto-3);
}
.cartao__comentarios {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-left: auto;
  font-family: var(--f-mono);
  font-size: 13px;
  color: var(--texto-3);
}
.cartao__comentarios svg {
  width: 15px;
  height: 15px;
}
@media (max-width: 560px) {
  .cartao {
    gap: 14px;
    padding: 14px;
  }
  .cartao__titulo {
    font-size: 17px;
  }
}
</style>

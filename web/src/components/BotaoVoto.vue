<script setup lang="ts">
const props = defineProps<{
  votos: number
  votei: boolean
  desabilitado?: boolean
}>()

const emit = defineEmits<{ alternar: [] }>()
</script>

<template>
  <button
    type="button"
    class="voto"
    :class="{ 'voto--ativo': props.votei }"
    :aria-pressed="props.votei"
    :aria-label="props.votei ? `Remover meu voto (${props.votos} votos)` : `Votar nesta ideia (${props.votos} votos)`"
    :disabled="props.desabilitado"
    @click.stop.prevent="emit('alternar')"
  >
    <svg viewBox="0 0 24 24" aria-hidden="true" class="voto__seta">
      <path d="M6 15l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <span class="voto__numero" data-teste="votos">{{ props.votos }}</span>
  </button>
</template>

<style scoped>
.voto {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  width: 60px;
  min-height: 68px;
  flex-shrink: 0;
  border-radius: 12px;
  border: 1px solid var(--linha-forte);
  background: var(--fundo-2);
  color: var(--texto-2);
  cursor: pointer;
  transition:
    background-color 160ms ease,
    border-color 160ms ease,
    color 160ms ease,
    transform 140ms var(--sai-rapido);
}
.voto:hover:not(:disabled) {
  border-color: var(--amarelo);
  color: var(--amarelo);
}
.voto:active:not(:disabled) {
  transform: scale(0.94);
}
.voto--ativo {
  background: var(--amarelo);
  border-color: var(--amarelo);
  color: var(--fundo);
}
.voto--ativo:hover:not(:disabled) {
  color: var(--fundo);
  background: #ffe04d;
}
.voto:disabled {
  cursor: wait;
}
.voto__seta {
  width: 20px;
  height: 20px;
  transition: transform 200ms var(--sai-rapido);
}
.voto--ativo .voto__seta {
  transform: translateY(-2px);
}
.voto__numero {
  font-family: var(--f-mono);
  font-weight: 600;
  font-size: 16px;
  font-variant-numeric: tabular-nums;
}
</style>

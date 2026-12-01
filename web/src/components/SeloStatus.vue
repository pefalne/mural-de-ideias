<script setup lang="ts">
import { computed } from 'vue'
import { rotuloStatus } from '../lib/formatos'

const props = defineProps<{ status: string }>()
const cor = computed(() => `var(--st-${props.status}, var(--texto-3))`)
</script>

<template>
  <span class="selo" :style="{ '--cor': cor }">
    <span class="selo__ponto" aria-hidden="true" />
    {{ rotuloStatus(props.status) }}
  </span>
</template>

<style scoped>
.selo {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 3px 10px 3px 8px;
  border-radius: 999px;
  border: 1px solid color-mix(in srgb, var(--cor) 35%, transparent);
  background: color-mix(in srgb, var(--cor) 10%, transparent);
  color: var(--cor);
  font-family: var(--f-mono);
  font-size: 11.5px;
  font-weight: 600;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  white-space: nowrap;
}
.selo__ponto {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--cor);
}
</style>

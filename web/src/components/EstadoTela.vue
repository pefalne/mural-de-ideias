<script setup lang="ts">
/** Estados de tela padronizados: carregando, vazio e erro. */
const props = defineProps<{
  tipo: 'carregando' | 'vazio' | 'erro'
  titulo?: string
  mensagem?: string
}>()

const emit = defineEmits<{ tentarDeNovo: [] }>()
</script>

<template>
  <div v-if="props.tipo === 'carregando'" class="esqueletos" role="status" aria-live="polite">
    <span class="sr">Carregando…</span>
    <div v-for="n in 4" :key="n" class="esqueleto" :style="{ animationDelay: `${n * 90}ms` }">
      <div class="esqueleto__voto" />
      <div class="esqueleto__linhas">
        <div class="esqueleto__linha" style="width: 55%" />
        <div class="esqueleto__linha" style="width: 85%" />
        <div class="esqueleto__linha esqueleto__linha--fina" style="width: 30%" />
      </div>
    </div>
  </div>

  <div v-else class="estado" :class="`estado--${props.tipo}`" :role="props.tipo === 'erro' ? 'alert' : undefined">
    <div class="estado__icone" aria-hidden="true">
      <svg v-if="props.tipo === 'erro'" viewBox="0 0 24 24"><path d="M12 8v5M12 16.5v.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" /><circle cx="12" cy="12" r="9.5" fill="none" stroke="currentColor" stroke-width="2" /></svg>
      <svg v-else viewBox="0 0 24 24"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" /></svg>
    </div>
    <h3 class="estado__titulo">{{ props.titulo ?? (props.tipo === 'erro' ? 'Não deu para carregar' : 'Nada por aqui ainda') }}</h3>
    <p v-if="props.mensagem" class="estado__mensagem">{{ props.mensagem }}</p>
    <button v-if="props.tipo === 'erro'" type="button" class="botao" @click="emit('tentarDeNovo')">Tentar de novo</button>
    <slot />
  </div>
</template>

<style scoped>
.sr {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
}
.esqueletos {
  display: grid;
  gap: 12px;
}
.esqueleto {
  display: flex;
  gap: 16px;
  padding: 18px;
  border-radius: var(--raio);
  border: 1px solid var(--linha);
  background: var(--superficie);
  animation: pulsar 1.4s ease-in-out infinite;
}
.esqueleto__voto {
  width: 60px;
  height: 68px;
  border-radius: 12px;
  background: var(--superficie-2);
}
.esqueleto__linhas {
  flex: 1;
  display: grid;
  gap: 10px;
  align-content: center;
}
.esqueleto__linha {
  height: 14px;
  border-radius: 6px;
  background: var(--superficie-2);
}
.esqueleto__linha--fina {
  height: 10px;
}
@keyframes pulsar {
  50% {
    opacity: 0.55;
  }
}

.estado {
  display: grid;
  justify-items: center;
  gap: 10px;
  text-align: center;
  padding: 56px 20px;
  border: 1px dashed var(--linha-forte);
  border-radius: var(--raio);
}
.estado__icone {
  width: 48px;
  height: 48px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: var(--amarelo-sombra);
  color: var(--amarelo);
  margin-bottom: 4px;
}
.estado--erro .estado__icone {
  background: color-mix(in srgb, var(--st-recusada) 14%, transparent);
  color: var(--st-recusada);
}
.estado__icone svg {
  width: 26px;
  height: 26px;
}
.estado__titulo {
  font-size: 20px;
}
.estado__mensagem {
  color: var(--texto-2);
  max-width: 44ch;
}
.estado .botao {
  margin-top: 8px;
}
</style>

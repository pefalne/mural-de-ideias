<script setup lang="ts">
import { RouterLink } from 'vue-router'
import EstadoTela from '../components/EstadoTela.vue'
</script>

<template>
  <EstadoTela tipo="vazio" titulo="Página não encontrada" mensagem="O endereço pode estar errado ou a página mudou de lugar.">
    <RouterLink to="/" class="botao botao--primario">Voltar ao mural</RouterLink>
  </EstadoTela>
</template>

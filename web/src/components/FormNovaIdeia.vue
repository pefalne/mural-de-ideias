<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { api, ErroApi, type Ideia } from '../lib/api'

const emit = defineEmits<{ criada: [ideia: Ideia]; cancelar: [] }>()

const LIMITE_TITULO = 120
const LIMITE_DESCRICAO = 2000

const form = reactive({ titulo: '', descricao: '', autor: '' })
const enviando = ref(false)
const erroGeral = ref('')
const erros = ref<Record<string, string>>({})

const tituloValido = computed(() => form.titulo.trim().length >= 5 && form.titulo.length <= LIMITE_TITULO)

async function enviar() {
  erroGeral.value = ''
  erros.value = {}
  if (!tituloValido.value) {
    erros.value = { titulo: 'Escreva um título com pelo menos 5 caracteres.' }
    return
  }
  enviando.value = true
  try {
    const { ideia } = await api.criar({ ...form })
    form.titulo = ''
    form.descricao = ''
    emit('criada', ideia)
  } catch (e) {
    if (e instanceof ErroApi) {
      erros.value = e.campos
      erroGeral.value = e.message
    } else {
      erroGeral.value = 'Não foi possível enviar agora.'
    }
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <form class="nova" novalidate @submit.prevent="enviar">
    <div class="nova__cabeca">
      <h2>Qual é a sua ideia?</h2>
      <p>Seja direto no título. Os detalhes ajudam a equipe a entender o problema.</p>
    </div>

    <div class="campo">
      <label for="titulo">Título</label>
      <input
        id="titulo"
        v-model="form.titulo"
        :maxlength="LIMITE_TITULO"
        placeholder="Ex.: Exportar relatórios em PDF"
        autocomplete="off"
        :aria-invalid="!!erros.titulo"
        aria-describedby="titulo-erro"
        required
      />
      <span v-if="erros.titulo" id="titulo-erro" class="erro">{{ erros.titulo }}</span>
      <span class="contador" :class="{ 'contador--alerta': form.titulo.length > LIMITE_TITULO - 10 }">{{ form.titulo.length }}/{{ LIMITE_TITULO }}</span>
    </div>

    <div class="campo">
      <label for="descricao">Detalhes <span class="opcional">(opcional)</span></label>
      <textarea id="descricao" v-model="form.descricao" :maxlength="LIMITE_DESCRICAO" placeholder="Que problema isso resolve? Como você imagina?" />
      <span v-if="erros.descricao" class="erro">{{ erros.descricao }}</span>
      <span class="contador">{{ form.descricao.length }}/{{ LIMITE_DESCRICAO }}</span>
    </div>

    <div class="campo">
      <label for="autor">Seu nome <span class="opcional">(opcional)</span></label>
      <input id="autor" v-model="form.autor" maxlength="60" placeholder="Fica em branco para enviar como anônimo" autocomplete="nickname" />
    </div>

    <p v-if="erroGeral && !Object.keys(erros).length" class="nova__erro" role="alert">{{ erroGeral }}</p>

    <div class="nova__acoes">
      <button type="button" class="botao" @click="emit('cancelar')">Cancelar</button>
      <button type="submit" class="botao botao--primario" :disabled="enviando">
        {{ enviando ? 'Enviando…' : 'Publicar ideia' }}
      </button>
    </div>
  </form>
</template>

<style scoped>
.nova {
  display: grid;
  gap: 18px;
  padding: 24px;
  border-radius: var(--raio);
  border: 1px solid color-mix(in srgb, var(--amarelo) 40%, var(--linha));
  background: linear-gradient(180deg, rgba(255, 214, 10, 0.05), transparent 120px), var(--superficie);
  animation: entrar 260ms var(--sai-rapido);
}
@keyframes entrar {
  from {
    opacity: 0;
    transform: translateY(-6px);
  }
}
.nova__cabeca {
  display: grid;
  gap: 4px;
}
.nova__cabeca h2 {
  font-size: 22px;
}
.nova__cabeca p {
  color: var(--texto-2);
  font-size: 15px;
}
.opcional {
  font-weight: 400;
  color: var(--texto-3);
}
.nova__erro {
  color: var(--st-recusada);
  font-size: 14px;
}
.nova__acoes {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}
@media (max-width: 560px) {
  .nova {
    padding: 18px;
  }
  .nova__acoes .botao {
    flex: 1;
  }
}
</style>

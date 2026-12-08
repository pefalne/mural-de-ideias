<script setup lang="ts">
import { RouterLink, RouterView } from 'vue-router'
</script>

<template>
  <a class="pular" href="#conteudo">Pular para o conteúdo</a>
  <header class="topo">
    <div class="recipiente topo__linha">
      <RouterLink to="/" class="marca" aria-label="Mural de Ideias, página inicial">
        <svg class="marca__icone" viewBox="0 0 64 64" aria-hidden="true">
          <rect width="64" height="64" rx="14" fill="#FFD60A" />
          <path d="M20 40 L32 22 L44 40" fill="none" stroke="#0B0F12" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" />
          <circle cx="32" cy="48" r="4" fill="#0B0F12" />
        </svg>
        <span>Mural<em> de Ideias</em></span>
      </RouterLink>
      <nav class="nav" aria-label="Principal">
        <RouterLink to="/" class="nav__link" exact-active-class="nav__link--ativo">Ideias</RouterLink>
        <RouterLink to="/novidades" class="nav__link" active-class="nav__link--ativo">Novidades</RouterLink>
        <RouterLink to="/admin" class="nav__link nav__link--discreto" active-class="nav__link--ativo">Admin</RouterLink>
      </nav>
    </div>
  </header>

  <main id="conteudo" class="recipiente principal">
    <RouterView />
  </main>

  <footer class="rodape recipiente">
    <span class="rotulo-mono">Mural de Ideias · código aberto (MIT)</span>
    <a class="credito rotulo-mono" href="https://www.entrecho.com.br/?utm_source=mural-de-ideias&utm_medium=rodape" target="_blank" rel="noopener">Feito pela ENTRECHO</a>
  </footer>
</template>

<style scoped>
.pular {
  position: absolute;
  left: -999px;
  top: 8px;
  background: var(--amarelo);
  color: var(--fundo);
  padding: 8px 12px;
  border-radius: 8px;
  z-index: 10;
}
.pular:focus {
  left: 8px;
}

.topo {
  position: sticky;
  top: 0;
  z-index: 5;
  background: rgba(11, 15, 18, 0.82);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--linha);
}

.topo__linha {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  height: 64px;
}

.marca {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  font-family: var(--f-titulo);
  font-weight: 800;
  font-size: 20px;
  letter-spacing: -0.03em;
}
.marca em {
  font-style: normal;
  font-weight: 500;
  color: var(--texto-2);
}
.marca__icone {
  width: 30px;
  height: 30px;
  flex-shrink: 0;
}

.nav {
  display: flex;
  gap: 4px;
}
.nav__link {
  padding: 8px 12px;
  border-radius: 999px;
  text-decoration: none;
  font-weight: 600;
  font-size: 15px;
  color: var(--texto-2);
  transition: color 160ms ease, background-color 160ms ease;
}
.nav__link:hover {
  color: var(--texto);
  background: var(--superficie);
}
.nav__link--ativo {
  color: var(--fundo);
  background: var(--amarelo);
}
.nav__link--ativo:hover {
  color: var(--fundo);
  background: var(--amarelo);
}
.nav__link--discreto:not(.nav__link--ativo) {
  color: var(--texto-3);
}

.principal {
  padding-top: 40px;
  padding-bottom: 64px;
  min-height: calc(100vh - 64px - 72px);
}

.rodape {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 24px;
  padding-bottom: 32px;
  border-top: 1px solid var(--linha);
}
.credito {
  text-decoration: none;
}
.credito:hover {
  color: var(--texto-2);
}

@media (max-width: 560px) {
  .marca em {
    display: none;
  }
  .nav__link {
    padding: 8px 10px;
    font-size: 14px;
  }
  .principal {
    padding-top: 28px;
  }
}
</style>

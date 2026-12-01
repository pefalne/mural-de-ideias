import { createApp } from 'vue'
import App from './App.vue'
import { roteador } from './roteador'
import './styles/base.css'

createApp(App).use(roteador).mount('#app')

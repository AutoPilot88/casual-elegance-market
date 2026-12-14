import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import { router } from './router'
import { useCartStore } from './stores/cart'
import { useCustomerStore } from './stores/customer'
import { useUiStore } from './stores/ui'
import { initAnalytics } from './lib/analytics'
import { api } from './lib/api'
import { currency } from './lib/format'
import './style.css'

const app = createApp(App)
const pinia = createPinia()
app.use(pinia)

async function start() {
  // Restore browser-side state before first render
  await Promise.all([useCartStore().hydrate(), useCustomerStore().hydrate(), initAnalytics()])
  app.use(router)
  app.mount('#app')
}

api.config().then((cfg) => {
  useUiStore().config = cfg
  currency.value = cfg.currency
  document.title = cfg.name
}).catch(() => {})

start()

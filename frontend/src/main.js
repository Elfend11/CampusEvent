import { createPinia } from 'pinia'
import { createApp } from 'vue'

import App from '@/App.vue'
import router from '@/router'
import { setUnauthorizedHandler } from '@/services/api'
import { createSessionExpiryHandler } from '@/services/sessionExpiry'
import { useAuthStore } from '@/stores/auth'

import '@/style.css'

const pinia = createPinia()
const app = createApp(App)

app.use(pinia)
app.use(router)

setUnauthorizedHandler(createSessionExpiryHandler({
  auth: useAuthStore(pinia),
  router,
}))

app.mount('#app')

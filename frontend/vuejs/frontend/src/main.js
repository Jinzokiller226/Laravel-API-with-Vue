import './assets/main.css'
import './style.css'
import "@formkit/themes/genesis"
import { createApp } from 'vue'
import { plugin, defaultConfig } from '@formkit/vue'

import config from '../formkit.config'
import App from './App.vue'
import router from './router'
import { createPinia,setActivePinia } from 'pinia'
const app = createApp(App);

app.use(createPinia())
app.use(router)
app.use(plugin, defaultConfig(config))

app.mount('#app')


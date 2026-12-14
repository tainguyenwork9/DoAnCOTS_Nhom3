import { createApp } from 'vue'
import Toaster from '@meforma/vue-toaster'
import App from './App.vue'
import router from './router'
import DefaultLayout from './layout/wrapper/index.vue'
import ClientLayout from './layout/wrapper/client.vue'
import BlankLayout from './layout/wrapper/blank.vue'
import './assets/css/bootstrap.min.css'
import './assets/css/bootstrap-extended.css'
import './assets/css/app.css'
import './assets/css/icons.css'
import 'leaflet/dist/leaflet.css'
import './assets/css/vds-design-system.css'

const app = createApp(App)

app.component('default-layout', DefaultLayout)
app.component('client-layout', ClientLayout)
app.component('blank-layout', BlankLayout)
app.use(router)
app.use(Toaster, { position: 'top-right' })
app.mount('#app')

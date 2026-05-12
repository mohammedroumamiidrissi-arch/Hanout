import './bootstrap';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { useI18nStore } from './stores/i18n';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

// Initialize i18n direction/lang attributes on <html> before mount.
useI18nStore(pinia).init();

app.mount('#app');

import { createApp } from 'vue';
import App from './vue/App.vue';
import router from './vue/router';
import '../css/spa.css';

createApp(App).use(router).mount('#app');

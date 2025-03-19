import { createApp } from "vue";
import App from "./App.vue";
import { createPinia } from "pinia";
import router from "./router";

// CSS files
import "./assets/css/main.css";
import "./assets/css/fonts.css";
import "./assets/css/theme.css";

// Import Material Design 3
import "@material/web/all.js";

// MDUI
import "mdui/mdui.css";
import "mdui";

import { setColorScheme } from "mdui/functions/setColorScheme.js";
setColorScheme("#8b0851");

// Create Vue Application
const pinia = createPinia();
const app = createApp(App);
app.use(pinia);
app.use(router);

// Mount the app
app.mount("#app");
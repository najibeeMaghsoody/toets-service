import { createRouter, createWebHistory } from "vue-router";
import { useMainStore } from "./stores/mainStore";

const routes = [
    {
        path: "/",
        name: "HomePage",
        component: () => import("./views/HomePage.vue"),
        // meta: { requiresAuth: true },
    },
    {
        path: "/login",
        name: "Login",
        component: () => import("./views/Login.vue"),
    },
    {
        path: "/register",
        name: "Register",
        component: () => import("./views/Register.vue"),
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;
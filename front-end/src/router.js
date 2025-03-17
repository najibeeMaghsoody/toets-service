import { createRouter, createWebHistory } from "vue-router";

const routes = [
    {
        path: "/",
        name: "LoginRegister",
        component: () => import("./views/LoginRegister.vue"),
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;
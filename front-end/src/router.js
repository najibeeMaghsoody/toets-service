import { createRouter, createWebHistory } from "vue-router";
import Cookies from "js-cookie";

const routes = [
    {
        path: "/",
        name: "HomePage",
        component: () => import("./views/HomePage.vue"),
        meta: { requiresAuth: true },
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
    },
    {
        path: "/teacher",
        name: "TeacherPage",
        component: () => import("./components/teachers/TeacherPage.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/exams",
        name: "ExamsPage",
        component: () => import("./components/teachers/Exams.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/students",
        name: "StudentsPage",
        component: () => import("./components/teachers/Students.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/groups",
        name: "GroupsPage",
        component: () => import("./components/teachers/Groups.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/teachers",
        name: "Teachers",
        component: () => import("./components/admin/TeacherPage.vue"),
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to, from, next) => {
    const isAuthenticated = !!Cookies.get("token");
    if (to.meta.requiresAuth && !isAuthenticated) {
        next("/login");
    } else if (
        (to.path === "/login" || to.path === "/register") &&
        isAuthenticated
    ) {
        next("/");
    } else {
        next();
    }
});

export default router;
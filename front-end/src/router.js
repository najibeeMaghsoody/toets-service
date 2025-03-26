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
        path: "/teachers",
        name: "TeacherPage",
        component: () => import("./components/admin/TeacherPage.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/admin/students",
        name: "StudentsAdmin",
        component: () => import("./components/admin/StudentPage.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/teacher/exams",
        name: "TeacherExams",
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
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to, from, next) => {
    const isAuthenticated = !!Cookies.get("token");
    const permission = Cookies.get('permission')
    console.log(permission)
    if ((to.meta.requiresAuth) && (!isAuthenticated || !permission)) {
        next("/login");
    } else if (
        (to.path === "/login" || to.path === "/register") &&
        (isAuthenticated && permission)
    ) {
        next("/");
    } else {
        next();
    }
});

export default router;
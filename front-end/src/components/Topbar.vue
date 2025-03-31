<script setup>
import { ref, onMounted } from 'vue';
import Cookies from 'js-cookie';
import { useMainStore } from '@/stores/mainStore';

const mainStore = useMainStore();
const user = JSON.parse(Cookies.get('user') || '{}');
const permission = Cookies.get('permission');
const isPopoverVisible = ref(false);

const logout = () => {
    mainStore.logout();
}

const showPopover = () => {
    isPopoverVisible.value = !isPopoverVisible.value;
};

onMounted(() => {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        mainStore.applyTheme(savedTheme);
    } else {
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        mainStore.applyTheme(systemPrefersDark ? 'dark' : 'light');
    }
});
</script>

<template>
    <mdui-top-app-bar>
        <mdui-button-icon v-if="$route.path.startsWith('/student/exam/')" icon="arrow_back" @click="$router.push('/')" />
        <mdui-top-app-bar-title v-if="$route.path.startsWith('/student/exam/')" class="select-none">Exam
            Page</mdui-top-app-bar-title>
        <mdui-top-app-bar-title v-if="permission === 'admin'" class="ml-20 select-none">Admin
            Dashboard</mdui-top-app-bar-title>
        <mdui-top-app-bar-title v-if="permission === 'teacher'" class="ml-20 select-none">Teacher
            Dashboard</mdui-top-app-bar-title>
        <mdui-top-app-bar-title v-if="permission === 'student' && $route.path === '/'" class="select-none">Student
            Dashboard</mdui-top-app-bar-title>
        <mdui-top-app-bar-title v-if="permission === 'student' && $route.path === '/student/exam'"
            class="ml-20 select-none">Exam Page</mdui-top-app-bar-title>

        <mdui-button-icon :icon="mainStore.isDarkMode ? 'dark_mode' : 'light_mode'" @click="mainStore.toggleDarkMode" />
        <mdui-button-icon icon="person" @click="showPopover"></mdui-button-icon>
    </mdui-top-app-bar>

    <div v-show="isPopoverVisible" class="floating-menu">
        <div class="popover-content">
            <p v-if="user.name" style="text-align:center; align-self:center;">{{ user.name }}</p>
            <p v-if="user.email" style="text-align:center; align-self:center;">{{ user.email }}</p>
            <p v-if="user.permissions" style="text-align:center; align-self:center;">{{ user.permissions }}</p>
            <mdui-button @click="logout">Logout</mdui-button>
        </div>
    </div>
</template>

<style scoped>
.floating-menu {
    position: absolute;
    top: 67px;
    right: 0;
    margin-left: 80px;
    z-index: 1000;
    background: var(--md-sys-color-surface-container-lowest);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.popover-content {
    padding: 16px;
    min-width: 200px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
</style>
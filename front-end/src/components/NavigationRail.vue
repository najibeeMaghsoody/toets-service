<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useMainStore } from '@/stores/mainStore';
import Cookies from 'js-cookie';

const router = useRouter();
const route = useRoute();
const mainStore = useMainStore();

const navigateTo = (path) => {
    router.push(path);
};

const user = JSON.parse(Cookies.get('user') || '{}');
const permission = Cookies.get('permission');

const logout = () => {
    mainStore.logout();
}

const isPopoverVisible = ref(false);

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
    <mdui-navigation-rail divider alignment="center" contained :value="route.path">
        <mdui-navigation-rail-item value="/" @click="navigateTo('/')">
            <span slot="icon" class="material-symbols-outlined">home</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">home</span>
            Home
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/teachers" @click="navigateTo('/teachers')" v-if="permission === 'admin'">
            <span slot="icon" class="material-symbols-outlined">school</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">school</span>
            Teachers
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/exams" @click="navigateTo('/exams')" v-if="permission === 'teacher'">
            <span slot="icon" class="material-symbols-outlined">assignment</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">assignment</span>
            Exams
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/students" @click="navigateTo('/students')" v-if="permission === 'teacher'">
            <span slot="icon" class="material-symbols-outlined">people</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">people</span>
            Students
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/groups" @click="navigateTo('/groups')" v-if="permission === 'teacher'">
            <span slot="icon" class="material-symbols-outlined">group</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">group</span>
            Groups
        </mdui-navigation-rail-item>

        <mdui-button-icon :icon="mainStore.isDarkMode ? 'dark_mode' : 'light_mode'" slot="bottom" @click="mainStore.toggleDarkMode" />
        <mdui-button-icon icon="person" slot="bottom" @click="showPopover" />
    </mdui-navigation-rail>

    <div v-show="isPopoverVisible" class="floating-menu">
        <div class="popover-content">
            <p v-if="user.email" style="text-align:center; align-self:center;">{{ user.email }}</p>
            <mdui-button @click="logout">Logout</mdui-button>
        </div>
    </div>
</template>

<style scoped>
.floating-menu {
    position: absolute;
    bottom: 16px;
    left: 0;
    margin-left: 80px;
    z-index: 1000;
    /* background: var(--card-background); */
    border-radius: 4px;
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
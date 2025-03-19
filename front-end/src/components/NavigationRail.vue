<script setup>
import { onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useMainStore } from '@/stores/mainStore';

const router = useRouter();
const route = useRoute();
const mainStore = useMainStore();

const navigateTo = (path) => {
    router.push(path);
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

        <mdui-button-icon :icon="mainStore.isDarkMode ? 'dark_mode' : 'light_mode'" slot="bottom" @click="mainStore.toggleDarkMode" />
        <mdui-button-icon icon="person" slot="bottom" @click="showPopover" />
    </mdui-navigation-rail>
</template>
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
            <span slot="icon" class="material-symbols-outlined">dashboard</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">dashboard</span>
            Dashboard
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/student/exams" @click="navigateTo('/student/exams')" v-if="permission === 'student'">
            <span slot="icon" class="material-symbols-outlined">quiz</span>
            <span slot="active-icon" class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">quiz</span>
            Exams
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/teachers" @click="navigateTo('/teachers')" v-if="permission === 'admin'">
            <span slot="icon" class="material-symbols-outlined">menu_book</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">menu_book</span>
            Teachers
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/admin/students" @click="navigateTo('/admin/students')" v-if="permission === 'admin'">
            <span slot="icon" class="material-symbols-outlined">school</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">school</span>
            Students
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/teacher/exams" @click="navigateTo('teacher/exams')" v-if="permission === 'teacher'">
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
    </mdui-navigation-rail>
</template>
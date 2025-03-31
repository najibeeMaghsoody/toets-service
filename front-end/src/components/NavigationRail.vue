<script setup>
import { useRouter, useRoute } from 'vue-router';
import Cookies from 'js-cookie';

const router = useRouter();
const route = useRoute();

const navigateTo = (path) => {
    router.push(path);
};

const permission = Cookies.get('permission');
</script>

<template>
    <mdui-navigation-rail v-if="permission !== 'student'" divider alignment="center" contained :value="route.path">
        <mdui-navigation-rail-item value="/" @click="navigateTo('/')">
            <span slot="icon" class="material-symbols-outlined">dashboard</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">dashboard</span>
            Dashboard
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/teachers" @click="navigateTo('/teachers')" v-if="permission === 'admin'">
            <span slot="icon" class="material-symbols-outlined">menu_book</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">menu_book</span>
            Teachers
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/admin/students" @click="navigateTo('/admin/students')"
            v-if="permission === 'admin'">
            <span slot="icon" class="material-symbols-outlined">school</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">school</span>
            Students
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/teacher/exams" @click="navigateTo('/teacher/exams')" v-if="permission === 'teacher'">
            <span slot="icon" class="material-symbols-outlined">assignment</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">assignment</span>
            Exams
        </mdui-navigation-rail-item>
        <mdui-navigation-rail-item value="/teacher/results" @click="navigateTo('/teacher/results')" v-if="permission === 'teacher'">
            <span slot="icon" class="material-symbols-outlined">leaderboard</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">leaderboard</span>
            Results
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
    </mdui-navigation-rail>
</template>
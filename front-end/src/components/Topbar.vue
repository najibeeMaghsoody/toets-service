<script setup>
import Cookies from 'js-cookie';

const user = JSON.parse(Cookies.get('user') || '{}');
const permission = Cookies.get('permission');

</script>

<template>
    <mdui-top-app-bar>
        <mdui-top-app-bar-title v-if="permission === 'admin'" class="ml-20">Admin Dashboard</mdui-top-app-bar-title>
        <mdui-top-app-bar-title v-if="permission === 'teacher'" class="ml-20">Teacher Dashboard</mdui-top-app-bar-title>
        <mdui-top-app-bar-title v-if="permission === 'student'" class="ml-20">Student Dashboard</mdui-top-app-bar-title>
        <mdui-button-icon icon="person"></mdui-button-icon>
    </mdui-top-app-bar>
</template>
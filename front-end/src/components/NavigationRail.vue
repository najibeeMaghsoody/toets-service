<script setup>
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();

const navigateTo = (path) => {
    router.push(path);
};
</script>

<template>
    <mdui-navigation-rail divider alignment="center" contained :value="route.path">
        <mdui-navigation-rail-item value="/" @click="navigateTo('/')">
            <span slot="icon" class="material-symbols-outlined">home</span>
            <span slot="active-icon" class="material-symbols-outlined"
                style="font-variation-settings: 'FILL' 1;">home</span>
            Home
        </mdui-navigation-rail-item>
    </mdui-navigation-rail>
</template>
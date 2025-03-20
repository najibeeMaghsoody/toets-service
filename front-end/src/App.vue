<script setup>
import { computed } from 'vue';
import { useMainStore } from '@/stores/mainStore';
import NavigationRail from '@/components/NavigationRail.vue';
import Topbar from './components/Topbar.vue';

// Stores
const mainStore = useMainStore();
const isAuthenticated = computed(() => !!mainStore.user);
</script>

<template>
    <div id="app">
        <div v-if="isAuthenticated">
            <Topbar />
            <NavigationRail />
            <router-view />
        </div>
        <router-view v-else />
    </div>
</template>
<script setup>
// import { useMainStore } from '@/stores/mainStore';
import NavigationRail from '@/components/NavigationRail.vue';

// Stores
// const mainStore = useMainStore();
</script>

<template>
    <div id="app">
        <!-- <div v-if="mainStore.isAuth"> -->
            <NavigationRail />
            <router-view />
        <!-- </div> -->
        <!-- <div v-else>
            <router-view />
        </div> -->
    </div>
</template>
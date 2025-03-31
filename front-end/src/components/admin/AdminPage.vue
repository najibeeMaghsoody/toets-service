<script>
import axios from 'axios';
import { mapActions, mapState } from 'pinia';
import router from '@/router';
import Cookies from 'js-cookie';

import { useAdminStore } from '@/stores/adminStore.js';

export default {
    components: {
    },
    data() {
        return {
            permission: Cookies.get('permission'),
        };
    },
    computed: {
        ...mapState(useAdminStore, ['statistics', 'permissionDenied']),
    },
    mounted() {
        this.fetchStatistics();
    },
    methods: {
        ...mapActions(useAdminStore, ['fetchStatisticsApi']),
        async fetchStatistics() {
            try {
                await this.fetchStatisticsApi();
            } catch (error) {
                console.error('Error fetching statistics:', error);
            } finally {
                this.loading = false;
            }
        }
    }
};
</script>

<template>
    <h1>Admin</h1>
</template>

<style scoped>

</style>
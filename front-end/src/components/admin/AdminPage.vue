<script>
import axios from 'axios';
import router from '@/router';
import Cookies from 'js-cookie';

export default {
    components: {
    },
    data() {
        return {
            permission: Cookies.get('permission'),
        };
    },
    mounted() {
        console.log(this.permission)
    },
    methods: {
        
    }
};
</script>

<template>
    <h1>Admin</h1>
</template>

<style scoped>

</style>
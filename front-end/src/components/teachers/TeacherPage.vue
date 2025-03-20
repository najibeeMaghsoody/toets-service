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
    <div style="display: flex; justify-content: center; align-items: center; height: 100vh;">
        <mdui-button>Exams</mdui-button>
    </div>
  </template>

<style scoped>

</style>
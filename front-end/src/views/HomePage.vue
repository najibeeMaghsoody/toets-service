<script>
import axios from 'axios';
import router from '@/router';
import Cookies from 'js-cookie';
import Spinner from '@/components/Spinner.vue';

export default {
    components: {
        Spinner
    },
    data() {
        return {
            permission: Cookies.get('permission'),
        };
    },
    methods: {
        
    }
};
</script>

<template>
    <div class="student" v-if="permission === 'student'">
        <h1>Student</h1>
    </div>
    <div class="teacher" v-else-if="permission === 'teacher'">
        <h1>Teacher</h1>
    </div>
    <div class="admin" v-else-if="permission === 'admin'">
        <h1>Admin</h1>
    </div>
</template>

<style scoped>

</style>
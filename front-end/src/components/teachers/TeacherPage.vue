<script>
import axios from 'axios';
import router from '@/router';
import Cookies from 'js-cookie';

export default {
    data() {
        return {
            permission: Cookies.get('permission'),
        };
    },
    mounted() {
        console.log(this.permission);
    },
    methods: {
        goToExams() {
            router.push({ name: 'ExamsPage' });
        },
        goToStudents() {
            router.push({ name: 'StudentsPage' });
        },
        goToGroups() {
            router.push({ name: 'GroupsPage' });
        }
    }
};
</script>

<template>
    <div style="display: flex; flex-direction: row; justify-content: center; align-items: center; height: 100vh;">
        <mdui-button @click="goToExams">Exams</mdui-button>
        <mdui-button @click="goToStudents">Students</mdui-button>
        <mdui-button @click="goToGroups">Groups</mdui-button>
    </div>
</template>

<style scoped>
/* Add your styles here */
</style>
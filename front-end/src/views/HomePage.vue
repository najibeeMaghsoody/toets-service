<script>
import axios from 'axios';
import router from '@/router';
import Cookies from 'js-cookie';
import AdminPage from '@/components/admin/AdminPage.vue';
import TeachersPage from '@/components/teachers/TeacherPage.vue';
import StudentDashboard from '@/components/student/StudentDashboard.vue';

export default {
    components: {
        AdminPage,
        TeachersPage,
        StudentDashboard,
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
    <div class="student" v-if="permission === 'student'">
        <StudentDashboard />
    </div>
    <div class="teacher" v-else-if="permission === 'teacher'">
        <h1>Teacher</h1>
        <TeachersPage />
    </div>
    <div class="admin" v-else-if="permission === 'admin'">
        <AdminPage />
    </div>
</template>

<style scoped>

</style>
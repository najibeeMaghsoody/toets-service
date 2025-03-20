<script>
import axios from 'axios';

export default {
    data() {
        return {
            students: [],
        };
    },
    mounted() {
        this.fetchStudents();
    },
    methods: {
        fetchStudents() {
            axios.get('/api/students')
                .then(response => {
                    this.students = response.data;
                })
                .catch(error => {
                    console.error('Error fetching students:', error);
                });
        }
    }
};
</script>

<template>
    <div>
        <h1>Students</h1>
        <ul>
            <li v-for="student in students" :key="student.id">
                {{ student.name }}
            </li>
        </ul>
    </div>
</template>

<style scoped>
/* Add your styles here */
</style>

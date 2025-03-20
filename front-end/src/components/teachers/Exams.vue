<script>
import axios from 'axios';

export default {
    data() {
        return {
            exams: [],
        };
    },
    mounted() {
        this.fetchExams();
    },
    methods: {
        fetchExams() {
            axios.get('/api/exams')
                .then(response => {
                    this.exams = response.data;
                })
                .catch(error => {
                    console.error('Error fetching exams:', error);
                });
        }
    }
};
</script>

<template>
    <div>
        <h1>Exams</h1>
        <ul>
            <li v-for="exam in exams" :key="exam.id">
                {{ exam.title }}
            </li>
        </ul>
    </div>
</template>

<style scoped>
/* Add your styles here */
</style>

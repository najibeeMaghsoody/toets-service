<script>
import { mapActions, mapState } from 'pinia';
import { useTeacherStore } from '@/stores/teacherStore.js';

export default {
    data() {
        return {
            results: [],
            loading: true,
            errorMessage: '',
        };
    },
    props: {
        examId: {
            type: Number,
            required: true,
        },
    },
    computed: {
        ...mapState(useTeacherStore, ['token']),
    },
    mounted() {
        this.fetchResults();
    },
    methods: {
        ...mapActions(useTeacherStore, ['fetchExamResults']),
        async fetchResults() {
            this.loading = true;
            this.errorMessage = '';
            try {
                this.results = await this.fetchExamResults(this.examId);
            } catch (error) {
                this.errorMessage = error.response?.data?.message || 'Failed to fetch results.';
                console.error('Error fetching results:', error);
            } finally {
                this.loading = false;
            }
        },
    },
};
</script>

<template>
    <div class="results-page">
        <h1>Exam Results</h1>
        <Spinner v-if="loading" />
        <div v-if="errorMessage" class="error-message">
            <p class="text-red-500">{{ errorMessage }}</p>
        </div>
        <table v-if="!loading && !errorMessage" class="results-table">
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Score</th>
                    <th>Completed At</th>
                    <th>Retake</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="result in results" :key="result.id">
                    <td>{{ result.student_name }}</td>
                    <td>{{ result.score }}</td>
                    <td>{{ result.completed_at || 'Not Completed' }}</td>
                    <td>{{ result.is_retake ? 'Yes' : 'No' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
.results-page {
    padding: 20px;
}

.results-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.results-table th,
.results-table td {
    border: 1px solid #ddd;
    padding: 8px;
    text-align: left;
}

.results-table th {
    background-color: #f4f4f4;
    font-weight: bold;
}

.error-message {
    margin-top: 20px;
    color: red;
}
</style>

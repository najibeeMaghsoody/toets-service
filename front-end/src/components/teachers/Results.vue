<script>
import { mapActions, mapState } from 'pinia';
import { useTeacherStore } from '@/stores/teacherStore.js';
import axios from 'axios';

export default {
    data() {
        return {
            results: [],
            selectedExamId: null,
            loadingExams: true,
            loadingResults: false,
            errorMessage: '',
            showReassignDialog: false,
            reassignStudentId: null,
            reassignStartTime: '',
            reassignEndTime: '',
            reassignErrorMessage: '',
        };
    },
    computed: {
        ...mapState(useTeacherStore, ['exams', 'token']), // Use the `exams` state directly from the store
    },
    mounted() {
        this.loadExams();
    },
    methods: {
        ...mapActions(useTeacherStore, ['fetchExams', 'fetchExamResults', 'createExamAssignment']),
        async loadExams() {
            this.loadingExams = true;
            this.errorMessage = '';
            try {
                await this.fetchExams();
            } catch (error) {
                this.errorMessage = error.response?.data?.message || 'Failed to fetch exams.';
                console.error('Error fetching exams:', error);
            } finally {
                this.loadingExams = false;
            }
        },
        async fetchResults(examId) {
            this.loadingResults = true;
            this.errorMessage = '';
            this.selectedExamId = examId;
            try {
                const response = await this.fetchExamResults(examId);
                if (response && response.success && Array.isArray(response.rows)) {
                    this.results = response.rows.map(result => ({
                        id: result.id,
                        student_name: result.student_name,
                        score: result.score,
                        completed_at: result.completed_at ? new Date(result.completed_at).toLocaleString() : 'Not Completed',
                        is_retake: result.is_retake,
                    }));
                } else {
                    this.results = [];
                    throw new Error('Unexpected response format');
                }
            } catch (error) {
                this.errorMessage = error.response?.data?.message || 'Failed to fetch results.';
                console.error('Error fetching results:', error);
            } finally {
                this.loadingResults = false;
            }
        },
        async reassignExam(studentId) {
            try {
                await this.createExamAssignment({
                    exam_id: this.selectedExamId,
                    student_id: studentId,
                    start_time: null, // Adjust if needed
                    end_time: null, // Adjust if needed
                    max_allowed_mistakes: 0, // Adjust if needed
                });

                alert(`Exam reassigned to student with ID: ${studentId}`);
            } catch (error) {
                console.error('Error reassigning exam:', error);
                alert('Failed to reassign exam. Please try again.');
            }
        },
        openReassignDialog(studentId) {
            this.reassignStudentId = studentId;
            this.reassignStartTime = '';
            this.reassignEndTime = '';
            this.reassignErrorMessage = '';
            this.showReassignDialog = true;
        },
        async confirmReassignExam() {
            if (!this.reassignStartTime || !this.reassignEndTime) {
                this.reassignErrorMessage = 'Start time and end time are required.';
                return;
            }

            try {
                await this.createExamAssignment({
                    exam_id: this.selectedExamId,
                    student_id: this.reassignStudentId,
                    start_time: this.reassignStartTime.replace('T', ' '),
                    end_time: this.reassignEndTime.replace('T', ' '),
                    max_allowed_mistakes: 0, // Adjust if needed
                });

                alert(`Exam reassigned to student with ID: ${this.reassignStudentId}`);
                this.showReassignDialog = false;
            } catch (error) {
                console.error('Error reassigning exam:', error);
                alert('Failed to reassign exam. Please try again.');
            }
        },
    },
};
</script>

<template>
    <div class="results-page">
        <h1>Exam Results</h1>

        <!-- Exams Card List -->
        <div v-if="loadingExams" class="loading-message">Loading exams...</div>
        <div v-else-if="errorMessage" class="error-message">
            <p class="text-red-500">{{ errorMessage }}</p>
        </div>
        <div v-else class="mdui-grid gap-4 grid grid-cols-auto-fill">
            <mdui-card
                v-for="exam in exams"
                :key="exam.id"
                class="p-4 rounded-lg card-background select-none flex flex-col border border-gray-300 relative"
                @click="fetchResults(exam.id)"
            >
                <div class="mdui-card-primary">
                    <div class="mdui-card-primary-title">{{ exam.title }}</div>
                    <div class="mdui-card-primary-subtitle">{{ exam.description }}</div>
                </div>
            </mdui-card>
        </div>

        <!-- Results Table -->
        <div v-if="loadingResults" class="loading-message">Loading results...</div>
        <div v-else-if="selectedExamId && results.length === 0" class="no-results-message">
            No results found for this exam.
        </div>
        <div v-else-if="selectedExamId && results.length > 0" class="mdui-table-fluid">
            <table class="mdui-table mdui-table-hoverable">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Score</th>
                        <th>Completed At</th>
                        <th>Retake</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="result in results" :key="result.id">
                        <td>{{ result.student_name }}</td>
                        <td>{{ result.score }}</td>
                        <td>{{ result.completed_at }}</td>
                        <td>{{ result.is_retake }}</td>
                        <td>
                            <button
                                v-if="result.score < 5.5"
                                class="mdui-btn mdui-btn-raised mdui-color-theme-accent"
                                @click="openReassignDialog(result.id)"
                            >
                                Reassign
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Reassign Dialog -->
        <mdui-dialog :open="showReassignDialog" @close="showReassignDialog = false">
            <div class="mdui-dialog-title">Reassign Exam</div>
            <div class="mdui-dialog-content">
                <mdui-text-field
                    label="Start Time"
                    type="datetime-local"
                    v-model="reassignStartTime"
                    class="mb-4"
                />
                <mdui-text-field
                    label="End Time"
                    type="datetime-local"
                    v-model="reassignEndTime"
                    class="mb-4"
                />
                <p v-if="reassignErrorMessage" class="text-red-500">{{ reassignErrorMessage }}</p>
            </div>
            <div class="mdui-dialog-actions">
                <mdui-button @click="showReassignDialog = false">Cancel</mdui-button>
                <mdui-button @click="confirmReassignExam">Reassign</mdui-button>
            </div>
        </mdui-dialog>
    </div>
</template>

<style scoped>
.results-page {
    padding: 20px;
}

.mdui-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}

.mdui-card {
    background-color: #fff;
    transition: transform 0.2s, box-shadow 0.2s;
    border-radius: 10px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    padding: 16px;
    cursor: pointer;
}

.mdui-card:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
}

.error-message,
.loading-message,
.no-results-message {
    margin-top: 20px;
    color: red;
}

.mdui-btn {
    margin: 0;
    padding: 5px 10px;
    font-size: 14px;
}
</style>

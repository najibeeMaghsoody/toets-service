<script>
import { mapActions, mapState } from 'pinia';
import { useTeacherStore } from '@/stores/teacherStore.js';
import Spinner from '@/components/Spinner.vue';

export default {
    components: {
        Spinner,
    },
    data() {
        return {
            editingExamId: null,
            editingExamName: '',
            editingExamQuestions: [],
            showEditExamModal: false,
            permissionDenied: false,
            loading: true,
            loadingQuestions: false, // Add this line
        };
    },
    computed: {
        ...mapState(useTeacherStore, ['exams', 'permissionDenied']),
    },
    mounted() {
        this.loadExams();
    },
    watch: {
        permissionDenied(newValue) {
            if (newValue) {
                const snackbar = document.querySelector(".apiCallFailed");
                snackbar.open = true;
            }
        },
        exams(newValue) {
            console.log('Exams:', newValue);
        },
    },
    methods: {
        ...mapActions(useTeacherStore, {
            fetchExams: 'fetchExams',
            fetchExamQuestions: 'fetchExamQuestions',
            fetchQuestionAnswers: 'fetchQuestionAnswers',
            updateExam: 'updateExam',
            updateQuestion: 'updateQuestion',
            updateAnswer: 'updateAnswer',
            removeExam: 'deleteExam'
        }),
        async loadExams() {
            try {
                await this.fetchExams();
            } catch (error) {
                console.error('Error fetching exams:', error);
                this.permissionDenied = true;
            } finally {
                this.loading = false;
            }
        },
        async openEditExamModal(exam) {
            this.editingExamId = exam.id;
            this.editingExamName = exam.title;
            this.showEditExamModal = true;
            this.loadingQuestions = true; // Add this line
            try {
                const questions = await this.fetchExamQuestions(exam.id);
                for (const question of questions) {
                    question.answers = await this.fetchQuestionAnswers(question.id);
                }
                this.editingExamQuestions = questions;
            } catch (error) {
                console.error('Error fetching exam questions and answers:', error);
            } finally {
                this.loadingQuestions = false; // Add this line
            }
        },
        closeEditExamModal() {
            this.showEditExamModal = false;
            this.editingExamId = null;
            this.editingExamName = '';
            this.editingExamQuestions = [];
        },
        async saveExam() {
            try {
                await this.updateExam(this.editingExamId, { title: this.editingExamName });
                for (const question of this.editingExamQuestions) {
                    await this.updateQuestion(question.id, { text: question.text });
                    for (const answer of question.answers) {
                        await this.updateAnswer(answer.id, { text: answer.text, is_correct: answer.is_correct });
                    }
                }
                this.closeEditExamModal();
            } catch (error) {
                console.error('Error saving exam:', error);
            }
        },
        async deleteExamById(examId) {
            try {
                await this.removeExam(examId);
                this.exams = this.exams.filter(exam => exam.id !== examId);
            } catch (error) {
                console.error('Error deleting exam:', error);
            }
        }
    }
};
</script>

<template>
    <NavigationRail />
    <div class="flex-1 p-6">
        <h2 class="mb-4">Exams:</h2>
        <Spinner v-if="loading" />
        <div class="mdui-grid gap-4 grid grid-cols-auto-fill"
            style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
            <mdui-card v-for="exam in exams" :key="exam.id" class="p-4 rounded-lg card-background select-none flex flex-col border border-gray-300">
                <div class="relative w-full flex justify-between items-center">
                    <h3>{{ exam.title }}</h3>
                    <div>
                        <mdui-button-icon icon="edit" @click="openEditExamModal(exam)" />
                        <mdui-button-icon icon="delete" @click="deleteExamById(exam.id)" />
                    </div>
                </div>
                <p>{{ exam.description }}</p>
            </mdui-card>
        </div>

        <!-- Edit Exam Modal -->
        <mdui-dialog :open="showEditExamModal" @close="closeEditExamModal" class="m-4">
            <div class="mdui-dialog-title">Edit Exam</div>
            <div class="mdui-dialog-content">
                <mdui-text-field label="Title" v-model="editingExamName" class="mb-4" />
                <h4 class="mb-2">Questions</h4>
                <Spinner v-if="loadingQuestions" />
                <ul v-else> <!-- Add v-else -->
                    <li v-for="(question, qIndex) in editingExamQuestions" :key="question.id" class="mb-4">
                        <mdui-text-field label="Question" v-model="question.text" class="mb-2" />
                        <ul>
                            <li v-for="(answer, aIndex) in question.answers" :key="answer.id" class="flex items-center mb-2">
                                <mdui-text-field label="Answer" v-model="answer.text" class="flex-1 mr-2" />
                                <mdui-checkbox v-model="answer.is_correct">Correct</mdui-checkbox>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
            <mdui-dialog-actions class="mt-4">
                <mdui-button @click="closeEditExamModal" class="mr-2">Cancel</mdui-button>
                <mdui-button @click="saveExam">Save</mdui-button>
            </mdui-dialog-actions>
        </mdui-dialog>
    </div>
    <mdui-snackbar class="apiCallFailed bg-red-300" closeable>❌ Failed to load Exams</mdui-snackbar>
</template>

<style scoped>
.mdui-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
    padding: 16px;
}

.mdui-card {
    transition: transform 0.2s;
}

.mdui-card:hover {
    transform: scale(1.05);
}
</style>

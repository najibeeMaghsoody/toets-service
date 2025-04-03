<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useStudentStore } from '@/stores/studentStore';

const route = useRoute();
const router = useRouter();
const studentStore = useStudentStore();
const questions = ref([]);
const answers = ref({});
const loading = ref(true);

onMounted(async () => {
    const examAttemptId = route.params.attemptId;
    if (!examAttemptId) {
        console.error("Exam attempt ID is undefined");
        return;
    }

    loading.value = true;

    try {
        questions.value = await studentStore.fetchExamQuestions(examAttemptId);
    } catch (error) {
        console.error('Error fetching questions:', error);
    } finally {
        loading.value = false;
    }
});

const submitExam = async () => {
    try {
        const examAttemptId = route.params.attemptId;
        const formattedAnswers = Object.entries(answers.value).map(([questionId, answerOptionId]) => ({
            question_id: parseInt(questionId),
            answer_option_id: parseInt(answerOptionId),
        }));

        const result = await studentStore.submitExamResults(examAttemptId, formattedAnswers);
        router.push(`/student/exam/${examAttemptId}/result`);
    } catch (error) {
        console.error('Error submitting exam:', error);
    }
};
</script>

<template>
    <div class="p-6">
        <div v-if="loading" class="flex justify-center items-center h-screen">
            <p class="text-lg font-semibold">Loading questions...</p>
        </div>
        <div v-else>
            <h1 class="text-3xl font-bold mb-6">Exam Questions</h1>
            <div v-for="(question, index) in questions" :key="question.id" class="mb-6">
                <p class="text-lg font-semibold">{{ index + 1 }}. {{ question.text }}</p>
                <ul class="mt-2 space-y-2">
                    <li v-for="answer in question.answers" :key="answer.id" class="flex items-center">
                        <label class="flex items-center space-x-2">
                            <input type="radio" :name="'question-' + question.id" :value="answer.id"
                                v-model="answers[question.id]" class="form-radio text-blue-600" />
                            <span>{{ answer.text }}</span>
                        </label>
                    </li>
                </ul>
            </div>
            <button @click="submitExam" class="mt-6 px-4 py-2 bg-blue-600 text-white rounded">Submit Exam</button>
        </div>
    </div>
</template>
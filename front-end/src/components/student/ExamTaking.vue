<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useStudentStore } from '@/stores/studentStore';

const route = useRoute();
const router = useRouter();
const studentStore = useStudentStore();
const questions = ref([]);
const answers = ref({});
const currentQuestionIndex = ref(0);
const loading = ref(true);

onMounted(async () => {
    const examAttemptId = route.params.attemptId;
    if (!examAttemptId) {
        console.error("Exam attempt ID is undefined");
        return;
    }

    loading.value = true;

    try {
        const progressResponse = await studentStore.fetchExamProgress(examAttemptId);
        currentQuestionIndex.value = questions.value.findIndex(
            question => question.id === progressResponse.next_question_id
        );
        if (currentQuestionIndex.value === -1) {
            currentQuestionIndex.value = 0;
        }
        questions.value = await studentStore.fetchExamQuestions(examAttemptId);
    } catch (error) {
        console.error('Error fetching questions or progress:', error);
    } finally {
        loading.value = false;
    }
});

const saveAnswer = async () => {
    const examAttemptId = route.params.attemptId;
    const questionId = questions.value[currentQuestionIndex.value].id;
    const answerOptionId = answers.value[questionId];

    if (!answerOptionId) return;

    try {
        await studentStore.saveAnswer(examAttemptId, questionId, answerOptionId);
    } catch (error) {
        console.error('Error saving answer:', error);
    }
};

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

const goToPreviousQuestion = async () => {
    await saveAnswer();
    if (currentQuestionIndex.value > 0) {
        currentQuestionIndex.value--;
    }
};

const goToNextQuestion = async () => {
    await saveAnswer();
    if (currentQuestionIndex.value < questions.value.length - 1) {
        currentQuestionIndex.value++;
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
            <div v-if="questions.length > 0" class="mb-6">
                <p class="text-lg font-semibold">{{ currentQuestionIndex + 1 }}. {{ questions[currentQuestionIndex].text }}</p>
                <ul class="mt-2 space-y-2">
                    <li v-for="answer in questions[currentQuestionIndex].answers" :key="answer.id" class="flex items-center">
                        <label class="flex items-center space-x-2">
                            <input type="radio" :name="'question-' + questions[currentQuestionIndex].id" :value="answer.id"
                                v-model="answers[questions[currentQuestionIndex].id]" class="form-radio text-blue-600" />
                            <span>{{ answer.text }}</span>
                        </label>
                    </li>
                </ul>
            </div>
            <div class="flex justify-between mt-6">
                <button @click="goToPreviousQuestion" :disabled="currentQuestionIndex === 0" class="px-4 py-2 bg-gray-600 text-white rounded">
                    Previous
                </button>
                <button @click="goToNextQuestion" :disabled="currentQuestionIndex === questions.length - 1" class="px-4 py-2 bg-gray-600 text-white rounded">
                    Next
                </button>
            </div>
            <div class="mt-6 text-center">
                <button @click="submitExam" class="px-4 py-2 bg-blue-600 text-white rounded" v-if="currentQuestionIndex === questions.length - 1">
                    Submit Exam
                </button>
            </div>
        </div>
    </div>
</template>
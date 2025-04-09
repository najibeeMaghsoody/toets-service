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
    <div class="flex justify-center items-center h-screen">
        <div class="w-full max-w-2xl p-6">
            <div v-if="loading" class="flex justify-center items-center h-screen">
                <p class="text-lg font-semibold">Loading questions...</p>
            </div>
            <div v-else>
                <div v-if="questions.length > 0" class="mb-6">
                    <p class="text-3xl font-semibold text-center">{{ currentQuestionIndex + 1 }}. {{
                        questions[currentQuestionIndex].text }}</p>
                    <div class="flex items-center justify-center">
                        <mdui-radio-group v-model="answers[questions[currentQuestionIndex].id]">
                            <mdui-radio v-for="answer in questions[currentQuestionIndex].answers" :key="answer.id" :value="answer.id">
                                <span class="ml-1">{{ answer.text }}</span>
                            </mdui-radio>
                        </mdui-radio-group>
                    </div>
                </div>
                <div class="flex justify-between mt-6">
                    <!-- <button @click="goToPreviousQuestion" :disabled="currentQuestionIndex === 0"
                        class="px-4 py-2 bg-gray-600 text-white rounded">
                        Previous
                    </button> -->
                    <mdui-button variant="tonal" @click="goToPreviousQuestion" :disabled="currentQuestionIndex === 0">
                        Previous Question
                    </mdui-button>
                    <!-- <button v-if="currentQuestionIndex === questions.length - 1" @click="submitExam"
                        class="px-4 py-2 bg-blue-600 text-white rounded">
                        Submit Exam
                    </button> -->
                    <mdui-button variant="filled" v-if="currentQuestionIndex === questions.length - 1"
                        @click="submitExam">
                        Submit Exam
                    </mdui-button>
                    <!-- <button v-else @click="goToNextQuestion" class="px-4 py-2 bg-gray-600 text-white rounded">
                        Next
                    </button> -->
                    <mdui-button variant="tonal" v-else @click="goToNextQuestion">
                        Next Question
                    </mdui-button>
                </div>
            </div>
        </div>
    </div>
</template>
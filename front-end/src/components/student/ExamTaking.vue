<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useStudentStore } from '@/stores/studentStore';
import { format } from 'date-fns';

const route = useRoute();
const router = useRouter();
const studentStore = useStudentStore();
const questions = ref([]);
const answers = ref({});
const currentQuestionIndex = ref(0);
const loading = ref(true);
const endTime = ref(null);
const intervalId = ref(null);

const formatDateTime = (dateTime) => {
    if (!dateTime || isNaN(new Date(dateTime).getTime())) {
        return 'Invalid Date';
    }
    return format(new Date(dateTime), 'yyyy-MM-dd HH:mm');
};

onMounted(async () => {
    const examAttemptId = route.params.attemptId;
    if (!examAttemptId) {
        console.error("Exam attempt ID is undefined");
        return;
    }

    loading.value = true;

    try {
        const { questions: fetchedQuestions, end_time, progress, answeredQuestions } = await studentStore.fetchExamQuestions(examAttemptId);
        questions.value = fetchedQuestions;
        endTime.value = end_time;
        currentQuestionIndex.value = answeredQuestions.length > 0 ? answeredQuestions.length - 1 : 0;
        answers.value = answeredQuestions.reduce((acc, ans) => {
            acc[ans.question_id] = ans.answer_option_id;
            return acc;
        }, {});

        intervalId.value = setInterval(() => {
            if (new Date() > new Date(endTime.value)) {
                clearInterval(intervalId.value);
                alert('Time is up!');
                router.push('/');
            }
        }, 1000);
    } catch (error) {
        console.error('Error fetching questions or progress:', error);
    } finally {
        loading.value = false;
    }
});

onUnmounted(() => {
    if (intervalId.value) {
        clearInterval(intervalId.value);
    }
});

const saveAnswer = async () => {
    const examAttemptId = route.params.attemptId;
    const questionId = questions.value[currentQuestionIndex.value].id;
    const answerOptionId = answers.value[questionId];

    if (!answerOptionId) return;

    try {
        await studentStore.saveAnswer(examAttemptId, questionId, answerOptionId);

        // Calculate progress
        const totalQuestions = questions.value.length;
        const answeredCount = Object.keys(answers.value).length;
        const progress = (answeredCount / totalQuestions) * 100;

        await studentStore.updateProgress(examAttemptId, progress);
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
                    <p class="text-lg font-semibold text-center">Exam ends at: {{ formatDateTime(endTime) }}</p>
                    <div class="flex items-center justify-center">
                        <mdui-radio-group v-model="answers[questions[currentQuestionIndex].id]">
                            <mdui-radio v-for="answer in questions[currentQuestionIndex].answers" :key="answer.id" :value="answer.id">
                                <span class="ml-1">{{ answer.text }}</span>
                            </mdui-radio>
                        </mdui-radio-group>
                    </div>
                </div>
                <div class="flex justify-between mt-6">
                    <mdui-button variant="tonal" @click="goToPreviousQuestion" :disabled="currentQuestionIndex === 0">
                        Previous Question
                    </mdui-button>
                    <mdui-button variant="filled" v-if="currentQuestionIndex === questions.length - 1"
                        @click="submitExam">
                        Submit Exam
                    </mdui-button>
                    <mdui-button variant="tonal" v-else @click="goToNextQuestion">
                        Next Question
                    </mdui-button>
                </div>
            </div>
        </div>
    </div>
</template>
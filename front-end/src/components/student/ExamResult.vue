<script setup>
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import axios from 'axios';
import Cookies from 'js-cookie';

const route = useRoute();
const result = ref(null);
const loading = ref(true);

onMounted(async () => {
    const examAttemptId = route.params.attemptId;

    try {
        const response = await axios.get(
            `${import.meta.env.VITE_API_URL}/api/examattempt/${examAttemptId}`,
            {
                headers: {
                    Authorization: `Bearer ${Cookies.get('token')}`,
                },
            }
        );
        result.value = response.data;
    } catch (error) {
        console.error('Error fetching exam result:', error);
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="p-6">
        <div v-if="loading" class="flex justify-center items-center h-screen">
            <p class="text-lg font-semibold">Loading results...</p>
        </div>
        <div v-else-if="result">
            <h1 class="text-3xl font-bold mb-6">Exam Results</h1>
            <p class="text-lg">Score: {{ result.score }}</p>
            <p class="text-lg">Correct Answers: {{ result.correct_answers }}</p>
            <p class="text-lg">Total Questions: {{ result.total_questions }}</p>
        </div>
        <div v-else>
            <p class="text-lg font-semibold text-red-500">Failed to load exam results.</p>
        </div>
    </div>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { useStudentStore } from '@/stores/studentStore';

const route = useRoute();
const studentStore = useStudentStore();
const questions = ref([]);
const loading = ref(true);

onMounted(async () => {
    const examId = route.params.id;
    loading.value = true;

    try {
        // Fetch questions with answers from the studentStore
        questions.value = await studentStore.fetchExamQuestions(examId);
    } catch (error) {
        console.error('Error fetching questions:', error);
    } finally {
        loading.value = false;
    }
});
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
                                class="form-radio text-blue-600" />
                            <span>{{ answer.text }}</span>
                        </label>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
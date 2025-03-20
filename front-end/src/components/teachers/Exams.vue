<script setup>
import { onMounted } from 'vue';
import { useTeacherStore } from '@/stores/teacherStore';

const teacherStore = useTeacherStore();

onMounted(() => {
    teacherStore.fetchExams();
});
</script>

<template>
    <div>
        <h1>Exams</h1>
        <div class="exams-container">
            <div class="exam-card" v-for="exam in teacherStore.exams" :key="exam.id">
                <h2>{{ exam.title }}</h2>
                <p>{{ exam.description }}</p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.exams-container {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.exam-card {
    padding: 16px;
    border: 1px solid #ccc;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
</style>

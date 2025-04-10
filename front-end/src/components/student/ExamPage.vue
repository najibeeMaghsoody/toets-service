<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useStudentStore } from '@/stores/studentStore';
import axios from 'axios';
import { format } from 'date-fns';

const route = useRoute();
const router = useRouter();
const studentStore = useStudentStore();
const exam = ref(null);
const teacherName = ref('');
const loading = ref(true);

const formatDateTime = (dateTime) => {
    if (!dateTime || isNaN(new Date(dateTime).getTime())) {
        return 'Invalid Date';
    }
    return format(new Date(dateTime), 'yyyy-MM-dd HH:mm');
};

onMounted(async () => {
    const examId = route.params.id;
    await studentStore.fetchExams();

    const allExams = [
        ...(studentStore.exams.to_do || []),
        ...(studentStore.exams.finished || []),
        ...(studentStore.exams.in_progress || []),
        ...(studentStore.exams.planned || []),
    ];

    exam.value = allExams.find(e => e.id === parseInt(examId));

    if (exam.value) {
        try {
            const response = await axios.get(
                `${import.meta.env.VITE_API_URL}/api/users/${exam.value.teacher_id}`,
                {
                    headers: {
                        Authorization: `Bearer ${studentStore.token}`,
                    },
                }
            );
            teacherName.value = response.data.name;
        } catch (error) {
            console.error('Error fetching teacher name:', error);
        }
    }
    loading.value = false;
});

const startExam = async () => {
    try {
        const examAttemptId = await studentStore.startExam(exam.value.id);
        if (exam.value.status === 'In Progress') {
            router.push(`/student/exam/${examAttemptId}/take`);
        } else {
            router.push(`/student/exam/${examAttemptId}/take`);
        }
    } catch (error) {
        console.error('Error starting or continuing exam:', error);
    }
};
</script>

<template>
    <div class="flex justify-center items-center overflow-hidden">
        <div v-if="!loading && exam" class="flex flex-col md:flex-row gap-8 mx-auto">
            <div class="bg-[--md-sys-color-surface-container] shadow-lg rounded-xl p-8 w-[550px] text-center">
                <h1 class="text-3xl font-extrabold mb-6 text-[--md-sys-color-primary]">{{ exam.title }}</h1>
                <p class="text-lg mb-4 truncate">{{ exam.description }}</p>
                <p class="text-base mb-4">Created by: <span class="font-semibold">{{ teacherName }}</span></p>
                <div class="mt-4">
                    <p class="text-lg">Status:
                        <span class="font-semibold">{{ exam.status }}</span>
                    </p>
                    <p v-if="exam.status === 'Finished'" class="mt-2 text-lg">Score: <span class="font-semibold">{{
                            exam.score }}</span></p>
                    <p v-if="exam.status === 'To Do'" class="mt-2 text-lg font-semibold">Due: <span class="font-semibold">{{
                            formatDateTime(exam.start_time) }} - {{ formatDateTime(exam.end_time) }}</span></p>
                    <md-linear-progress v-if="exam.status === 'In Progress'" class="mt-2" four-color
                        :value="exam.progress / 100"></md-linear-progress>
                    <p v-if="exam.status === 'In Progress'" class="mt-2 text-lg">
                        <span class="font-semibold">{{ exam.progress }}%</span>
                    </p>
                </div>
                <div v-if="exam.status === 'Finished'" class="mt-4">
                    <p class="text-lg font-semibold">Final Score: <span class="text-green-600">{{ exam.score }}</span>
                    </p>
                </div>
                <div class="mt-6 flex justify-center gap-4">
                    <mdui-button @click="startExam" v-if="exam.status === 'To Do'">Start Exam</mdui-button>
                    <mdui-button @click="startExam" v-else-if="exam.status === 'In Progress'">Continue Exam</mdui-button>
                </div>
            </div>
        </div>
        <div v-else class="flex flex-col md:flex-row gap-8 mx-auto">
            <div class="bg-[--md-sys-color-surface-container] shadow-lg rounded-xl p-8 w-[550px]">
                <div class="animate-pulse">
                    <div class="h-8 bg-slate-700 rounded mb-6"></div>
                    <div class="h-4 bg-slate-700 rounded mb-4"></div>
                    <div class="h-4 bg-slate-700 rounded mb-4"></div>
                    <div class="mt-4">
                        <div class="h-4 bg-slate-700 rounded mb-2"></div>
                        <div class="h-4 bg-slate-700 rounded mb-2"></div>
                    </div>
                    <div class="mt-6 flex justify-center gap-4">
                        <div class="h-10 w-24 bg-slate-700 rounded"></div>
                        <div class="h-10 w-24 bg-slate-700 rounded"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
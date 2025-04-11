<script setup>
import { ref, onMounted, computed } from 'vue';
import { useStudentStore } from '@/stores/studentStore';
import { format } from 'date-fns';

const studentStore = useStudentStore();

const loading = ref(true);
const toDoExams = ref([]);
const finishedExams = ref([]);
const inProgressExams = ref([]);
const plannedExams = ref([]);

const formatDateTime = (dateTime) => {
    if (!dateTime || isNaN(new Date(dateTime).getTime())) {
        return 'Invalid Date';
    }
    return format(new Date(dateTime), 'yyyy-MM-dd HH:mm');
};

onMounted(async () => {
    try {
        await studentStore.fetchExams();

        const uniqueExams = new Map();
        const allExams = [
            ...(studentStore.exams.to_do || []),
            ...(studentStore.exams.finished || []),
            ...(studentStore.exams.in_progress || []),
            ...(studentStore.exams.planned || []),
        ];

        allExams.forEach(exam => {
            const key = `${exam.id}-${exam.status}`;
            if (!uniqueExams.has(key)) {
                uniqueExams.set(key, exam);
            }
        });

        const filteredExams = Array.from(uniqueExams.values());

        toDoExams.value = filteredExams.filter(e => e.status === 'To Do');
        finishedExams.value = filteredExams.filter(e => e.status === 'Finished');
        inProgressExams.value = filteredExams.filter(e => e.status === 'In Progress');
        plannedExams.value = filteredExams.filter(e => e.status === 'Planned');
    } catch (error) {
        console.error('Error fetching exams:', error);
    } finally {
        loading.value = false;
    }
});

const allExams = computed(() => {
    return [
        ...(studentStore.exams.to_do || []),
        ...(studentStore.exams.finished || []),
        ...(studentStore.exams.in_progress || []),
        ...(studentStore.exams.planned || []),
    ];
});

const sortColumn = ref('');
const sortOrder = ref('asc');

const sortTable = (column) => {
    if (sortColumn.value === column) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortColumn.value = column;
        sortOrder.value = 'asc';
    }

    studentStore.exams.sort((a, b) => {
        let result = 0;
        if (a[column] < b[column]) {
            result = -1;
        } else if (a[column] > b[column]) {
            result = 1;
        }
        return sortOrder.value === 'asc' ? result : -result;
    });
};
</script>

<template>
    <!-- Top Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 m-5 gap-4">
        <!-- Tests to be done -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Tests to be done</h2>
            <div v-if="toDoExams.length">
                <div v-for="test in toDoExams" :key="test.id"
                    class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-between items-center">
                    <p class="text-lg">{{ test.title }}</p>
                    <p class="text-base font-bold">Due: {{ formatDateTime(test.start_time) }} - {{ formatDateTime(test.end_time) }}</p>
                </div>
            </div>
            <div v-else-if="loading"
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                <div class="animate-pulse">
                    <p class="text-lg mb-2 bg-slate-700 h-6 w-1/2 rounded"></p>
                    <div class="bg-slate-700 h-4 w-full rounded"></div>
                </div>
            </div>
            <div v-else
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-center items-center">
                <p class="text-lg font-bold">No tests have been found</p>
            </div>
        </div>

        <!-- Scores Received -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Scores received</h2>
            <div v-if="finishedExams.length">
                <div v-for="test in finishedExams" :key="test.id"
                    class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-between items-center">
                    <p class="text-lg">{{ test.title }}</p>
                    <p class="text-base font-bold">Score: {{ test.score }}</p>
                </div>
            </div>
            <div v-else-if="loading"
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                <div class="animate-pulse">
                    <p class="text-lg mb-2 bg-slate-700 h-6 w-1/2 rounded"></p>
                    <div class="bg-slate-700 h-4 w-full rounded"></div>
                </div>
            </div>
            <div v-else
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-center items-center">
                <p class="text-lg font-bold">No tests have been found</p>
            </div>
        </div>

        <!-- Tests in progress -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Test in progress</h2>
            <div v-if="inProgressExams.length">
                <div v-for="test in inProgressExams" :key="test.id"
                    class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                    <p class="text-lg mb-2">{{ test.title }}</p>
                    <md-linear-progress four-color :value="test.progress / 100"></md-linear-progress>
                </div>
            </div>
            <div v-else-if="loading"
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                <div class="animate-pulse">
                    <p class="text-lg mb-2 bg-slate-700 h-6 w-1/2 rounded"></p>
                    <div class="bg-slate-700 h-4 w-full rounded"></div>
                </div>
            </div>
            <div v-else
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-center items-center">
                <p class="text-lg font-bold">No tests have been found</p>
            </div>
        </div>
    </div>

    <!-- Detailed table -->
    <div class="m-5">
        <div variant="outlined" class="p-4 w-full shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">All tests</h2>
            <table class="min-w-full divide-y">
                <thead>
                    <tr>
                        <th @click="sortTable('title')"
                            class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider cursor-pointer">
                            Test
                        </th>
                        <th @click="sortTable('status')"
                            class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider cursor-pointer">
                            Status
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="test in allExams" :key="test.id">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <a :href="`/student/exam/${test.id}`" class="hover:underline">{{ test.title }}</a>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.status }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span v-if="test.status === 'To Do'">Due: {{ formatDateTime(test.end_time) }}</span>
                            <span v-if="test.status === 'Finished'">Score: {{ test.score }}</span>
                            <span v-if="test.status === 'In Progress'">Progress: {{ test.progress }}%</span>
                            <span v-if="test.status === 'Planned'">Planned on {{ formatDateTime(test.start_time) }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<style scoped>
md-linear-progress {
    --_track-color: #261d20 !important;
}
</style>
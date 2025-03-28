<script setup>
import { ref, onMounted } from 'vue';
import { useStudentStore } from '@/stores/studentStore';

const studentStore = useStudentStore();
const loading = ref(true);

onMounted(async () => {
    await studentStore.fetchExams();
    loading.value = false;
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
            <div v-if="studentStore.exams.some(exam => exam.status === 'To do')">
                <div v-for="test in studentStore.exams.filter(exam => exam.status === 'To do')" :key="test.id"
                    class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-between items-center">
                    <p class="text-lg">{{ test.title }}</p>
                    <p class="text-base font-bold">Due: {{ test.start_time }}</p>
                </div>
            </div>
            <div v-else-if="loading" class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                <div class="animate-pulse">
                    <p class="text-lg mb-2 bg-slate-700 h-6 w-1/2 rounded"></p>
                    <div class="bg-slate-700 h-4 w-full rounded"></div>
                </div>
            </div>
            <div v-else class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-center items-center">
                <p class="text-lg font-bold">No tests have been found</p>
            </div>
        </div>

        <!-- Scores Received -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Scores received</h2>
            <div v-if="studentStore.exams.some(exam => exam.status === 'Finished')">
                <div v-for="test in studentStore.exams.filter(exam => exam.status === 'Finished')" :key="test.id"
                    class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-between items-center">
                    <p class="text-lg">{{ test.title }}</p>
                    <p class="text-base font-bold">Score: {{ test.score }}</p>
                </div>
            </div>
            <div v-else-if="loading" class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                <div class="animate-pulse">
                    <p class="text-lg mb-2 bg-slate-700 h-6 w-1/2 rounded"></p>
                    <div class="bg-slate-700 h-4 w-full rounded"></div>
                </div>
            </div>
            <div v-else class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-center items-center">
                <p class="text-lg font-bold">No tests have been found</p>
            </div>
        </div>

        <!-- Tests in progress -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Test in progress</h2>
            <div v-if="studentStore.exams.some(exam => exam.status === 'In Progress')">
                <div v-for="test in studentStore.exams.filter(exam => exam.status === 'In Progress')" :key="test.id"
                    class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                    <p class="text-lg mb-2">{{ test.title }}</p>
                    <md-linear-progress four-color :value="test.progress / 100"></md-linear-progress>
                </div>
            </div>
            <div v-else-if="loading" class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl">
                <div class="animate-pulse">
                    <p class="text-lg mb-2 bg-slate-700 h-6 w-1/2 rounded"></p>
                    <div class="bg-slate-700 h-4 w-full rounded"></div>
                </div>
            </div>
            <div v-else class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-center items-center">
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
                    <tr v-for="test in studentStore.exams" :key="test.id">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <a :href="`/student/exam/${test.id}`" class="hover:underline">{{ test.title }}</a>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.status }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span v-if="test.status === 'To do'">Due: {{ test.start_time }}</span>
                            <span v-if="test.status === 'Finished'">Score: {{ test.score }}</span>
                            <span v-if="test.status === 'In progress'">Progress: {{ test.progress }}%</span>
                            <span v-if="test.status === 'Planned'">Planned</span>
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
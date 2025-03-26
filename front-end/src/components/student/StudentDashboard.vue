<script setup>
import { ref, onMounted } from 'vue';
import { useStudentStore } from '@/stores/studentStore';

const studentStore = useStudentStore();

onMounted(() => {
    studentStore.fetchExams();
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
            <div v-for="test in studentStore.exams.filter(exam => exam.status === 'To do')" :key="test.id"
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-between items-center">
                <p class="text-lg">{{ test.title }}</p>
                <p class="text-base font-bold">Due: {{ test.start_time }}</p>
            </div>
        </div>

        <!-- Grades received -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Grades received</h2>
            <ul>
                <li v-for="grade in studentStore.exams.filter(exam => exam.status === 'Finished')" :key="grade.id"
                    class="mb-1">
                    {{ grade.title }} - Grade: {{ grade.grade }}
                </li>
            </ul>
        </div>

        <!-- Tests in progress -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Tests in progress</h2>
            <ul>
                <li v-for="test in studentStore.exams.filter(exam => exam.status === 'In progress')" :key="test.id"
                    class="mb-1">
                    {{ test.title }} - Progress:
                    <mdui-linear-progress :value="test.progress / 100"></mdui-linear-progress>
                </li>
            </ul>
        </div>
    </div>

    <!-- Detailed table -->
    <div class="m-5">
        <div variant="outlined" class="p-4 w-full shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Detailed Tests Information</h2>
            <table class="min-w-full divide-y">
                <thead>
                    <tr>
                        <th @click="sortTable('title')"
                            class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider cursor-pointer">
                            Test Title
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
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.title }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.status }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span v-if="test.status === 'To do'">Due: {{ test.start_time }}</span>
                            <span v-if="test.status === 'Finished'">Grade: {{ test.grade }}</span>
                            <span v-if="test.status === 'In progress'">Progress: {{ test.progress }}%</span>
                            <span v-if="test.status === 'Planned'">Planned</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
<script setup>
import { ref } from 'vue';

const testsToDo = [
    { id: 1, title: 'English Writing', dueDate: '2023-10-10' },
    { id: 2, title: 'English Listening', dueDate: '2023-10-15' },
];

const gradesReceived = [
    { id: 1, title: 'Elective Exam Web', grade: 'A' },
    { id: 2, title: 'Dutch Listening', grade: 'B+' },
];

const testsInProgress = [
    { id: 1, title: 'Math', progress: 50 },
    { id: 2, title: 'Dutch Writing', progress: 75 },
];

const allTests = ref([
    { id: 1, title: 'English Writing', status: 'To Do', dueDate: '2023-10-10' },
    { id: 2, title: 'English Listening', status: 'To Do', dueDate: '2023-10-15' },
    { id: 3, title: 'Elective Exam Web', status: 'Completed', grade: 'A' },
    { id: 4, title: 'Dutch Listening', status: 'Completed', grade: 'B+' },
    { id: 5, title: 'Math', status: 'In Progress', progress: 50 },
    { id: 6, title: 'Dutch Writing', status: 'Planned' },
]);

const sortColumn = ref('');
const sortOrder = ref('asc');

const sortTable = (column) => {
    if (sortColumn.value === column) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortColumn.value = column;
        sortOrder.value = 'asc';
    }

    allTests.value.sort((a, b) => {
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
            <div v-for="test in testsToDo" :key="test.id"
                class="p-4 pt-8 pb-8 mb-4 shadow-md bg-[--md-sys-color-surface-container-highest] rounded-xl flex justify-between items-center">
                <p class="text-lg">{{ test.title }}</p>
                <p class="text-base font-bold">Due: {{ test.dueDate }}</p>
            </div>
        </div>

        <!-- Grades received -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Grades received</h2>
            <ul>
                <li v-for="grade in gradesReceived" :key="grade.id" class="mb-1">
                    {{ grade.title }} - Grade: {{ grade.grade }}
                </li>
            </ul>
        </div>

        <!-- Tests in progress -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Tests in progress</h2>
            <ul>
                <li v-for="test in testsInProgress" :key="test.id" class="mb-1">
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
                    <tr v-for="test in allTests" :key="test.id">
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.title }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.status }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span v-if="test.status === 'To Do'">Due: {{ test.dueDate }}</span>
                            <span v-if="test.status === 'Completed'">Grade: {{ test.grade }}</span>
                            <span v-if="test.status === 'In Progress'">Progress: {{ test.progress }}%</span>
                            <span v-if="test.status === 'Planned'">Planned</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
<script setup>
const testsToDo = [
    { id: 1, name: 'Math Test', dueDate: '2023-10-10' },
    { id: 2, name: 'Science Test', dueDate: '2023-10-15' },
];

const gradesReceived = [
    { id: 1, name: 'History Test', grade: 'A' },
    { id: 2, name: 'Geography Test', grade: 'B+' },
];

const testsInProgress = [
    { id: 1, name: 'English Test', progress: 50 },
    { id: 2, name: 'Physics Test', progress: 75 },
];

const allTests = [
    { id: 1, name: 'Math Test', status: 'To Do', dueDate: '2023-10-10' },
    { id: 2, name: 'Science Test', status: 'To Do', dueDate: '2023-10-15' },
    { id: 3, name: 'History Test', status: 'Completed', grade: 'A' },
    { id: 4, name: 'Geography Test', status: 'Completed', grade: 'B+' },
    { id: 5, name: 'English Test', status: 'In Progress', progress: 50 },
    { id: 6, name: 'Physics Test', status: 'In Progress', progress: 75 },
];
</script>

<template>
    <!-- Top Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 m-5 gap-4">
        <!-- Tests to be done -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Tests to be done</h2>
            <ul>
                <li v-for="test in testsToDo" :key="test.id" class="mb-1">
                    {{ test.name }} - Due: {{ test.dueDate }}
                </li>
            </ul>
        </div>

        <!-- Grades received -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Grades received</h2>
            <ul>
                <li v-for="grade in gradesReceived" :key="grade.id" class="mb-1">
                    {{ grade.name }} - Grade: {{ grade.grade }}
                </li>
            </ul>
        </div>

        <!-- Tests in progress -->
        <div variant="outlined" class="p-4 shadow-md bg-[--md-sys-color-surface-container] rounded-xl">
            <h2 class="text-xl font-bold mb-2">Tests in progress</h2>
            <ul>
                <li v-for="test in testsInProgress" :key="test.id" class="mb-1">
                    {{ test.name }} - Progress:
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
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Test Name
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Status
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="test in allTests" :key="test.id">
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ test.status }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span v-if="test.status === 'To Do'">Due: {{ test.dueDate }}</span>
                            <span v-if="test.status === 'Completed'">Grade: {{ test.grade }}</span>
                            <span v-if="test.status === 'In Progress'">Progress: {{ test.progress }}%</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
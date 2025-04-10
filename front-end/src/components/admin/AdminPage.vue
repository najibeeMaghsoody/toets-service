<script>
import { Chart, registerables } from 'chart.js';
import { Pie } from 'vue-chartjs';
import { mapActions, mapState } from 'pinia';
import router from '@/router';
import Cookies from 'js-cookie';
import { useAdminStore } from '@/stores/adminStore.js';
import { useDialogStore } from '@/stores/dialogStore.js';

Chart.register(...registerables);

export default {
    components: {
        Pie
    },
    data() {
        return {
            permission: Cookies.get('permission'),
            chartData: {
                labels: ['Failed Exams', 'Passed Exams'],
                datasets: [
                    {
                        data: [0, 0],
                        backgroundColor: ['#ff4d4d', '#4caf50']
                    }
                ]
            },
            chartOptions: {
                responsive: true,
                maintainAspectRatio: false
            },
            fromDate: null,
            toDate: null,
            examId: null,
            isLoaded: false,
        };
    },
    computed: {
        ...mapState(useAdminStore, ['statistics', 'exams', 'permissionDenied']),
        ...mapState(useDialogStore, ['isDownloadResultsdialogOpen'])
    },

    mounted() {
        this.fetchStatistics();
        this.fetchExams();
    },
    methods: {
        ...mapActions(useAdminStore, ['fetchStatisticsApi', 'fetchExamsApi', 'downloadResultsApi']),
        ...mapActions(useDialogStore, ['openDownloadResultsDialog', 'closeDownloadResultsDialog']),
        async fetchStatistics() {
            try {
                await this.fetchStatisticsApi();
                this.updateChartData(this.statistics);
                this.isLoaded = true;
            } catch (error) {
                console.error('Error fetching statistics:', error);
            }
        },
        async fetchExams() {
            try {
                await this.fetchExamsApi();
            } catch (error) {
                console.error('Error fetching exams:', error);
            }
        },
        updateChartData(stats) {
            this.chartData.datasets[0].data = [
                stats.exams_failed_count || 0,
                stats.exams_passed_count || 0
            ];
        },
        downloadResultsClick(examId) {
            this.examId = examId;
            this.openDownloadResultsDialog();
        },
        downloadResults() {
            this.downloadResultsApi(this.examId, this.fromDate, this.toDate)
                .then(() => {
                    this.closeDownloadResultsDialog();
                    this.examId = null;
                    this.fromDate = null;
                    this.toDate = null;
                })
                .catch((error) => {
                    console.error('Error downloading results:', error);
                });
        }
    }
};
</script>

<template>
    <div class="flex-1">
        <h1>Admin Dashboard</h1>
        <div class="flex flex-wrap gap-4 p-4 pt-0">
            <mdui-card
                class="flex-1 min-w-[250px] p-8 rounded-lg bg-[--md-sys-color-surface-variant] select-none flex flex-col items-center">
                <h2>Exams Completed</h2>
                <p class="text-3xl font-bold">{{ this.statistics.exams_done_count }}</p>
            </mdui-card>

            <mdui-card
                class="flex-1 min-w-[250px] p-8 rounded-lg bg-[--md-sys-color-surface-variant] select-none flex flex-col items-center">
                <h2>Total Exams</h2>
                <p class="text-3xl font-bold">{{ this.statistics.exam_count }}</p>
            </mdui-card>

            <mdui-card
                class="flex-1 min-w-[250px] p-8 rounded-lg bg-[--md-sys-color-surface-variant] select-none flex flex-col items-center">
                <h2>Incorrect answers</h2>
                <p class="text-3xl font-bold">{{ this.statistics.incorrect_answers }}</p>
            </mdui-card>
        </div>
        <div class="flex flex-wrap gap-4 items-stretch p-4 pt-0">
            <!-- Exams List Card -->
            <div class="flex-1 min-w-[300px]">
                <mdui-card
                    class="w-full h-full p-8 rounded-lg bg-[--md-sys-color-surface-variant] select-none flex flex-col items-center">
                    <h2>Exams</h2>
                    <p class="text-3xl font-bold">{{ this.exams.length }}</p>
                    <div class="w-full">
                        <div v-for="exam in exams" :key="exam.id" class="w-full flex justify-between items-center hover:bg-[--md-sys-color-surface-variant] p-4 rounded-lg mb-2 cursor-pointer">
                            <span class="text-lg font-medium">{{ exam.title }}</span>
                            <mdui-button class="font-semibold py-1.5 px-4 rounded-md shadow-sm transition" @click="downloadResultsClick(exam.id)">
                                Download result
                            </mdui-button>
                        </div>
                    </div>
                </mdui-card>
            </div>

            <!-- Pie Chart Card -->
            <div class="flex-1 min-w-[300px] pt-2" v-if="isLoaded">
                <mdui-card class="w-full h-full rounded-lg card-background select-none flex flex-col">
                    <Pie :data="chartData" :options="chartOptions" />
                </mdui-card>
            </div>
        </div>
        <mdui-dialog class="delete-students-dialog" headline="Download Results" close-on-overlay-click
            :open="isDownloadResultsdialogOpen">
            <form @submit.prevent="downloadResults">
                <mdui-text-field label="From Date" type="date" v-model="fromDate" required />
                <mdui-text-field label="To Date" type="date" v-model="toDate" required />

                <mdui-button slot="action" @click="closeDownloadResultsDialog" class="mt-5 mr-5">No</mdui-button>
                <mdui-button slot="action" type="submit" class="mt-5 ml-10">Yes</mdui-button>
            </form>
        </mdui-dialog>


    </div>
</template>

<style scoped>
h1 {
    text-align: center;
    margin-bottom: 20px;
}
.container.preset {
    width: 100% !important;
}
</style>

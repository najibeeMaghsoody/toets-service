<script>
import { Chart, registerables } from 'chart.js';
import { Pie } from 'vue-chartjs';
import { mapActions, mapState } from 'pinia';
import router from '@/router';
import Cookies from 'js-cookie';
import { useAdminStore } from '@/stores/adminStore.js';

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
            isLoaded: false,
        };
    },
    computed: {
        ...mapState(useAdminStore, ['statistics', 'exams', 'permissionDenied']),
    },

    mounted() {
        this.fetchStatistics();
        this.fetchExams();
    },
    methods: {
        ...mapActions(useAdminStore, ['fetchStatisticsApi', 'fetchExamsApi']),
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
                const response = await this.fetchExamsApi();
                this.exams = response.data;
            } catch (error) {
                console.error('Error fetching exams:', error);
            }
        },
        updateChartData(stats) {
            console.log('Statistics:', stats);
            this.chartData.datasets[0].data = [
                stats.exams_failed_count || 0,
                stats.exams_passed_count || 0
            ];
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
                    <mdui-list class="w-full">
                        <mdui-list-item v-for="exam in exams" :key="exam.id" class="flex justify-between items-center">
                            <mdui-list-item-content>{{ exam.title }}</mdui-list-item-content>
                        </mdui-list-item>
                    </mdui-list>
                </mdui-card>
            </div>

            <!-- Pie Chart Card -->
            <div class="flex-1 min-w-[300px] pt-2" v-if="isLoaded">
                <mdui-card class="w-full h-full rounded-lg card-background select-none flex flex-col">
                    <Pie :data="chartData" :options="chartOptions" />
                </mdui-card>
            </div>
        </div>


    </div>
</template>

<style scoped>
h1 {
    text-align: center;
    margin-bottom: 20px;
}
</style>

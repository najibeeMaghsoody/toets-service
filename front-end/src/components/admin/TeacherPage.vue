<script>
import { mapActions, mapState } from 'pinia';
import { useAdminStore } from '@/stores/adminStore.js';
import Spinner from '@/components/Spinner.vue';
import Cookies from 'js-cookie';

export default {
    components: {
        // Spinner,
    },
    data() {
        return {
            // editingDeviceId: null,
            // editingDeviceName: '',
            // showEditDeviceModal: false,
            loading: true,
        };
    },
    computed: {
        ...mapState(useAdminStore, ['teachers', 'permissionDenied']),
    },
    mounted() {
        this.loadTeachers();
    },
    watch: {
        permissionDenied(newValue) {
            if (newValue) {
                const snackbar = document.querySelector(".apiCallFailed");
                snackbar.open = true;
            }
        },
        teachers(newValue) {
            console.log('Teachers:', newValue);
        },
    },
    methods: {
        ...mapActions(useAdminStore, ['fetchTeachers', ]),
        async loadTeachers() {
            try {
                await this.fetchTeachers();
            } catch (error) {
                console.error('Error fetching teachers:', error);
                this.permissionDenied = true;
            } finally {
                this.loading = false;
            }
        },
        // async removeDevice(deviceId) {
        //     const buildingId = sessionStorage.getItem('buildingId');
        //     try {
        //         await this.deleteDevice(deviceId, { building_id: buildingId });
        //     } catch (error) {
        //         console.error('Error deleting device:', error);
        //         if (error.response && error.response.status === 400) {
        //             const snackbar = document.querySelector(".apiCallFailed");
        //             snackbar.open = true;
        //         }
        //     }
        // },
    }
};
</script>

<template>
    <NavigationRail />
    <div class="flex-1 p-6">
        <h2 class="mb-4">Teachers:</h2>
        <!-- <Spinner v-if="loading" /> -->
        <div class="mdui-grid gap-4 grid grid-cols-auto-fill"
            style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
            <mdui-card v-for="teacher in teachers" :key="teacher.id" class="p-4 rounded-lg card-background select-none flex flex-col">
                <div class="relative w-full flex justify-between items-center">
                    <h3>{{ teacher.name }}</h3>
                    <div>
                        <mdui-button-icon icon="edit" @click="startEditingDevice(teacher)" />
                        <mdui-button-icon icon="delete" @click="removeDevice(teacher.id)" />
                    </div>
                </div>
            </mdui-card>
        </div>

        <!-- Edit Teacher Modal -->
        
    </div>
    <mdui-snackbar class="apiCallFailed bg-red-300" closeable>❌ Failed to load Teachers</mdui-snackbar>
</template>

<style scoped>
.mdui-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
    padding: 16px;
}

.mdui-card {
    transition: transform 0.2s;
}

.mdui-card:hover {
    transform: scale(1.05);
}
</style>
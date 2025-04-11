<script>
import { mapActions, mapState } from 'pinia';
import { useAdminStore } from '@/stores/adminStore.js';
import { useDialogStore } from '@/stores/dialogStore.js';
import TeachersDialog from '@/components/admin/TeachersDialog.vue';
import Spinner from '@/components/Spinner.vue';
import Cookies from 'js-cookie';

export default {
    components: {
        TeachersDialog,
        // Spinner,
    },
    data() {
        return {
            loading: true,
            isDeleteTeacherdialogOpen: false,
            isEditTeacherdialogOpen: false,
            teacherId: null,
            editTeacherName: '',
            editTeacherEmail: '',
            editNewPassword: false,
            editTeacherPassword: '',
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
    },
    methods: {
        ...mapActions(useAdminStore, ['fetchTeachers', 'deleteTeacherApi', 'editTeacherApi' ]),
        ...mapActions(useDialogStore, ['openAddTeacherDialog', 'closeAddTeacherDialog', 'openDeleteTeacherDialog', 'closeDeleteTeacherDialog']),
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
        startDeleteTeacher(teacher) {
            this.teacherId = teacher.id;
            console.log(this.teacherId);
            this.openDeleteTeacherDialog();
        },
        async deleteTeacher() {
            try {
                await this.deleteTeacherApi(this.teacherId);
                this.closeDeleteTeacherDialog();
                this.loadTeachers();
                this.teacherId = null;
            } catch (error) {
                console.error('Error deleting teacher:', error);
            }
        },
        openDeleteTeacherDialog(teacher) {
            this.teacherId = teacher.id;
            this.isDeleteTeacherdialogOpen = true;
        },
        closeDeleteTeacherDialog() {
            this.isDeleteTeacherdialogOpen = false;
        },
        openEditTeacherDialog(teacher) {
            this.editTeacherName = teacher.name;
            this.editTeacherEmail = teacher.email;
            this.editTeacherPassword = '';
            this.teacherId = teacher.id;
            this.isEditTeacherdialogOpen = true;
        },
        closeEditTeacherDialog() {
            this.isEditTeacherdialogOpen = false;
        },
        async editTeacher() {
            const data = {
                name: this.editTeacherName,
                email: this.editTeacherEmail,
            };
            if (this.editNewPassword) {
                data.password = this.editTeacherPassword;
            }
            const res = await this.editTeacherApi(this.teacherId, data);
            if (!res) {
                const snackbar = document.querySelector(".apiCallFailed");
                snackbar.open = true;
            } else {
                this.closeEditTeacherDialog();
                this.loadTeachers();
            }
            
        },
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
                        <mdui-button-icon icon="edit" @click="openEditTeacherDialog(teacher)" />
                        <mdui-button-icon icon="delete" @click="openDeleteTeacherDialog(teacher)" />
                    </div>
                </div>
            </mdui-card>
            <mdui-card clickable @click="openAddTeacherDialog()"
                class="p-4 rounded-lg bg-[#24242e] flex items-center justify-center device-card border-2 border-dashed border-[#4a4a5e]">
                <i class="material-symbols-outlined text-2xl">add</i>
            </mdui-card>
        </div>


        
    </div>
    <TeachersDialog />
    <mdui-dialog class="delete-teachers-dialog" headline="Are you sure you want to delete this Teacher" close-on-overlay-click
        :open="isDeleteTeacherdialogOpen">
        <form @submit.prevent="deleteTeacher">

            <mdui-button slot="action" @click="closeDeleteTeacherDialog" class="mt-5 mr-5">No</mdui-button>
            <mdui-button slot="action" type="submit" class="mt-5 ml-10">Yes</mdui-button>
        </form>
    </mdui-dialog>
    <mdui-dialog class="edit-teachers-dialog" headline="Edit Teacher" close-on-overlay-click
        :open="isEditTeacherdialogOpen">
        <form @submit.prevent="editTeacher">
            <div class="mdui-textfield">
                <mdui-text-field v-model="editTeacherName" label="Teacher Name" required />
            </div>
            <div class="mdui-textfield">
                <mdui-text-field label="Teacher mail" v-model="editTeacherEmail" required />
            </div>
            <div class="mdui-checkbox">
                <label>
                    <input type="checkbox" v-model="editNewPassword" />
                    <i class="mdui-checkbox-icon"></i>
                    Set new password
                </label>
            </div>
            <div class="mdui-textfield" v-if="editNewPassword">
                <mdui-text-field v-model="editTeacherPassword" type="password" label="Teacher password" required />
            </div>

            <mdui-button slot="action" @click="closeEditTeacherDialog" class="mt-5 mr-5">Close</mdui-button>
            <mdui-button slot="action" type="submit" class="mt-5 ml-10">Submit</mdui-button>
        </form>
    </mdui-dialog>
    <mdui-snackbar class="apiCallFailed bg-red-300" closeable>❌ Action failed</mdui-snackbar>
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

.device-card {
    margin-top: 10px;
    padding: 10px;
    background-color: var(--device-card-background);
    border-radius: 8px;
    width: 100%;
}

.mdui-card:hover {
    transform: scale(1.05);
}
</style>
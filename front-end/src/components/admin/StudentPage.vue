<script>
import { mapActions, mapState } from 'pinia';
import { useAdminStore } from '@/stores/adminStore.js';
import { useDialogStore } from '@/stores/dialogStore.js';
import StudentsDialog from '@/components/admin/StudentsDialog.vue';
import Spinner from '@/components/Spinner.vue';
import Cookies from 'js-cookie';

export default {
    components: {
        StudentsDialog,
        // Spinner,
    },
    data() {
        return {
            loading: true,
            isDeleteStudentdialogOpen: false,
            isEditStudentdialogOpen: false,
            studentId: null,
            editStudentName: '',
            editStudentEmail: '',
            editNewPassword: false,
            editStudentPassword: '',
        };
    },
    computed: {
        ...mapState(useAdminStore, ['students', 'permissionDenied']),
    },
    mounted() {
        this.loadStudents();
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
        ...mapActions(useAdminStore, ['fetchStudents', 'deleteStudentApi', 'editStudentApi' ]),
        ...mapActions(useDialogStore, ['openAddStudentDialog', 'closeAddStudentDialog', 'openDeleteStudentDialog', 'closeDeleteStudentDialog', 'openInsertStudentsFromCsv', 'closeInsertStudentsFromCsv']),
        async loadStudents() {
            try {
                await this.fetchStudents();
            } catch (error) {
                console.error('Error fetching students:', error);
                this.permissionDenied = true;
            } finally {
                this.loading = false;
            }
        },
        startDeleteStudent(student) {
            this.studentId = student.id;
            console.log(this.studentId);
            this.openDeleteStudentDialog();
        },
        async deleteStudent() {
            try {
                await this.deleteStudentApi(this.studentId);
                this.closeDeleteStudentDialog();
                this.loadStudents();
                this.studentId = null;
            } catch (error) {
                console.error('Error deleting student:', error);
            }
        },
        openDeleteStudentDialog(student) {
            this.studentId = student.id;
            this.isDeleteStudentdialogOpen = true;
        },
        closeDeleteStudentDialog() {
            this.isDeleteStudentdialogOpen = false;
        },
        openEditStudentDialog(student) {
            this.editStudentName = student.name;
            this.editStudentEmail = student.email;
            this.editStudentPassword = '';
            this.studentId = student.id;
            this.isEditStudentdialogOpen = true;
        },
        closeEditStudentDialog() {
            this.isEditStudentdialogOpen = false;
        },
        async editStudent() {
            const data = {
                name: this.editStudentName,
                email: this.editStudentEmail,
            };
            if (this.editNewPassword) {
                data.password = this.editStudentPassword;
            }
            const res = await this.editStudentApi(this.studentId, data);
            if (!res) {
                const snackbar = document.querySelector(".apiCallFailed");
                snackbar.open = true;
            } else {
                this.closeEditStudentDialog();
                this.loadStudents();
            }
            
        },
    }
};
</script>

<template>
    <NavigationRail />
    <div class="flex-1 p-6">
        <h2 class="mb-4">Students:</h2>
        <mdui-button @click="openInsertStudentsFromCsv()">Load from csv file</mdui-button>
        <!-- <Spinner v-if="loading" /> -->
        <div class="mdui-grid gap-4 grid grid-cols-auto-fill"
            style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
            <mdui-card v-for="student in students" :key="student.id" class="p-4 rounded-lg card-background select-none flex flex-col">
                <div class="relative w-full flex justify-between items-center">
                    <h3>{{ student.name }}</h3>
                    <div>
                        <mdui-button-icon icon="edit" @click="openEditStudentDialog(student)" />
                        <mdui-button-icon icon="delete" @click="openDeleteStudentDialog(student)" />
                    </div>
                </div>
            </mdui-card>
            <mdui-card clickable @click="openAddStudentDialog()"
                class="p-4 rounded-lg bg-[#24242e] flex items-center justify-center device-card border-2 border-dashed border-[#4a4a5e]">
                <i class="material-symbols-outlined text-2xl">add</i>
            </mdui-card>
        </div>
    </div>
    <StudentsDialog />
    <mdui-dialog class="delete-students-dialog" headline="Are you sure you want to delete this Student" close-on-overlay-click
        :open="isDeleteStudentdialogOpen">
        <form @submit.prevent="deleteStudent">

            <mdui-button slot="action" @click="closeDeleteStudentDialog" class="mt-5 mr-5">No</mdui-button>
            <mdui-button slot="action" type="submit" class="mt-5 ml-10">Yes</mdui-button>
        </form>
    </mdui-dialog>
    <mdui-dialog class="edit-students-dialog" headline="Edit Student" close-on-overlay-click
        :open="isEditStudentdialogOpen">
        <form @submit.prevent="editStudent">
            <div class="mdui-textfield">
                <mdui-text-field v-model="editStudentName" label="Student Name" required />
            </div>
            <div class="mdui-textfield">
                <mdui-text-field label="Student mail" v-model="editStudentEmail" required />
            </div>
            <div class="mdui-checkbox">
                <label>
                    <input type="checkbox" v-model="editNewPassword" />
                    <i class="mdui-checkbox-icon"></i>
                    Set new password
                </label>
            </div>
            <div class="mdui-textfield" v-if="editNewPassword">
                <mdui-text-field v-model="editStudentPassword" type="password" label="Student password" required />
            </div>

            <mdui-button slot="action" @click="closeEditStudentDialog" class="mt-5 mr-5">Close</mdui-button>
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
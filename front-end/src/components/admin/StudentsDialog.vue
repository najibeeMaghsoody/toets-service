<template>
    <mdui-dialog class="add-students-dialog" headline="Add New Student" close-on-overlay-click
        :open="isAddStudentdialogOpen">
        <form @submit.prevent="addStudent">
            <div class="mdui-textfield">
                <mdui-text-field v-model="newStudentName" label="Student Name" required />
            </div>
            <div class="mdui-textfield">
                <mdui-text-field label="Student mail" v-model="newStudentEmail" required />
            </div>
            <div class="mdui-textfield">
                <mdui-text-field v-model="newStudentPassword" type="password" label="Student password" required />
            </div>

            <mdui-button slot="action" @click="closeAddStudentDialog" class="mt-5 mr-5">Close</mdui-button>
            <mdui-button slot="action" type="submit" class="mt-5 ml-10">Submit</mdui-button>
        </form>
    </mdui-dialog>
    <mdui-dialog class="insert-students-from-csv" headline="Insert students from csv" :open="isInsertStudentsFromCsvOpen">
        <h3 class="pb-2">format: 1st row: name, 2nd row: email, 3rd row: password</h3>
        <div>
            <img class="" src="/img/csv-format.png" alt="1st row: name, 2nd row: email, 3rd row: password" />
        </div>
        <form class="pt-4" @submit.prevent="insertStudentsFromCsv">
            <div class="mdui-textfield">
                <input type="file" ref="fileInput" @change="handleFileChange" required />
            </div>

            <mdui-button slot="action" @click="closeInsertStudentsFromCsv" class="mt-5 mr-5">Close</mdui-button>
            <mdui-button slot="action" type="submit" class="mt-5 ml-10">Submit</mdui-button>
        </form>
    </mdui-dialog>

    <mdui-snackbar ref="snackbar" closeable>
        {{ snackbarText }}
    </mdui-snackbar>
</template>

<script setup>
import { ref } from 'vue';
import { useAdminStore } from '@/stores/adminStore';
import { useDialogStore } from '@/stores/dialogStore';
import { storeToRefs } from 'pinia';

const adminStore = useAdminStore();
const dialogStore = useDialogStore();
const snackbar = ref(null);
const snackbarText = ref('');
const { isAddStudentdialogOpen, isInsertStudentsFromCsvOpen } = storeToRefs(dialogStore);

const newStudentName = ref('');
const newStudentPassword = ref('');
const newStudentEmail = ref('');

const fileInput = ref(null);
const csvFile = ref(null);

const closeAddStudentDialog = () => {
    dialogStore.closeAddStudentDialog();
};

const closeInsertStudentsFromCsv = () => {
    dialogStore.closeInsertStudentsFromCsv();
};

const openSnackbar = () => {
    snackbar.value.open = true;
};

const handleFileChange = (event) => {
    csvFile.value = event.target.files[0];
};

const addStudent = async () => {
    try {
        const response = await adminStore.addStudent({
            name: newStudentName.value,
            email: newStudentEmail.value,
            password: newStudentPassword.value,
        });
        if (response.data.success) {
            closeAddStudentDialog();
            newStudentName.value = '';
            newStudentEmail.value = '';
            newStudentPassword.value = '';
            snackbarText.value = 'Student added successfully';
            openSnackbar();
        }
    } catch (error) {
        console.error('Error adding student:', error);
        snackbarText.value = 'Error adding student';
        openSnackbar();
    }
};

const insertStudentsFromCsv = async () => {
    try {
        if (!csvFile.value) {
            console.error('No file selected');
            return;
        }
        const formData = new FormData();
        formData.append('file', csvFile.value);

        const response = await adminStore.insertStudentsFromCsv(formData);
        if (response.data.success) {
            closeInsertStudentsFromCsv();
            fileInput.value.value = "";
            csvFile.value = null;
            snackbarText.value = 'Students inserted successfully';
            openSnackbar();
        }
    } catch (error) {
        console.error('Error inserting students:', error);
    }
};
</script>
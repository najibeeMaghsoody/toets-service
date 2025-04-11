<template>
    <mdui-dialog class="add-teachers-dialog" headline="Add New Teacher" close-on-overlay-click
        :open="isAddTeacherdialogOpen">
        <form @submit.prevent="addTeacher">
            <div class="mdui-textfield">
                <mdui-text-field v-model="newTeacherName" label="Teacher Name" required />
            </div>
            <div class="mdui-textfield">
                <mdui-text-field label="Teacher mail" v-model="newTeacherEmail" required />
            </div>
            <div class="mdui-textfield">
                <mdui-text-field v-model="newTeacherPassword" type="password" label="Teacher password" required />
            </div>

            <mdui-button slot="action" @click="closeAddTeacherDialog" class="mt-5 mr-5">Close</mdui-button>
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
const { isAddTeacherdialogOpen } = storeToRefs(dialogStore);

const newTeacherName = ref('');
const newTeacherPassword = ref('');
const newTeacherEmail = ref('');

const closeAddTeacherDialog = () => {
    dialogStore.closeAddTeacherDialog();
};

const openSnackbar = () => {
    snackbar.value.open = true;
};

const addTeacher = async () => {
    try {
        const response = await adminStore.addTeacher({
            name: newTeacherName.value,
            email: newTeacherEmail.value,
            password: newTeacherPassword.value,
        });
        if (response.data.success) {
            closeAddTeacherDialog();
            newTeacherName.value = '';
            newTeacherEmail.value = '';
            newTeacherPassword.value = '';
            snackbarText.value = 'Teacher added successfully';
            openSnackbar();
        }
    } catch (error) {
        console.error('Error adding building:', error);
        snackbarText.value = 'Failed to add teacher';
        openSnackbar();
    }
};
</script>
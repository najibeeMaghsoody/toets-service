<template>
    <mdui-dialog class="add-teachers-dialog" headline="Add New Building" close-on-overlay-click
        :open="isAddTeacherdialogOpen">
        <form @submit.prevent="submitForm">
            <div class="mdui-textfield">
                <mdui-text-field v-model="newTeacherName" label="Building Name" required />
            </div>

            <mdui-button slot="action" @click="closeDialog" class="mt-5 mr-5">Close</mdui-button>
            <mdui-button slot="action" type="submit" class="mt-5 ml-10">Submit</mdui-button>
        </form>
    </mdui-dialog>

    <mdui-snackbar ref="snackbar" closeable>Teacher created successfully!</mdui-snackbar>
</template>

<script setup>
import { ref } from 'vue';
import { useAdminStore } from '@/stores/adminStore';
import { useDialogStore } from '@/stores/dialogStore';
import { storeToRefs } from 'pinia';

const adminStore = useAdminStore();
const dialogStore = useDialogStore();
const snackbar = ref(null);
const { isAddTeacherdialogOpen } = storeToRefs(dialogStore);

const newTeacherName = ref('');

const closeAddTeacherDialog = () => {
    dialogStore.closeAddTeacherDialog();
};

const openSnackbar = () => {
    snackbar.value.open = true;
};

const submitForm = async () => {
    try {
        const response = await adminStore.addBuilding(newBuildingName.value);
        if (response.data.success) {
            emit('building-added', response.data.building);
            closeDialog();
            newBuildingName.value = '';
            openSnackbar();
        }
    } catch (error) {
        console.error('Error adding building:', error);
    }
};
</script>
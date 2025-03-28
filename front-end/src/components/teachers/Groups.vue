<script setup>
import { ref, onMounted } from "vue";
import { storeToRefs } from "pinia";
import { groupStore } from "@/stores/groupStore";
import { useDialogStore } from "@/stores/dialogStore";

// Stores
const dialogStore = useDialogStore();
const groupStoreInstance = groupStore();

// Refs voor dialog states
const { isAddGroupDialogOpen, isEditGroupDialogOpen, isDeleteGroupDialogOpen } =
  storeToRefs(dialogStore);

// Refs voor inputs en selectie
const { groups } = storeToRefs(groupStoreInstance);
const newGroupName = ref("");
const editGroupName = ref("");
const groupIdToEdit = ref(null); // Naam veranderd van groupIdToDelete naar groupIdToEdit
const snackbarText = ref("");
const snackbar = ref(null);

// Functies om groepen te beheren via de store
const addGroup = async () => {
  await groupStoreInstance.addGroup({ name: newGroupName.value });
  await groupStoreInstance.fetchGroups();
  closeAddGroupDialog();
  newGroupName.value = "";
  snackbarText.value = "Group added successfully";
  openSnackbar();
};

const editGroup = async () => {
  await groupStoreInstance.editGroup(groupIdToEdit.value, {
    // Gebruik groupIdToEdit
    name: editGroupName.value,
  });
  closeEditGroupDialog();
  editGroupName.value = "";
  snackbarText.value = "Group updated successfully";
  openSnackbar();
};

const deleteGroup = async () => {
  await groupStoreInstance.deleteGroup(groupIdToEdit.value);
  // Verwijder de groep uit de lijst in de frontend zonder herladen
  groups.value = groups.value.filter(
    (group) => group.id !== groupIdToEdit.value
  );
  closeDeleteGroupDialog();
  snackbarText.value = "Group deleted successfully";
  openSnackbar();
};

// Snackbar functionaliteit
const openSnackbar = () => {
  snackbar.value.open();
};

// Dialog functionaliteit
const closeAddGroupDialog = () => dialogStore.closeAddGroupDialog();
const closeEditGroupDialog = () => dialogStore.closeEditGroupDialog();
const closeDeleteGroupDialog = () => dialogStore.closeDeleteGroupDialog();

const openAddGroupDialog = () => dialogStore.openAddGroupDialog();
const openEditGroupDialog = (group) => {
  groupIdToEdit.value = group.id; // Gebruik groupIdToEdit
  editGroupName.value = group.name;
  dialogStore.openEditGroupDialog();
};

const openDeleteGroupDialog = (group) => {
  groupIdToEdit.value = group.id; // Gebruik groupIdToEdit
  dialogStore.openDeleteGroupDialog();
};


onMounted(() => {
  groupStoreInstance.fetchGroups();
});
</script>

<template>
  <div>
    <h1>Groups</h1>
    <div class="mdui-grid gap-4 grid grid-cols-auto-fill">
      <mdui-card
        v-for="group in groups"
        :key="group.id"
        class="p-4 rounded-lg card-background flex flex-col"
      >
        <div class="flex justify-between items-center">
          <h3>{{ group.name }}</h3>
          <div>
            <mdui-button-icon icon="edit" @click="openEditGroupDialog(group)" />
            <mdui-button-icon
              icon="delete"
              @click="openDeleteGroupDialog(group)"
            />
          </div>
        </div>
      </mdui-card>

      <mdui-card
        clickable
        @click="openAddGroupDialog"
        class="p-4 rounded-lg bg-[#24242e] flex items-center justify-center device-card border-2 border-dashed border-[#4a4a5e]"
      >
        <i class="material-symbols-outlined text-2xl">add</i>
      </mdui-card>
    </div>

    <!-- Add Group Dialog -->
    <mdui-dialog
      headline="Add New Group"
      :open="isAddGroupDialogOpen"
      close-on-overlay-click
    >
      <form @submit.prevent="addGroup">
        <mdui-text-field v-model="newGroupName" label="Group Name" required />
        <mdui-button @click="closeAddGroupDialog">Close</mdui-button>
        <mdui-button type="submit">Submit</mdui-button>
      </form>
    </mdui-dialog>

    <!-- Edit Group Dialog -->
    <mdui-dialog
      headline="Edit Group"
      :open="isEditGroupDialogOpen"
      close-on-overlay-click
    >
      <form @submit.prevent="editGroup">
        <mdui-text-field v-model="editGroupName" label="Group Name" required />
        <mdui-button @click="closeEditGroupDialog">Close</mdui-button>
        <mdui-button type="submit">Submit</mdui-button>
      </form>
    </mdui-dialog>

    <!-- Delete Group Dialog -->
    <mdui-dialog
      headline="Are you sure you want to delete this Group?"
      :open="isDeleteGroupDialogOpen"
      close-on-overlay-click
    >
      <form @submit.prevent="deleteGroup">
        <mdui-button @click="closeDeleteGroupDialog">Close</mdui-button>
        <mdui-button type="submit">Submit</mdui-button>
      </form>
    </mdui-dialog>

    <!-- Snackbar -->
    <mdui-snackbar ref="snackbar" closeable>{{ snackbarText }}</mdui-snackbar>
  </div>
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
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}
</style>

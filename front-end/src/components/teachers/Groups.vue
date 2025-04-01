<script setup>
import { ref, onMounted, nextTick } from "vue";
import { storeToRefs } from "pinia";
import { groupStore } from "@/stores/groupStore";
import { useDialogStore } from "@/stores/dialogStore";

// Stores
const dialogStore = useDialogStore();
const groupStoreInstance = groupStore();

// Refs voor dialog-statussen
const {
  isAddGroupDialogOpen,
  isEditGroupDialogOpen,
  isDeleteGroupDialogOpen,
  isAddStudentToGroupDialogOpen,
  isEditStudentDialogOpen,
  isDeleteStudentDialogOpen,
} = storeToRefs(dialogStore);

// Refs voor data en UI
const { groups } = storeToRefs(groupStoreInstance);
const newGroupName = ref("");
const editGroupName = ref("");
const groupIdToEdit = ref(null);
const selectedGroup = ref(null);
const students = ref([]);
const selectedStudent = ref(null);
const studentName = ref("");
const studentEmail = ref("");
const snackbarText = ref("");

// Group Management Functions
const openAddGroupDialog = () => dialogStore.openAddGroupDialog();
const closeAddGroupDialog = () => dialogStore.closeAddGroupDialog();

const openEditGroupDialog = (group) => {
  console.log("Opening edit dialog for group:", group);
  groupIdToEdit.value = group.group_id; // Changed from group.id
  editGroupName.value = group.group_name; // Also changed from group.name
  dialogStore.openEditGroupDialog();
};
const closeEditGroupDialog = () => dialogStore.closeEditGroupDialog();

const openDeleteGroupDialog = (group) => {
  groupIdToEdit.value = group.group_id;
  dialogStore.openDeleteGroupDialog();
};
const closeDeleteGroupDialog = () => dialogStore.closeDeleteGroupDialog();

// Student Management Functions
const openAddStudentGroupDialog = (group) => {
  if (!group?.group_id) {
    console.error("Invalid group selected");
    return;
  }
  selectedGroup.value = group;
  studentName.value = "";
  studentEmail.value = "";
  dialogStore.openAddStudentToGroupDialog();
  loadStudents(group.group_id);
};
const closeAddStudentDialog = () => dialogStore.closeAddStudentDialog();

// API Operations
const addGroup = async () => {
  try {
    await groupStoreInstance.addGroup({ name: newGroupName.value });
    await groupStoreInstance.fetchGroups();
    closeAddGroupDialog();
    newGroupName.value = "";
    showSnackbar("Group added successfully");
  } catch (error) {
    showSnackbar(error.response?.data?.message || "Failed to add group");
  }
};

const editGroup = async () => {
  console.log("Updating group:", groupIdToEdit.value, editGroupName.value);

  try {
    const response = await groupStoreInstance.editGroup(groupIdToEdit.value, {
      name: editGroupName.value,
    });

    if (response.success) {
      showSnackbar("Group updated successfully");
      await groupStoreInstance.fetchGroups();
      closeEditGroupDialog();
    } else {
      showSnackbar(response.message || "Failed to update group");
    }
  } catch (error) {
    console.error("Error updating group:", error);
    showSnackbar(error.response?.data?.message || "Failed to update group");
  }
};

const deleteGroup = async () => {
  try {
    const response = await groupStoreInstance.deleteGroup(groupIdToEdit.value);

    if (response?.success) {
      showSnackbar("Group deleted successfully");
      await groupStoreInstance.fetchGroups(); // Refresh the list
      closeDeleteGroupDialog();
    } else {
      showSnackbar(response?.message || "Failed to delete group");
    }
  } catch (error) {
    console.error("Error deleting group:", error);
    showSnackbar(error.response?.data?.message || "Failed to delete group");
  }
};

const addStudentToGroup = async () => {
  // Controleer of er een groep is geselecteerd
  if (!selectedGroup.value?.group_id) {
    showSnackbar("No group selected");
    return;
  }

  // Valideer de invoervelden
  if (!studentName.value || !studentEmail.value) {
    showSnackbar("Please fill in all fields");
    return;
  }

  try {
    // Voer de API-aanroep uit om student toe te voegen
    const response = await groupStoreInstance.addStudentToGroup(
      selectedGroup.value.group_id,
      {
        name: studentName.value,
        email: studentEmail.value,
      }
    );

    // Verwerk het succesvolle antwoord
    if (response.success) {
      // Toon succesmelding
      showSnackbar(
        response.message || `Student added to ${selectedGroup.value.group_name}`
      );

      // Herlaad de studentenlijst
      await loadStudents(selectedGroup.value.group_id);

      // Sluit de dialoog
      dialogStore.closeAddStudentToGroupDialog();

      // Reset de formuliervelden
      studentName.value = "";
      studentEmail.value = "";
    } else {
      // Toon foutmelding als de request niet succesvol was
      showSnackbar(response.message || "Failed to add student");
    }
  } catch (error) {
    // Vang eventuele errors op
    console.error("Error adding student:", error);
    showSnackbar(
      error.response?.data?.message ||
      "Failed to add student. Please try again later."
    );
  }
};
const loadStudents = async (groupId) => {
  try {
    const response = await groupStoreInstance.fetchStudentsInGroup(groupId);

    const studentsData = response.students || response.users || [];

    const groupIndex = groupStoreInstance.groups.findIndex(
      (g) => g.group_id === groupId
    );
    if (groupIndex !== -1) {
      groupStoreInstance.groups[groupIndex].users = studentsData;
    }

    return studentsData;
  } catch (error) {
    console.error("Error loading students:", error);
    return [];
  }
};

const editStudent = (student) => {
  // Zorg dat we de student-ID van de juiste property halen (bijv. user_id)
  selectedStudent.value = { ...student };
  studentName.value = student.user_name;
  studentEmail.value = student.user_email;
  dialogStore.openEditStudentDialog();
};

const updateStudent = async () => {
  try {
    const response = await groupStoreInstance.updateStudent(
      selectedStudent.value.user_id, // Gebruik user_id hier indien van toepassing
      {
        name: studentName.value,
        email: studentEmail.value,
      }
    );

    if (response.success) {
      showSnackbar(response.message || "Student updated successfully");
      if (selectedGroup.value?.group_id) {
        await loadStudents(selectedGroup.value.group_id);
      }
      dialogStore.closeEditStudentDialog();
    } else {
      showSnackbar(response.message || "Failed to update student");
    }
  } catch (error) {
    showSnackbar(error.response?.data?.message || "Failed to update student");
  }
};

// Pas deleteStudent functie aan zodat zowel de groep als de student worden ingesteld
const deleteStudent = (group, student) => {
  selectedGroup.value = group;
  // Zorg ervoor dat de student-ID beschikbaar is als user_id
  selectedStudent.value = { ...student };
  dialogStore.openDeleteStudentDialog();
};

const confirmDeleteStudent = async () => {
  console.log("confirmDeleteStudent triggered");
  if (!selectedGroup.value?.group_id) {
    showSnackbar("No group selected");
    return;
  }

  console.log("Deleting student with ID:", selectedStudent.value.user_id);
  console.log("Current group ID:", selectedGroup.value.group_id);

  try {
    const response = await groupStoreInstance.deleteStudent(
      selectedGroup.value.group_id,
      selectedStudent.value.user_id
    );

    if (response.success) {
      showSnackbar(response.message || "Student deleted successfully");
      try {
        // Try to reload students
        await loadStudents(selectedGroup.value.group_id);
      } catch (loadError) {
        console.error("Error reloading students:", loadError);
        // Fallback: manually remove the student from the local list
        students.value = students.value.filter(
          (s) => s.user_id !== selectedStudent.value.user_id
        );
      }
      dialogStore.closeDeleteStudentDialog();
    } else {
      showSnackbar(response.message || "Failed to delete student");
    }
  } catch (error) {
    showSnackbar(error.response?.data?.message || "Failed to delete student");
  }
};

// Helper function
const showSnackbar = (message) => {
  snackbarText.value = message;
  nextTick(() => {
    const snackbarEl = document.getElementById("main-snackbar");
    if (snackbarEl && snackbarEl.open) {
      snackbarEl.open();
    }
  });
};

onMounted(async () => {
  try {
    await groupStoreInstance.fetchGroups();
  } catch (error) {
    showSnackbar(error.response?.data?.message || "Failed to load groups");
  }
});
</script>

<template>
  <div>
    <h1>Groups</h1>
    <div class="mdui-grid gap-4 grid grid-cols-auto-fill">
      <mdui-card
        v-for="group in groups"
        :key="group.group_id"
        class="p-4 rounded-lg flex flex-col"
      >
        <div class="flex justify-between items-center">
          <h3>{{ group.group_name }}</h3>
          <div>
            <mdui-button-icon icon="edit" @click="openEditGroupDialog(group)" />
            <mdui-button-icon
              icon="delete"
              @click="openDeleteGroupDialog(group)"
            />
            <mdui-button-icon
              icon="person_add"
              @click="openAddStudentGroupDialog(group)"
            />
          </div>
        </div>
      </mdui-card>

      <mdui-card
        clickable
        @click="openAddGroupDialog"
        class="p-4 flex items-center justify-center border-2 border-dashed"
      >
        <i class="material-symbols-outlined text-2xl">add</i>
      </mdui-card>
    </div>

    <!-- Group Management Dialogs -->
    <mdui-dialog
      headline="Add New Group"
      :open="isAddGroupDialogOpen"
      close-on-overlay-click
    >
      <form @submit.prevent="addGroup">
        <mdui-text-field v-model="newGroupName" label="Group Name" required />
        <div class="flex justify-end gap-2 mt-4">
          <mdui-button @click="closeAddGroupDialog">Cancel</mdui-button>
          <mdui-button type="submit" variant="outlined">Add Group</mdui-button>
        </div>
      </form>
    </mdui-dialog>

    <mdui-dialog
      headline="Edit Group"
      :open="isEditGroupDialogOpen"
      close-on-overlay-click
    >
      <form @submit.prevent="editGroup">
        <mdui-text-field v-model="editGroupName" label="Group Name" required />
        <div class="flex justify-end gap-2 mt-4">
          <mdui-button @click="closeEditGroupDialog">Cancel</mdui-button>
          <mdui-button type="submit" variant="outlined">Update</mdui-button>
        </div>
      </form>
    </mdui-dialog>

    <mdui-dialog
      headline="Delete Group"
      :open="isDeleteGroupDialogOpen"
      close-on-overlay-click
    >
      <p>Are you sure you want to delete this group?</p>
      <div class="flex justify-end gap-2 mt-4">
        <mdui-button @click="closeDeleteGroupDialog">Cancel</mdui-button>
        <mdui-button @click="deleteGroup" variant="outlined" color="error">
          Delete
        </mdui-button>
      </div>
    </mdui-dialog>

    <!-- Student Management Dialogs -->
    <mdui-dialog
      headline="Add Student"
      :open="isAddStudentToGroupDialogOpen"
      close-on-overlay-click
    >
      <form @submit.prevent="addStudentToGroup">
        <mdui-text-field v-model="studentName" label="Student Name" required />
        <mdui-text-field
          v-model="studentEmail"
          label="Student Email"
          required
        />
        <div class="flex justify-end gap-2 mt-4">
          <mdui-button @click="closeAddStudentDialog">Cancel</mdui-button>
          <mdui-button type="submit" variant="outlined"
            >Add Student</mdui-button
          >
        </div>
      </form>
    </mdui-dialog>

    <mdui-dialog
      headline="Edit Student"
      :open="isEditStudentDialogOpen"
      close-on-overlay-click
    >
      <form @submit.prevent="updateStudent">
        <mdui-text-field v-model="studentName" label="Student Name" required />
        <mdui-text-field
          v-model="studentEmail"
          label="Student Email"
          required
        />
        <div class="flex justify-end gap-2 mt-4">
          <mdui-button @click="dialogStore.closeEditStudentDialog">
            Cancel
          </mdui-button>
          <mdui-button type="submit" variant="outlined">Update</mdui-button>
        </div>
      </form>
    </mdui-dialog>

    <mdui-dialog
      headline="Delete Student"
      :open="isDeleteStudentDialogOpen"
      close-on-overlay-click
    >
      <p>Are you sure you want to delete this student?</p>
      <div class="flex justify-end gap-2 mt-4">
        <mdui-button @click="dialogStore.closeDeleteStudentDialog">
          Cancel
        </mdui-button>
        <mdui-button
          @click="confirmDeleteStudent"
          variant="outlined"
          color="error"
        >
          Delete
        </mdui-button>
      </div>
    </mdui-dialog>

    <!-- Student List Section -->
    <div class="mt-8">
      <h1>All Groups</h1>
      <div class="mdui-grid gap-4 grid grid-cols-auto-fill">
        <mdui-card
          v-for="group in groups"
          :key="group.group_id"
          class="p-6 rounded-lg flex flex-col"
        >
          <div v-if="group.users?.length > 0">
            <h4 class="text-lg font-semibold text-gray-800">
              Students: {{ group.group_name }}
            </h4>
            <ul class="list-disc pl-6 space-y-4">
              <li
                v-for="student in group.users"
                :key="student.user_id"
                class="flex justify-between items-center p-2 border-b border-gray-200"
              >
                <span class="text-gray-700">
                  Name: {{ student.user_name }} Email: {{ student.user_email }}
                </span>
                <div>
                  <mdui-button-icon
                    icon="edit"
                    @click="editStudent(student)"
                    class="text-gray-600 hover:text-gray-900 transition-all"
                  />
                  <!-- Geef zowel de groep als de student mee -->
                  <mdui-button-icon
                    icon="delete"
                    @click="deleteStudent(group, student)"
                    class="text-red-600 hover:text-red-800 transition-all"
                  />
                </div>
              </li>
            </ul>
          </div>
          <div v-else class="text-center text-gray-400 py-4">
            <h4 class="text-lg font-semibold text-gray-800">
              Students: {{ group.group_name }}
            </h4>
            No students in this group.
          </div>
        </mdui-card>
      </div>
    </div>

    <!-- Snackbar -->
    <mdui-snackbar id="main-snackbar" closeable @closed="snackbarText = ''">
      {{ snackbarText }}
    </mdui-snackbar>
  </div>
</template>

<style scoped>
.mdui-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  gap: 20px;
  padding: 20px;
}

.mdui-card {
  background-color: #fff;
  transition: transform 0.2s, box-shadow 0.2s;
  border-radius: 10px;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
  padding: 16px;
}

.mdui-card:hover {
  transform: scale(1.05);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
}

.group-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
}

.student-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  border-bottom: 1px solid #f1f1f1;
}

.student-item:last-child {
  border-bottom: none;
}

.flex {
  display: flex;
}

.justify-end {
  justify-content: flex-end;
}

.gap-2 {
  gap: 0.5rem;
}

.mt-4 {
  margin-top: 1rem;
}
</style>

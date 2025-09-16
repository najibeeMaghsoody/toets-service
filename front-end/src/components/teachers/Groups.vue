<script setup>
import { ref, onMounted, nextTick, computed } from "vue";
import { storeToRefs } from "pinia";
import { groupStore } from "@/stores/groupStore";
import { useDialogStore } from "@/stores/dialogStore";

// Stores
const dialogStore = useDialogStore();
const groupStoreInstance = groupStore();
const selectedStudentId = ref(2);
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
const allStudents = ref([]); // Definieer allStudents hier
const selectedStudent = ref(null);
const studentName = ref("");
const studentEmail = ref("");
const snackbarText = ref("");
const isAssignExamDialogOpen = ref(false);
const selectedGroupForExam = ref(null);
const examStartTime = ref("");
const examEndTime = ref("");
const examMaxMistakes = ref(0);
const selectedExamId = ref(null);
const exams = ref([]);

// Group Management Functions
const openAddGroupDialog = () => dialogStore.openAddGroupDialog();
const closeAddGroupDialog = () => dialogStore.closeAddGroupDialog();
const formatDateTime = (dateTime) => {
  if (!dateTime) return "";
  const date = new Date(dateTime);
  return `${date.toLocaleDateString()} ${date.toLocaleTimeString()}`;
};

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
const openAddStudentGroupDialog = async (group) => {
  if (!group?.group_id) {
    console.error("Invalid group selected");
    return;
  }
  selectedGroup.value = group;
  studentName.value = "";
  studentEmail.value = "";
  selectedStudentId.value = null; // Reset selected student

  try {
    await Promise.all([loadStudents(group.group_id), loadAllStudents()]);

    dialogStore.openAddStudentToGroupDialog();
  } catch (error) {
    console.error("Error loading student data:", error);
    showSnackbar("Failed to load student data");
  }
};
const closeAddStudentDialog = () => dialogStore.closeAddStudentDialog();

// API Operations
const addGroup = async () => {
  const groupExists = groups.value.some(
    (group) => group.group_name === newGroupName.value
  );
  if (groupExists) {
    showSnackbar("A group with this name already exists");
    return;
  }
  try {
    await groupStoreInstance.addGroup({ name: newGroupName.value });
    await groupStoreInstance.fetchGroups();
    closeAddGroupDialog();
    newGroupName.value = "";
    showSnackbar("Group added successfully");
  } catch (error) {
    console.error("Error adding group:", error);
    showSnackbar(error.response?.data?.message || "Failed to add group");
  }
};

const editGroup = async () => {
  console.log("Updating group:", groupIdToEdit.value, editGroupName.value);

  try {
    await groupStoreInstance.editGroup(groupIdToEdit.value, {
      name: editGroupName.value,
    });

    showSnackbar("Group updated successfully");
    await groupStoreInstance.fetchGroups();
    closeEditGroupDialog();
  } catch (error) {
    console.error("Update failed:", error);
    showSnackbar(error.response?.data?.message || "Failed to update group");
  }
};

const deleteGroup = async () => {
  try {
    console.log("Deleting group ID:", groupIdToEdit.value); // Debug log

    const response = await groupStoreInstance.deleteGroup(groupIdToEdit.value);

    if (response?.success) {
      showSnackbar("Group deleted successfully");
      await groupStoreInstance.fetchGroups(); // Refresh the list
      closeDeleteGroupDialog();
    } else {
      showSnackbar(response?.message || "Failed to delete group");
    }
  } catch (error) {
    console.error("Delete error details:", {
      message: error.message,
      response: error.response?.data,
      status: error.response?.status,
    });
    showSnackbar(error.response?.data?.message || "Failed to delete group");
  }
};
// const addStudentToGroup = async () => {
//   if (!selectedStudentId.value) {
//     showSnackbar("Please select a student");
//     return;
//   }

//   const student = allStudents.value.find(
//     (s) => s.user_id === selectedStudentId.value
//   );

//   if (!student) {
//     showSnackbar("Selected student not found");
//     return;
//   }

//   const studentExists = selectedGroup.value.users.some(
//     (s) => s.user_id === student.user_id
//   );

//   if (studentExists) {
//     showSnackbar("Student already exists in the group");
//     alert(`Student ${student.user_name} is already in the group!`); // Voeg deze regel toe
//     return;
//   }

//   console.log("Adding student:", {
//     group_id: selectedGroup.value.group_id,
//     student: {
//       name: student.user_name,
//       email: student.user_email,
//     },
//   });

//   try {
//     const response = await groupStoreInstance.addStudentToGroup(
//       selectedGroup.value.group_id,
//       {
//         name: student.user_name,
//         email: student.user_email,
//       }
//     );

//     console.log("Student add response:", response);
//     if (response.success) {
//       showSnackbar(`Student added to ${selectedGroup.value.group_name}`);
//       await loadStudents(selectedGroup.value.group_id);
//       closeAddStudentDialog();
//     } else {
//       showSnackbar(response.message || "Failed to add student");
//     }
//   } catch (error) {
//     console.error("Error adding student:", error);
//     showSnackbar(error.response?.data?.message || "Failed to add student");
//   }
// };
const addStudentToGroup = async () => {
  if (!selectedStudentId.value) {
    showSnackbar("Please select a student");
    return;
  }

  const student = allStudents.value.find(
    (s) => s.user_id === selectedStudentId.value
  );

  if (!student) {
    showSnackbar("Selected student not found");
    return;
  }

  const studentExists = selectedGroup.value.users.some(
    (s) => s.user_id === student.user_id
  );

  if (studentExists) {
    showSnackbar("Student already exists in the group");
    alert(`Student ${student.user_name} is already in the group!`);
    return;
  }

  console.log("Adding student:", {
    group_id: selectedGroup.value.group_id,
    student: {
      name: student.user_name,
      email: student.user_email,
    },
  });

  try {
    const response = await groupStoreInstance.addStudentToGroup(
      selectedGroup.value.group_id,
      {
        name: student.user_name,
        email: student.user_email,
      }
    );

    console.log("Student add response:", response);
    if (response.success) {
      showSnackbar(`Student added to ${selectedGroup.value.group_name}`);

      // Update the local state to reflect the new student in the group
      const groupIndex = groups.value.findIndex(
        (g) => g.group_id === selectedGroup.value.group_id
      );
      if (groupIndex !== -1) {
        groups.value[groupIndex].users.push({
          user_id: student.user_id,
          user_name: student.user_name,
          user_email: student.user_email,
        });
      }

      closeAddStudentDialog();
    } else {
      showSnackbar(response.message || "Failed to add student");
    }
  } catch (error) {
    console.error("Error adding student:", error);
    showSnackbar(error.response?.data?.message || "Failed to add student");
  }
};

const loadStudents = async (groupId) => {
  try {
    const response = await groupStoreInstance.fetchStudentsInGroup(groupId);
    const studentsData = response.students || [];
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
// const addStudentToGroup = async () => {
//   console.log("1", selectedStudentId.value);
//   if (!selectedStudentId.value) {
//     showSnackbar("Please select a student");
//     return;
//   }

//   console.log("2");
//   const student = allStudents.value.find(
//     (s) => s.user_id === selectedStudentId.value
//   );

//   if (!student) {
//     showSnackbar("Selected student not found");
//     return;
//   }

//   console.log("3");
//   const studentExists = selectedGroup.value.users.some(
//     (s) => s.user_id === student.user_id
//   );

//   if (studentExists) {
//     showSnackbar("Student already exists in the group");
//     return;
//   }

//   console.log("4");
//   console.log("Adding student:", {
//     group_id: selectedGroup.value.group_id,
//     student: {
//       name: student.user_name,
//       email: student.user_email,
//     },
//   });

//   try {
//     const response = await groupStoreInstance.addStudentToGroup(
//       selectedGroup.value.group_id,
//       {
//         name: student.user_name,
//         email: student.user_email,
//       }
//     );

//     console.log("Student add response:", response); // Check the response here
//     if (response.success) {
//       showSnackbar(`Student added to ${selectedGroup.value.group_name}`);
//       // Add the alert here
//       alert(`Student ${student.user_name} was successfully added to the group!`);
//       await loadStudents(selectedGroup.value.group_id);
//       closeAddStudentDialog();
//     } else {
//       showSnackbar(response.message || "Failed to add student");
//     }
//   } catch (error) {
//     console.error("Error adding student:", error);
//     showSnackbar(error.response?.data?.message || "Failed to add student");
//   }
// };

const loadAllStudents = async () => {
  try {
    const response = await groupStoreInstance.fetchAllStudents();
    allStudents.value = (response.students || []).map((student) => ({
      user_id: student.id,
      user_name: student.name,
      user_email: student.email,
    }));
    console.log("Loaded all students:", allStudents.value); // Debug log
  } catch (error) {
    console.error("Error loading all students:", error);
  }
};

onMounted(async () => {
  try {
    await groupStoreInstance.fetchGroups();
    console.log("Groups loaded:", groups.value); // Debug log

    await loadAllStudents();
    console.log("Students loaded:", allStudents.value); // Debug log

    await Promise.all(
      groups.value.map((group) => loadGroupData(group.group_id))
    );
  } catch (error) {
    console.error("Initialization error:", error);
    showSnackbar("Failed to load initial data");
  }
});

const showSnackbar = (message) => {
  snackbarText.value = message;
  nextTick(() => {
    const snackbarEl = document.getElementById("main-snackbar");
    if (snackbarEl && snackbarEl.open) {
      snackbarEl.open();
    }
  });
};

const loadGroupData = async (groupId) => {
  try {
    const assignments = await groupStoreInstance.getAssignmentsByGroup(groupId);

    // Remove duplicates from assignments
    const uniqueAssignments = assignments.filter(
      (exam, index, self) => index === self.findIndex((e) => e.id === exam.id)
    );

    const updatedGroups = groups.value.map((group) =>
      group.group_id === groupId
        ? {
            ...group,
            examAssignments: uniqueAssignments || [],
          }
        : group
    );

    groups.value = updatedGroups;
  } catch (error) {
    console.error(`Error loading assignments for group ${groupId}:`, error);
  }
};
// const groupIndex = groups.value.findIndex(
//   (g) => g.group_id === selectedGroup.value.group_id
// );
// if (groupIndex !== -1) {
//   groups.value[groupIndex].users.push({
//     user_id: student.user_id,
//     user_name: student.user_name,
//     user_email: student.user_email,
//   });
// }
</script>

<template>
  <div>
    <h1>Groups</h1>
    <m-snackbar
      v-model="snackbarVisible"
      :message="snackbarMessage"
      :color="snackbarColor"
      timeout="3000"
    ></m-snackbar>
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
        <mdui-snackbar
          id="main-snackbar"
          :message="snackbarText"
          close-button
        />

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
        <div class="mb-4">
          <strong>Selected Group:</strong>
          {{ selectedGroup ? selectedGroup.group_name : "None" }}
        </div>

        <label for="student-select" class="block mb-2">Select a student</label>
        <select
          id="student-select"
          v-model="selectedStudentId"
          class="mdui-select"
        >
          <option disabled value="">Select a student</option>
          <option
            v-for="student in allStudents"
            :key="student.user_id"
            :value="student.user_id"
          >
            {{ student.user_name }} ({{ student.user_email }})
          </option>
        </select>

        <div class="flex justify-end gap-2 mt-4">
          <mdui-button @click="closeAddStudentDialog">Cancel</mdui-button>
          <mdui-button type="submit" variant="outlined"
            >Add Student</mdui-button
          >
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
    <hr class="m-5 text-gray-800" />
    <!-- Student List Section -->
    <div class="mt-8">
      <h1>All Groups</h1>
      <div class="mdui-grid gap-4 grid grid-cols-auto-fill">
        <mdui-card
          v-for="group in groups"
          :key="group.group_id"
          class="p-6 rounded-lg flex flex-col"
        >
          <div>
            <h4 class="text-lg font-semibold text-gray-800">
              {{ group.group_name }}
            </h4>

            <!-- Display exam assignments for this group -->
            <div
              v-if="group.examAssignments?.length > 0"
              class="examAssignments mt-4 p-4 rounded-lg"
            >
              <ul class="space-y-2">
                <li
                  v-for="exam in group.examAssignments"
                  :key="exam.id"
                  class="text-sm"
                >
                  <h5 class="font-medium mb-2">
                    Exam Schedule:{{ exam.exam_name }}
                  </h5>

                  <div>Start: {{ formatDateTime(exam.start_time) }}</div>
                  <div>End: {{ formatDateTime(exam.end_time) }}</div>
                </li>
              </ul>
            </div>
            <div v-else class="text-gray-500 text-sm mt-2">
              No exams scheduled for this group
            </div>

            <!-- Students list -->
            <div v-if="group.users?.length > 0" class="mt-4">
              <h5 class="font-medium mb-2">Students:</h5>
              <ul class="list-disc pl-6 space-y-4">
                <li
                  v-for="student in group.users"
                  :key="student.user_id"
                  class="flex justify-between items-center p-2 border-b border-gray-200"
                >
                  <div class="col">
                    <div>
                      <label for="" class="text-gray-700 font-bold">
                        Name:</label
                      >
                      <span class="text-gray-700">
                        {{ student.user_name }}
                      </span>
                    </div>
                    <div>
                      <span class="text-gray-700">
                        <label for="" class="text-gray-700 font-bold">
                          Email:</label
                        >
                        {{ student.user_email }}
                      </span>
                    </div>
                  </div>
                  <div>
                    <mdui-button-icon
                      icon="delete"
                      @click="deleteStudent(group, student)"
                      class="transition-all"
                    />
                  </div>
                </li>
              </ul>
            </div>
            <div v-else class="text-center text-gray-400 py-4">
              No students in this group.
            </div>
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
.examAssignments {
  background-color: rgb(var(--mdui-color-primary));
  color: aliceblue;
}
.loading-message {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 200px;
  gap: 1rem;
}
</style>

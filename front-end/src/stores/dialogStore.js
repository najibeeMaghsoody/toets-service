// useDialogStore.js (unchanged)
import { defineStore } from "pinia";

export const useDialogStore = defineStore("dialogStore", {
  id: "dialog",
  state: () => ({
    isAddTeacherdialogOpen: false,
    isAddStudentdialogOpen: false,
    isInsertStudentsFromCsvOpen: false,
    isAddGroupDialogOpen: false,
    isEditGroupDialogOpen: false,
    isDeleteGroupDialogOpen: false,
    isAddStudentToGroupDialogOpen: false,
    isEditStudentDialogOpen: false,
    isDeleteStudentDialogOpen: false,
    isDownloadResultsdialogOpen: false,
  }),
  actions: {
    openAddTeacherDialog() {
      this.isAddTeacherdialogOpen = true;
    },
    closeAddTeacherDialog() {
      this.isAddTeacherdialogOpen = false;
    },
    closeAddStudentDialog() {
      this.isAddStudentdialogOpen = false;
    },
    openAddStudentDialog() {
      this.isAddStudentdialogOpen = true;
    },
    openInsertStudentsFromCsv() {
      this.isInsertStudentsFromCsvOpen = true;
    },
    closeInsertStudentsFromCsv() {
      this.isInsertStudentsFromCsvOpen = false;
    },
    openAddGroupDialog() {
      this.isAddGroupDialogOpen = true;
    },
    closeAddGroupDialog() {
      this.isAddGroupDialogOpen = false;
    },
    openEditGroupDialog() {
      this.isEditGroupDialogOpen = true;
    },
    closeEditGroupDialog() {
      this.isEditGroupDialogOpen = false;
    },
    openDeleteGroupDialog() {
      this.isDeleteGroupDialogOpen = true;
    },
    closeDeleteGroupDialog() {
      this.isDeleteGroupDialogOpen = false;
    },
    openAddStudentToGroupDialog() {
      this.isAddStudentToGroupDialogOpen = true;
    },
    closeAddStudentToGroupDialog() {
      this.isAddStudentToGroupDialogOpen = false;
    },
    openEditStudentDialog() {
      this.isEditStudentDialogOpen = true;
    },
    closeEditStudentDialog() {
      this.isEditStudentDialogOpen = false;
    },
    openDeleteStudentDialog() {
      this.isDeleteStudentDialogOpen = true;
    },
    closeDeleteStudentDialog() {
      this.isDeleteStudentDialogOpen = false;
    },
    openDownloadResultsDialog() {
      this.isDownloadResultsdialogOpen = true;
    },
    closeDownloadResultsDialog() {
      this.isDownloadResultsdialogOpen = false;
    },
  },
});

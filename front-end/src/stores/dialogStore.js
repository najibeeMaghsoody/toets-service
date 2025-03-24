import { defineStore } from "pinia";

export const useDialogStore = defineStore("dialogStore", {
    id: "dialog",
    state: () => ({
        isAddTeacherdialogOpen: false,
        isEditTeacherdialogOpen: false,
    }),
    actions: {
        openAddTeacherDialog() {
            this.isAddTeacherdialogOpen = true;
        },
        closeAddTeacherDialog() {
            this.isAddTeacherdialogOpen = false;
        },
    },
});

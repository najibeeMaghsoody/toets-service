import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";

export const useTeacherStore = defineStore("teacherStore", {
    state: () => ({
        exams: [],
        permissionDenied: false,
    }),
    getters: {
        token: () => Cookies.get("token") || null,
    },
    actions: {
        async fetchExams() {
            try {
                const response = await axios.get(
                    import.meta.env.VITE_API_URL + "/api/exams",
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.exams = response.data.rows;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error fetching exams:", error);
            }
        }
    }
});
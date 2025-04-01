import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";

export const useStudentStore = defineStore("studentStore", {
    state: () => ({
        exams: [],
    }),
    getters: {
        token: () => Cookies.get("token") || null,
        userId: () => {
            const user = Cookies.get("user");
            return user ? JSON.parse(user).id : null;
        },
    },
    actions: {
        async fetchExams() {
            try {
                const response = await axios.get(
                    import.meta.env.VITE_API_URL +
                        `/api/student/${this.userId}/exams`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.exams = response.data;
            } catch (error) {
                console.error("Error fetching exams:", error);
            }
        },
        async fetchExamQuestions(examId) {
            try {
                const response = await axios.get(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/exam/${examId}/questions`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error fetching exam questions:", error);
                throw error;
            }
        },
    },
});
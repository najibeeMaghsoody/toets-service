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
        async fetchExamQuestions(examAttemptId) {
            try {
                const response = await axios.get(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/exam-attempt/${examAttemptId}/questions`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return {
                    questions: response.data.questions,
                    end_time: response.data.end_time,
                    progress: response.data.progress,
                    answeredQuestions: response.data.answered_questions,
                };
            } catch (error) {
                console.error("Error fetching exam attempt questions:", error);
                throw error;
            }
        },
        async startExam(examId) {
            try {
                const response = await axios.post(
                    import.meta.env.VITE_API_URL + "/api/exam/start",
                    { exam_id: examId },
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data.exam_attempt_id;
            } catch (error) {
                console.error("Error starting exam:", error);
                throw error;
            }
        },
        async submitExamResults(examAttemptId, answers) {
            try {
                const response = await axios.post(
                    import.meta.env.VITE_API_URL + "/api/exam/results",
                    {
                        exam_attempt_id: examAttemptId,
                        answers: answers,
                    },
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error submitting exam results:", error);
                throw error;
            }
        },
        async fetchExamProgress(examAttemptId) {
            try {
                const response = await axios.get(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/examattempt/${examAttemptId}`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error fetching exam progress:", error);
                throw error;
            }
        },
        async saveAnswer(examAttemptId, questionId, answerOptionId) {
            try {
                await axios.post(
                    `${import.meta.env.VITE_API_URL}/api/exam/save-answer`,
                    {
                        exam_attempt_id: examAttemptId,
                        question_id: questionId,
                        answer_option_id: answerOptionId,
                    },
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
            } catch (error) {
                console.error("Error saving answer:", error);
                throw error;
            }
        },
        async updateProgress(examAttemptId, progress) {
            try {
                await axios.post(
                    `${import.meta.env.VITE_API_URL}/api/exam/update-progress`,
                    {
                        exam_attempt_id: examAttemptId,
                        progress: progress,
                    },
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
            } catch (error) {
                console.error("Error updating progress:", error);
                throw error;
            }
        },
    },
});

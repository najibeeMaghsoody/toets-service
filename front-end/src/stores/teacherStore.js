import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";

export const useTeacherStore = defineStore("teacherStore", {
    state: () => ({
        exams: [],
        groups: [],
        students: [],
        permissionDenied: false,
    }),
    getters: {
        token: () => Cookies.get("token") || null,
    },
    actions: {
        async fetchExams() {
            try {
                const response = await axios.get(
                    import.meta.env.VITE_API_URL + "/api/exam",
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
        async fetchQuestionAnswers(questionId) {
            try {
                const response = await axios.get(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/questions/${questionId}/answeroption`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error fetching question answers:", error);
                throw error;
            }
        },
        async updateExam(examId, examData) {
            try {
                await axios.put(
                    `${import.meta.env.VITE_API_URL}/api/exam/${examId}`,
                    examData,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
            } catch (error) {
                console.error("Error updating exam:", error);
                throw error;
            }
        },
        async updateQuestion(questionId, questionData) {
            try {
                await axios.put(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/questions/${questionId}`,
                    questionData,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
            } catch (error) {
                console.error("Error updating question:", error);
                throw error;
            }
        },
        async updateAnswer(answerId, answerData) {
            try {
                await axios.put(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/answeroption/${answerId}`,
                    answerData,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
            } catch (error) {
                console.error("Error updating answer:", error);
                throw error;
            }
        },
        async createQuestion(questionData) {
            try {
                const response = await axios.post(
                    `${import.meta.env.VITE_API_URL}/api/question`,
                    questionData,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error creating question:", error);
                throw error;
            }
        },
        async createAnswer(answerData) {
            try {
                const response = await axios.post(
                    `${import.meta.env.VITE_API_URL}/api/answeroption`,
                    answerData,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error creating answer:", error);
                throw error;
            }
        },
        async deleteExam(examId) {
            try {
                await axios.delete(
                    `${import.meta.env.VITE_API_URL}/api/exam/${examId}`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.exams = this.exams.filter((exam) => exam.id !== examId);
            } catch (error) {
                console.error("Error deleting exam:", error);
                throw error;
            }
        },
        async createExam(examData) {
            try {
                const response = await axios.post(
                    `${import.meta.env.VITE_API_URL}/api/exam`,
                    examData,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error creating exam:", error);
                throw error;
            }
        },
        async fetchGroups() {
            try {
                const response = await axios.get(
                    `${import.meta.env.VITE_API_URL}/api/user_group`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.groups = response.data.rows;
            } catch (error) {
                console.error("Error fetching groups:", error);
                throw error;
            }
        },
        async fetchStudents() {
            try {
                const response = await axios.get(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/users?filter[permissions]=student`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.students = response.data.rows;
            } catch (error) {
                console.error("Error fetching students:", error);
                throw error;
            }
        },
        async fetchExamResults(examId) {
            try {
                const response = await axios.get(
                    `/api/exam/${examId}/results`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error fetching exam results:", error);
                throw error;
            }
        },
        async fetchQuestionsWithAnswers(examId) {
            try {
                const response = await axios.get(
                    `${
                        import.meta.env.VITE_API_URL
                    }/api/exam/${examId}/questions-with-answers`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                return response.data;
            } catch (error) {
                console.error("Error fetching questions with answers:", error);
                throw error;
            }
        },
    },
    async fetchQuestionAnswers(questionId) {
      try {
        const response = await axios.get(
          `${
            import.meta.env.VITE_API_URL
          }/api/questions/${questionId}/answeroption`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error fetching question answers:", error);
        throw error;
      }
    },
    async updateExam(examId, examData) {
      try {
        await axios.put(
          `${import.meta.env.VITE_API_URL}/api/exam/${examId}`,
          examData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
      } catch (error) {
        console.error("Error updating exam:", error);
        throw error;
      }
    },
    async updateQuestion(questionId, questionData) {
      try {
        await axios.put(
          `${import.meta.env.VITE_API_URL}/api/questions/${questionId}`,
          questionData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
      } catch (error) {
        console.error("Error updating question:", error);
        throw error;
      }
    },
    async updateAnswer(answerId, answerData) {
      try {
        await axios.put(
          `${import.meta.env.VITE_API_URL}/api/answeroption/${answerId}`,
          answerData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
      } catch (error) {
        console.error("Error updating answer:", error);
        throw error;
      }
    },
    async createQuestion(questionData) {
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/question`,
          questionData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error creating question:", error);
        throw error;
      }
    },
    async createAnswer(answerData) {
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/answeroption`,
          answerData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error creating answer:", error);
        throw error;
      }
    },
    async deleteExam(examId) {
      try {
        await axios.delete(
          `${import.meta.env.VITE_API_URL}/api/exam/${examId}`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        this.exams = this.exams.filter((exam) => exam.id !== examId);
      } catch (error) {
        console.error("Error deleting exam:", error);
        throw error;
      }
    },
    async createExam(examData) {
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/exam`,
          examData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error creating exam:", error);
        throw error;
      }
    },
    async fetchGroups() {
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/user_group`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        this.groups = response.data.rows;
      } catch (error) {
        console.error("Error fetching groups:", error);
        throw error;
      }
    },
    async fetchStudents() {
      try {
        const response = await axios.get(
          `${
            import.meta.env.VITE_API_URL
          }/api/users?filter[permissions]=student`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        this.students = response.data.rows;
      } catch (error) {
        console.error("Error fetching students:", error);
        throw error;
      }
    },
    async fetchExamResults(examId) {
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/exam/${examId}/results`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error fetching exam results:", error);
        throw error;
      }
    },
  },
});

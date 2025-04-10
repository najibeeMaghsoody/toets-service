import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";

export const useAdminStore = defineStore("apiStore", {
    state: () => ({
        teachers: [],
        students: [],
        statistics: [],	
        exams: [],
        permissionDenied: false,
    }),
    getters: {
        token: () => Cookies.get("token") || null,
    },
    actions: {
        // Buildings
        async fetchTeachers() {
            try {
                const response = await axios.get(
                    import.meta.env.VITE_API_URL + "/api/users?filter[permissions]=teacher",
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.teachers = response.data.rows;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error fetching buildings:", error);
            }
        },
        async addTeacher(data) {
            try {
                data['permissions'] = 'teacher';
                const response = await axios.post(import.meta.env.VITE_API_URL + "/api/users", data, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                    },
                });
                this.fetchTeachers();
                return response;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error adding teacher:", error);
            }
        },
        async deleteTeacherApi(id) {
            try {
                const response = await axios.delete(import.meta.env.VITE_API_URL + `/api/users/${id}`, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                    },
                });
                this.fetchTeachers();
                return response;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error deleting teacher:", error);
            }
        },
        async editTeacherApi(id, data) {
            try {
                const response = await axios.put(import.meta.env.VITE_API_URL + `/api/users/${id}`, data, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                    },
                });
                this.fetchTeachers();
                return response;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error editing teacher:", error);
            }
        },
        async addStudent(data) {
            try {
                data['permissions'] = 'student';
                const response = await axios.post(import.meta.env.VITE_API_URL + "/api/users", data, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                    },
                });
                this.fetchStudents();
                return response;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error adding student:", error);
            }
        },
        async fetchStudents() {
            try {
                const response = await axios.get(
                    import.meta.env.VITE_API_URL + "/api/users?filter[permissions]=student",
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.students = response.data.rows;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error fetching students:", error);
            }
        },
        async editStudentApi(id, data) {
            try {
                const response = await axios.put(import.meta.env.VITE_API_URL + `/api/users/${id}`, data, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                    },
                });
                this.fetchStudents();
                return response;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error editing students:", error);
            }
        },
        async deleteStudentApi(id) {
            try {
                const response = await axios.delete(import.meta.env.VITE_API_URL + `/api/users/${id}`, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                    },
                });
                this.fetchStudents();
                return response;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error deleting teacher:", error);
            }
        },
        async insertStudentsFromCsv(formData) {
            try {
                const response = await axios.post(import.meta.env.VITE_API_URL + "/api/students/import", formData, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                        'Content-Type': 'multipart/form-data',
                    },
                });
                this.fetchStudents();
                return response;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error inserting students from CSV:", error);
            }
        },
        async fetchStatisticsApi() {
            try {
                const response = await axios.get(
                    import.meta.env.VITE_API_URL + "/api/statistics",
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    }
                );
                this.statistics = response.data;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error fetching statistics:", error);
            }
        },
        async fetchExamsApi() {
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
    },
});
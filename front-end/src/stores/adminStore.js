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
                return true;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error editing teacher:", error);
                return false;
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
                return true;
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error editing students:", error);
                return false;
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
        },
        async downloadResultsApi(examId, fromDate, toDate) {
            try {
                const response = await axios.get(
                    import.meta.env.VITE_API_URL + `/api/exam/${examId}/results`,
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                            'Content-Type': 'application/json',
                        },
                        params: {
                            fromDate: fromDate,
                            toDate: toDate,
                        },
                    }
                );
        
                const results = response.data; // Assuming this is your array of objects
        
                if (!Array.isArray(results) || results.length === 0) {
                    console.warn("No results found");
                    return;
                }
        
                // Generate CSV
                const headers = Object.keys(results[0]).join(';') + '\n';
                const rows = results
                    .map(result => Object.values(result).join(';'))
                    .join('\n');
                const csvContent = headers + rows;
        
                // Download CSV
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', `results_${examId}.csv`);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } catch (error) {
                this.permissionDenied = true;
                console.error("Error downloading results:", error);
            }
        }
    },
});
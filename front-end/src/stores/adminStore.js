import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";

export const useAdminStore = defineStore("apiStore", {
    state: () => ({
        teachers: [],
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
                const response = await axios.post(import.meta.env.VITE_API_URL + "/api/users", data, {
                    headers: {
                        Authorization: `Bearer ${this.token}`,
                    },
                });
                this.fetchTeachers();
                return response;
            } catch (error) {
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
                console.error("Error deleting teacher:", error);
            }
        },
    },
});
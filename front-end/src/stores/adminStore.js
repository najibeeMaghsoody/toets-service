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
    },
});
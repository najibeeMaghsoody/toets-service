import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";
import router from "@/router";

export const useMainStore = defineStore("mainStore", {
    state: () => ({
        user: Cookies.get("user") ? JSON.parse(Cookies.get("user")) : null,
        errorMessage: "",
    }),
    actions: {
        async login(email, password) {
            try {
                const response = await axios.post(
                    import.meta.env.VITE_API_URL + "/api/login",
                    {
                        email,
                        password,
                    }
                );

                if (response.data.loggedIn) {
                    Cookies.set("token", response.data.token, {
                        expires: 7,
                        sameSite: "None",
                        secure: true,
                    });
                    Cookies.set("user", JSON.stringify(response.data.user), {
                        expires: 7,
                        sameSite: "None",
                        secure: true,
                    });
                    this.user = response.data.user;
                    router.push("/");
                } else {
                    this.errorMessage = response.data.message;
                }
            } catch (error) {
                this.errorMessage =
                    error.response?.data?.message ??
                    "Login failed. Please try again.";
            }
        },
        async register(email, password, name) {
            try {
                const response = await axios.post(
                    import.meta.env.VITE_API_URL + "/api/register",
                    {
                        email,
                        password,
                        name,
                    }
                );

                if (response.data.loggedIn) {
                    Cookies.set("token", response.data.token, {
                        expires: 7,
                        sameSite: "None",
                        secure: true,
                    });
                    Cookies.set("user", JSON.stringify(response.data.user), {
                        expires: 7,
                        sameSite: "None",
                        secure: true,
                    });
                    this.user = response.data.user;
                    router.push("/");
                } else {
                    this.errorMessage = response.data.message;
                }
            } catch (error) {
                this.errorMessage =
                    error.response?.data?.message ??
                    "Registration failed. Please try again.";
            }
        },
        checkAuth() {
            const user = Cookies.get("user");
            if (user) {
                this.user = JSON.parse(user);
            } else {
                this.user = null;
            }
        },
    },
});
import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";
import router from "@/router";

export const useMainStore = defineStore("mainStore", {
    state: () => ({
        user: Cookies.get("user") ? JSON.parse(Cookies.get("user")) : null,
        errorMessage: "",
        isDarkMode: false,
    }),
    actions: {
        // Authentication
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
                    Cookies.set("permission", response.data.user.permissions, {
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
                    Cookies.set("permission", response.data.user.permissions, {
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
                console.log(error);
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
        logout() {
            Cookies.remove("user");
            Cookies.remove("token");
            this.user = null;
            router.push("/login");
        },
        // Theme
        toggleDarkMode() {
            this.isDarkMode = !this.isDarkMode;
            const htmlElement = document.documentElement;
            if (this.isDarkMode) {
                htmlElement.classList.remove("mdui-theme-light");
                htmlElement.classList.add("mdui-theme-dark");
                htmlElement.setAttribute("data-theme", "dark");
                localStorage.setItem("theme", "dark");
            } else {
                htmlElement.classList.add("mdui-theme-light");
                htmlElement.classList.remove("mdui-theme-dark");
                htmlElement.removeAttribute("data-theme");
                localStorage.setItem("theme", "light");
            }
        },
        applyTheme(theme) {
            const htmlElement = document.documentElement;
            if (theme === "dark") {
                htmlElement.classList.remove("mdui-theme-light");
                htmlElement.classList.add("mdui-theme-dark");
                htmlElement.setAttribute("data-theme", "dark");
                this.isDarkMode = true;
            } else {
                htmlElement.classList.add("mdui-theme-light");
                htmlElement.classList.remove("mdui-theme-dark");
                htmlElement.removeAttribute("data-theme");
                this.isDarkMode = false;
            }
        },
    },
});
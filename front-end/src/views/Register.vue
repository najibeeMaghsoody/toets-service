<script>
import axios from 'axios';
import router from '@/router';
import Cookies from 'js-cookie';

export default {
    data() {
        return {
            email: '',
            password: '',
            confirmPassword: '',
            name: '',
            isLogin: true,
            errorMessage: '',
            loading: false
        };
    },
    methods: {
        async handleLogin() {
            this.loading = true;
            try {
                const response = await axios.post(import.meta.env.VITE_API_URL + '/api/login', {
                    email: this.email,
                    password: this.password
                });

                if (response.data.loggedIn) {
                    Cookies.set('token', response.data.token, { expires: 7, sameSite: 'None', secure: true });
                    Cookies.set('user', JSON.stringify(response.data.user), { expires: 7, sameSite: 'None', secure: true });
                    router.push('/');
                } else {
                    this.errorMessage = response.data.message;
                }
            } catch (error) {
                this.errorMessage = error.response?.data?.message ?? 'Login failed. Please try again.';
            } finally {
                this.loading = false;
            }
        },
        async handleRegister() {
            if (this.password !== this.confirmPassword) {
                this.errorMessage = 'Passwords do not match.';
                return;
            }

            this.loading = true;
            try {
                const response = await axios.post(import.meta.env.VITE_API_URL + '/api/register', {
                    email: this.email,
                    password: this.password,
                    name: this.name
                });
                if (response.data.loggedIn) {
                    Cookies.set('token', response.data.token, { expires: 7, sameSite: 'None', secure: true });
                    Cookies.set('user', JSON.stringify(response.data.user), { expires: 7, sameSite: 'None', secure: true });
                    router.push('/');
                } else {
                    this.errorMessage = response.data.message;
                }
            } catch (error) {
                this.errorMessage = error.response?.data?.message ?? 'Registration failed. Please try again.';
            } finally {
                this.loading = false;
            }
        },
        toggleForm() {
            this.errorMessage = '';
        }
    }
};
</script>

<template>
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-sm">
            <h2 class="text-2xl font-bold mb-6 text-center">Create account</h2>
            <form @submit.prevent="handleRegister()">
                <div class="mb-4">
                    <mdui-text-field variant="outlined" label="Username" v-model="name" required />
                </div>
                <div class="mb-4">
                    <mdui-text-field variant="outlined" label="Email" v-model="email" required />
                </div>
                <div class="mb-6">
                    <mdui-text-field variant="outlined" toggle-password label="Password" v-model="password"
                        type="password" required />
                </div>
                <div class="mb-6">
                    <mdui-text-field variant="outlined" toggle-password label="Confirm Password"
                        v-model="confirmPassword" type="password" required />
                </div>
                <mdui-button type="submit" full-width variant="filled">Create account</mdui-button>
            </form>
            <div class="flex justify-between">
                <p>Have an account?</p>
                <mdui-button full-width variant="text" href="/login">Login</mdui-button>
            </div>
        </div>
    </div>
</template>
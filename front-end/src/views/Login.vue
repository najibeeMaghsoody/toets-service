<script setup>
import { ref } from 'vue';
import { useMainStore } from '@/stores/mainStore';

const store = useMainStore();
const email = ref('');
const password = ref('');
const errorMessage = ref('');

const handleLogin = async () => {
    await store.login(email.value, password.value);
    errorMessage.value = store.errorMessage;
};
</script>

<template>
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-sm">
            <h2 class="text-2xl font-bold mb-6 text-center">Login</h2>
            <form @submit.prevent="handleLogin()">
                <div class="mb-4">
                    <mdui-text-field variant="outlined" label="Email" v-model="email" required />
                </div>
                <div class="mb-6">
                    <mdui-text-field variant="outlined" toggle-password label="Password" v-model="password"
                        type="password" required />
                </div>
                <mdui-button type="submit" full-width variant="filled">Login</mdui-button>
            </form>
            <div class="text-center flex justify-between">
                <p>Don't have an account?</p>
                <mdui-button full-width variant="text" href="/register">Register</mdui-button>
            </div>
            <div v-if="errorMessage" class="text-red-500 text-center mt-4">{{ errorMessage }}</div>
        </div>
    </div>
</template>
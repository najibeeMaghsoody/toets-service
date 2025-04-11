<script setup>
import { ref } from 'vue';
import { useMainStore } from '@/stores/mainStore';

const store = useMainStore();
const email = ref('');
const password = ref('');
const confirmPassword = ref('');
const name = ref('');
const errorMessage = ref('');

const handleRegister = async () => {
    if (password.value !== confirmPassword.value) {
        errorMessage.value = 'Passwords do not match.';
        return;
    }
    await store.register(email.value, password.value, name.value);
    errorMessage.value = store.errorMessage;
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
            <div v-if="errorMessage" class="text-red-500 text-center mt-4">{{ errorMessage }}</div>
        </div>
    </div>
</template>
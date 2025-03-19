<script setup>

</script>

<template>
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-sm">
            <h2 class="text-2xl font-bold mb-6 text-center">Create account</h2>
            <form>
                <div class="mb-4">
                    <mdui-text-field variant="outlined" label="E-mail address" required :value="email" />
                </div>
                <div class="mb-6">
                    <mdui-text-field variant="outlined" label="Password" required toggle-password :value="password"
                        type="password" />
                </div>
                <mdui-button type="submit" full-width variant="filled">Login</mdui-button>
            </form>
            <div class="flex justify-between">
                <p>Have an account?</p>
                <mdui-button full-width variant="text" href="/login">Login</mdui-button>
            </div>
        </div>
    </div>
</template>
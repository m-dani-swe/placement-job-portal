<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Welcome" />
    <main class="flex min-h-screen flex-col items-center justify-center bg-gray-100 px-4 text-center">
        <ApplicationLogo class="h-16 w-auto fill-current text-gray-800" />
        <h1 class="mt-6 text-3xl font-semibold text-gray-900">Placement Job Portal</h1>
        <p class="mt-2 max-w-md text-gray-600">Find opportunities, apply and follow every application in one place.</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white">Go to dashboard</Link>
            <template v-else>
                <Link :href="route('login')" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white">Log in</Link>
                <Link :href="route('register')" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700">Register</Link>
            </template>
        </div>
    </main>
</template>

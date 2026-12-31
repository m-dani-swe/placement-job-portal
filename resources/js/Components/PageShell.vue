<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ title: { type: String, required: true } });
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-xl font-semibold text-gray-800">{{ title }}</h1>
                <slot name="action" />
            </div>
        </template>

        <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
            <slot />
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [Number, String], required: true },
});
</script>

<template>
    <div class="rounded-lg bg-white p-4 shadow-sm">
        <p class="text-sm text-gray-500">{{ label }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ value }}</p>
    </div>
</template>

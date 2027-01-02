<script setup>
defineProps({ title: { type: String, required: true } });
</script>

<template>
    <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center">
        <p class="font-medium text-gray-800">{{ title }}</p>
        <div class="mt-2 text-sm text-gray-600">
            <slot />
        </div>
    </div>
</template>

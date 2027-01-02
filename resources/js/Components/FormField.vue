<script setup>
import InputError from '@/Components/InputError.vue';

defineProps({
    label: { type: String, required: true },
    error: { type: String, default: '' },
});
</script>

<template>
    <div>
        <label class="block text-sm font-medium text-gray-700">
            {{ label }}
            <slot />
        </label>
        <InputError class="mt-1" :message="error" />
    </div>
</template>

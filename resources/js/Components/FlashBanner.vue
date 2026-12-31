<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const page = usePage();
const flash = computed(() => page.props.flash);
const hidden = ref(false);

watch(flash, () => (hidden.value = false));
</script>

<template>
    <div
        v-if="!hidden && (flash.success || flash.error)"
        class="mx-auto mt-4 flex max-w-6xl items-start justify-between gap-3 px-4 sm:px-6"
        :role="flash.error ? 'alert' : 'status'"
    >
        <p class="flex-1 rounded-md p-3 text-sm" :class="flash.error ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'">
            {{ flash.error || flash.success }}
        </p>
        <button type="button" class="p-2 text-gray-500" aria-label="Dismiss message" @click="hidden = true">&#10005;</button>
    </div>
</template>

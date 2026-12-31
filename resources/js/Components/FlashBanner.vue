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
        class="fixed inset-x-4 bottom-4 z-30 flex items-start gap-2 rounded-md p-3 text-sm shadow-lg sm:left-auto sm:max-w-sm"
        :class="flash.error ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'"
        :role="flash.error ? 'alert' : 'status'"
    >
        <p class="flex-1">{{ flash.error || flash.success }}</p>
        <button type="button" class="px-1" aria-label="Dismiss message" @click="hidden = true">&#10005;</button>
    </div>
</template>

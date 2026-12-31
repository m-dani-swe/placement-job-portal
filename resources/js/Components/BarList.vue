<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    rows: { type: Array, required: true },
});

const max = computed(() => Math.max(1, ...props.rows.map((row) => row.total)));
</script>

<template>
    <section class="min-w-0 rounded-lg bg-white p-4 shadow-sm">
        <h2 class="font-semibold text-gray-800">{{ title }}</h2>
        <p v-if="!rows.length" class="mt-2 text-sm text-gray-600">No data yet.</p>
        <ul class="mt-2 space-y-2">
            <li v-for="row in rows" :key="row.label" class="text-sm">
                <div class="flex justify-between gap-2">
                    <span class="capitalize">{{ row.label.replace('_', ' ') }}</span>
                    <span class="font-medium">{{ row.total }}</span>
                </div>
                <div class="mt-1 h-2 rounded-full bg-gray-100" aria-hidden="true">
                    <div class="h-2 rounded-full bg-indigo-600" :style="{ width: `${(row.total / max) * 100}%` }" />
                </div>
            </li>
        </ul>
    </section>
</template>

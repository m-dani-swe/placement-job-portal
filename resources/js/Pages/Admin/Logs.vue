<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import { Link, router } from '@inertiajs/vue3';

defineProps({
    logs: { type: Object, required: true },
    actions: { type: Array, required: true },
    action: { type: String, default: '' },
});

const filter = (event) => router.get(route('admin.logs'), event.target.value ? { action: event.target.value } : {}, { preserveState: true });
</script>

<template>
    <PageShell title="Activity log">
        <label class="block max-w-xs text-sm font-medium text-gray-700">
            Action
            <select :value="action" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" @change="filter">
                <option value="">All</option>
                <option v-for="name in actions" :key="name" :value="name">{{ name }}</option>
            </select>
        </label>

        <EmptyState v-if="!logs.data.length" title="No activity yet">Publishing, status changes and moderation are recorded here.</EmptyState>

        <ul v-else class="divide-y divide-gray-100 rounded-lg bg-white px-4 shadow-sm">
            <li v-for="log in logs.data" :key="log.id" class="py-3 text-sm">
                <span class="font-medium">{{ log.action }}</span> · {{ log.subject }}
                <span class="block text-gray-500">{{ log.actor }}, {{ log.date }}</span>
                <span v-if="log.details" class="block break-all font-mono text-xs text-gray-500">{{ log.details }}</span>
            </li>
        </ul>

        <nav v-if="logs.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="logs.prev_page_url" :href="logs.prev_page_url" class="underline">Previous</Link>
            <span v-else />
            <span>Page {{ logs.current_page }} of {{ logs.last_page }}</span>
            <Link v-if="logs.next_page_url" :href="logs.next_page_url" class="underline">Next</Link>
            <span v-else />
        </nav>
    </PageShell>
</template>

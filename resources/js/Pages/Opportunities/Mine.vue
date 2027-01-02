<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import Pager from '@/Components/Pager.vue';
import { Link } from '@inertiajs/vue3';

defineProps({ opportunities: { type: Object, required: true } });
</script>

<template>
    <PageShell title="My opportunities">
        <EmptyState v-if="!opportunities.data.length" title="No opportunities yet">
            <Link :href="route('opportunities.create')" class="text-indigo-700 underline">Post your first one</Link>
        </EmptyState>
        <ul class="space-y-3">
            <li v-for="job in opportunities.data" :key="job.id" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white p-4 text-sm shadow-sm">
                <div class="min-w-0">
                    <Link :href="route('opportunities.applicants', job.id)" class="break-words font-medium text-indigo-700 underline">{{ job.title }}</Link>
                    <p class="text-gray-600">{{ job.company }} · {{ job.applications }} applications</p>
                </div>
                <p class="capitalize text-gray-600">{{ job.status }}<span v-if="job.moderation !== 'approved'"> · review {{ job.moderation }}</span></p>
            </li>
        </ul>
        <Pager :page="opportunities" />
    </PageShell>
</template>

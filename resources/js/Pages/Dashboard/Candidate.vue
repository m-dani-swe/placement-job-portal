<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import StatCard from '@/Components/StatCard.vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    completeness: { type: Object, required: true },
    statusCounts: { type: Object, required: true },
    timeline: { type: Array, required: true },
    openOpportunities: { type: Number, required: true },
});

const active = computed(() => Object.entries(props.statusCounts).filter(([status]) => !['hired', 'rejected', 'withdrawn'].includes(status)));
const activeTotal = computed(() => active.value.reduce((sum, [, count]) => sum + count, 0));
</script>

<template>
    <PageShell title="Candidate dashboard">
        <section class="rounded-lg bg-white p-4 shadow-sm">
            <div class="flex justify-between gap-2 text-sm font-medium text-gray-800">
                <h2>Profile completeness</h2>
                <span>{{ completeness.percent }}%</span>
            </div>
            <div class="mt-2 h-2 rounded-full bg-gray-200" role="progressbar" aria-label="Profile completeness" :aria-valuenow="completeness.percent" aria-valuemin="0" aria-valuemax="100">
                <div class="h-2 rounded-full bg-indigo-600" :style="{ width: completeness.percent + '%' }" />
            </div>
            <p v-if="completeness.missing.length" class="mt-2 text-sm text-gray-600">
                Still to add: {{ completeness.missing.join(', ') }}.
                <Link :href="route('candidate.profile.edit')" class="text-indigo-700 underline">Complete your profile</Link>
            </p>
        </section>

        <section>
            <h2 class="mb-3 font-semibold text-gray-800">Active applications: {{ activeTotal }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                <StatCard v-for="[status, count] in active" :key="status" class="capitalize" :label="status" :value="count" />
            </div>
        </section>

        <section class="rounded-lg bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-gray-800">Recent application updates</h2>
            <ol v-if="timeline.length" class="mt-3 space-y-3 border-l-2 border-indigo-200 pl-4">
                <li v-for="item in timeline" :key="item.id">
                    <p class="text-sm font-medium text-gray-900">{{ item.title }} <span class="text-gray-500">at {{ item.company }}</span></p>
                    <p class="text-sm text-gray-600"><span class="capitalize">{{ item.status }}</span> on {{ item.date }}</p>
                </li>
            </ol>
            <EmptyState v-else class="mt-3" title="No applications yet">Apply to an opportunity and its progress will show here.</EmptyState>
        </section>

        <Link :href="route('opportunities.index')" class="inline-flex rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Browse {{ openOpportunities }} open opportunities</Link>
    </PageShell>
</template>

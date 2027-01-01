<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import StatCard from '@/Components/StatCard.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    hasCompany: { type: Boolean, required: true },
    jobs: { type: Object, required: true },
    totalApplicants: { type: Number, required: true },
    funnel: { type: Object, required: true },
    recentJobs: { type: Array, required: true },
});
</script>

<template>
    <PageShell title="Employer dashboard">
        <template #action>
            <Link :href="route('opportunities.create')" class="inline-flex rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Post opportunity</Link>
        </template>

        <EmptyState v-if="!hasCompany" title="Set up your company first">
            <Link :href="route('opportunities.create')" class="text-indigo-700 underline">Create your company</Link>
        </EmptyState>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Published jobs" :value="jobs.published" />
            <StatCard label="Awaiting approval" :value="jobs.awaiting" />
            <StatCard label="Past deadline" :value="jobs.expired" />
            <StatCard label="Pending (draft)" :value="jobs.draft" />
            <StatCard label="Closed jobs" :value="jobs.closed" />
            <StatCard label="Total applicants" :value="totalApplicants" />
        </div>

        <section>
            <h2 class="mb-3 font-semibold text-gray-800">Applications by current stage</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <StatCard v-for="(count, status) in funnel" :key="status" class="capitalize" :label="status" :value="count" />
            </div>
        </section>

        <section class="rounded-lg bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-gray-800">Recent opportunities</h2>
            <ul v-if="recentJobs.length" class="mt-2 divide-y divide-gray-100">
                <li v-for="job in recentJobs" :key="job.id" class="flex flex-wrap justify-between gap-2 py-2 text-sm">
                    <Link :href="route('opportunities.applicants', job.id)" class="font-medium text-indigo-700 underline">{{ job.title }}</Link>
                    <span class="text-gray-600"><span class="capitalize">{{ job.status }}</span> · {{ job.applications }} applications</span>
                </li>
            </ul>
            <EmptyState v-else class="mt-3" title="No opportunities yet">Post your first one to start receiving applications.</EmptyState>
        </section>
    </PageShell>
</template>

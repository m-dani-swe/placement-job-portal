<script setup>
import BarList from '@/Components/BarList.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatCard from '@/Components/StatCard.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    analytics: { type: Object, default: null },
    pendingOpportunities: { type: Array, required: true },
    companies: { type: Array, required: true },
    users: { type: Array, required: true },
    search: { type: String, default: '' },
});

const stageRows = computed(() => Object.entries(props.analytics?.stages ?? {}).map(([label, total]) => ({ label, total })));

const term = ref(props.search);
const busy = ref(false);
const options = { preserveScroll: true, preserveState: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) };

const review = (job, decision) => {
    const note = decision === 'rejected' ? window.prompt(`Why is "${job.title}" being rejected? (optional)`, '') : '';
    if (note === null) return;

    router.patch(route('admin.opportunities.moderate', job.id), { decision, note: note.slice(0, 255) }, options);
};
const toggle = (company) =>
    router.patch(route('admin.companies.moderate', company.id), { decision: company.verification_status === 'verified' ? 'rejected' : 'verified' }, options);
const deactivate = (user) => window.confirm(`Deactivate ${user.name}?`) && router.patch(route('admin.users.deactivate', user.id), {}, options);
const find = () => router.get(route('dashboard'), term.value ? { search: term.value } : {}, options);
</script>

<template>
    <PageShell title="Admin dashboard">
        <template #action>
            <Link :href="route('admin.logs')" class="text-sm text-indigo-700 underline">Activity log</Link>
        </template>

        <template v-if="analytics">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatCard label="Applications" :value="analytics.totalApplications" />
                <StatCard label="Reached shortlist" :value="`${analytics.conversion.shortlisted}%`" />
                <StatCard label="Hired (conversion)" :value="`${analytics.conversion.hired}%`" />
                <StatCard label="Avg hours to first review" :value="analytics.hoursToFirstReview ?? '—'" />
            </div>
            <div class="grid gap-3 lg:grid-cols-3">
                <BarList title="Applications by stage" :rows="stageRows" />
                <BarList title="Open roles by type" :rows="analytics.rolesByType" />
                <BarList title="Open roles by city" :rows="analytics.rolesByCity" />
            </div>
            <p class="text-xs text-gray-500">Figures as of {{ analytics.generatedAt }}. Refreshed after changes, or every 5 minutes.</p>
        </template>
        <p v-else role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-700">Reports are unavailable right now. Moderation still works.</p>

        <section class="rounded-lg bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-gray-800">Opportunities waiting for approval</h2>
            <ul v-if="pendingOpportunities.length" class="divide-y divide-gray-100">
                <li v-for="job in pendingOpportunities" :key="job.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <Link :href="route('opportunities.show', job.id)" class="min-w-0 break-words text-indigo-700 underline">{{ job.title }} · {{ job.company }}</Link>
                    <span class="flex gap-2">
                        <SecondaryButton :disabled="busy" @click="review(job, 'approved')">Approve</SecondaryButton>
                        <SecondaryButton :disabled="busy" @click="review(job, 'rejected')">Reject</SecondaryButton>
                    </span>
                </li>
            </ul>
            <EmptyState v-else class="mt-3" title="Nothing to review">New posts will appear here.</EmptyState>
        </section>

        <section class="rounded-lg bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-gray-800">Employer verification</h2>
            <ul class="divide-y divide-gray-100">
                <li v-for="company in companies" :key="company.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <span>{{ company.name }} <span class="text-gray-500">{{ company.city }} · {{ company.verification_status }}</span></span>
                    <SecondaryButton :disabled="busy" @click="toggle(company)">{{ company.verification_status === 'verified' ? 'Remove verification' : 'Verify' }}</SecondaryButton>
                </li>
            </ul>
        </section>

        <section class="rounded-lg bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-gray-800">Active accounts</h2>
            <form role="search" class="mt-2 flex gap-2" @submit.prevent="find">
                <input v-model="term" type="search" aria-label="Search accounts" placeholder="Name or email" class="min-w-0 flex-1 rounded-md border-gray-300 shadow-sm" />
                <SecondaryButton type="submit">Search</SecondaryButton>
            </form>
            <ul class="divide-y divide-gray-100">
                <li v-for="user in users" :key="user.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <span class="min-w-0 break-all">{{ user.name }} <span class="text-gray-500">{{ user.email }} · {{ user.role }}</span></span>
                    <SecondaryButton :disabled="busy" @click="deactivate(user)">Deactivate</SecondaryButton>
                </li>
            </ul>
        </section>
    </PageShell>
</template>

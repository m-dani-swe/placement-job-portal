<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    pendingCompanies: { type: Array, required: true },
    users: { type: Array, required: true },
    search: { type: String, default: '' },
    logs: { type: Array, required: true },
});

const term = ref(props.search);
const busy = ref(false);
const options = { preserveScroll: true, preserveState: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) };

const moderate = (company, decision) => router.patch(route('admin.companies.moderate', company.id), { decision }, options);
const deactivate = (user) => window.confirm(`Deactivate ${user.name}?`) && router.patch(route('admin.users.deactivate', user.id), {}, options);
const find = () => router.get(route('dashboard'), term.value ? { search: term.value } : {}, options);
</script>

<template>
    <PageShell title="Admin dashboard">
        <section class="rounded-lg bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-gray-800">Companies waiting for review</h2>
            <ul v-if="pendingCompanies.length" class="divide-y divide-gray-100">
                <li v-for="company in pendingCompanies" :key="company.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <span>{{ company.name }} <span class="text-gray-500">{{ company.city }}</span></span>
                    <span class="flex gap-2">
                        <SecondaryButton :disabled="busy" @click="moderate(company, 'verified')">Verify</SecondaryButton>
                        <SecondaryButton :disabled="busy" @click="moderate(company, 'rejected')">Reject</SecondaryButton>
                    </span>
                </li>
            </ul>
            <EmptyState v-else class="mt-3" title="Nothing to review">New companies will appear here.</EmptyState>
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

        <section class="rounded-lg bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-gray-800">Recent activity</h2>
            <ul v-if="logs.length" class="divide-y divide-gray-100">
                <li v-for="log in logs" :key="log.id" class="py-2 text-sm">
                    <span class="font-medium">{{ log.action }}</span> · {{ log.subject }}
                    <span class="block text-gray-500">{{ log.actor }}, {{ log.date }}</span>
                </li>
            </ul>
            <EmptyState v-else class="mt-3" title="No activity yet">Publishing, status changes and moderation are recorded here.</EmptyState>
        </section>
    </PageShell>
</template>

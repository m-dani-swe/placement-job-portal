<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import Pager from '@/Components/Pager.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ applications: { type: Object, required: true } });

const busy = ref(false);
const withdraw = (application) =>
    window.confirm(`Withdraw your application for ${application.title}? You cannot apply again.`) &&
    router.patch(route('applications.withdraw', application.id), {}, {
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
    });
</script>

<template>
    <PageShell title="My applications">
        <EmptyState v-if="!applications.data.length" title="No applications yet">
            <Link :href="route('opportunities.index')" class="text-indigo-700 underline">Browse opportunities</Link>
        </EmptyState>
        <ul class="space-y-3">
            <li v-for="item in applications.data" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white p-4 text-sm shadow-sm">
                <div class="min-w-0">
                    <span v-if="item.removed" class="font-medium text-gray-700">{{ item.title }} (removed)</span>
                    <Link v-else :href="route('opportunities.show', item.opportunityId)" class="break-words font-medium text-indigo-700 underline">{{ item.title }}</Link>
                    <p class="text-gray-600">{{ item.company }} · applied {{ item.date }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium capitalize text-indigo-800">{{ item.status }}</span>
                    <SecondaryButton v-if="item.canWithdraw" :disabled="busy" @click="withdraw(item)">Withdraw</SecondaryButton>
                </div>
            </li>
        </ul>
        <Pager :page="applications" />
    </PageShell>
</template>

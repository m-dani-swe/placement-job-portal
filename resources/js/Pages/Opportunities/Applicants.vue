<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    opportunity: { type: Object, required: true },
    applicants: { type: Object, required: true },
});

const busy = ref(false);
const error = computed(() => usePage().props.errors.status);
const labels = { reviewing: 'Start review', shortlisted: 'Shortlist', interview: 'Move to interview', offered: 'Make offer', hired: 'Mark hired', rejected: 'Reject' };

const patch = (url, status) =>
    router.patch(url, { status }, {
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
    });

const move = (applicant, status) => {
    // These two cannot be undone.
    if (['hired', 'rejected'].includes(status) && !window.confirm(`${labels[status]}: ${applicant.name}? This cannot be undone.`)) return;

    patch(route('applications.status', applicant.id), status);
};
</script>

<template>
    <PageShell :title="opportunity.title">
        <template #action>
            <SecondaryButton v-if="opportunity.status === 'active'" :disabled="busy" @click="patch(route('opportunities.status', props.opportunity.id), 'closed')">Close</SecondaryButton>
            <SecondaryButton v-else :disabled="busy" @click="patch(route('opportunities.status', props.opportunity.id), 'active')">Publish</SecondaryButton>
        </template>

        <p class="text-sm text-gray-600">Status: <span class="capitalize">{{ opportunity.status }}</span> · {{ applicants.total }} applications</p>
        <p v-if="opportunity.moderation !== 'approved'" class="rounded-md bg-yellow-50 p-3 text-sm text-yellow-800">
            {{ opportunity.moderation === 'pending' ? 'Waiting for admin approval. Candidates cannot see it yet.' : `Rejected by an admin. ${opportunity.moderationNote ?? ''} Candidates cannot see it.` }}
        </p>
        <p v-if="error" role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ error }}</p>

        <EmptyState v-if="!applicants.data.length" title="No applications yet">They will appear here as candidates apply.</EmptyState>

        <ul class="space-y-3">
            <li v-for="applicant in applicants.data" :key="applicant.id" class="rounded-lg bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="break-words font-semibold text-gray-900">{{ applicant.name }}</h2>
                        <p class="text-sm text-gray-600">{{ applicant.headline }}</p>
                    </div>
                    <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium capitalize text-indigo-800">{{ applicant.status }}</span>
                </div>
                <p class="mt-2 text-sm text-gray-500">{{ applicant.skills.join(', ') }}</p>
                <p v-if="applicant.coverNote" class="mt-2 whitespace-pre-line break-words text-sm text-gray-700">{{ applicant.coverNote }}</p>
                <a v-if="applicant.hasResume" :href="route('applications.resume', applicant.id)" class="mt-2 inline-block text-sm text-indigo-700 underline">Download resume</a>
                <div v-if="applicant.nextStatuses.length" class="mt-3 flex flex-wrap gap-2">
                    <SecondaryButton v-for="status in applicant.nextStatuses" :key="status" :disabled="busy" @click="move(applicant, status)">{{ labels[status] }}</SecondaryButton>
                </div>
            </li>
        </ul>

        <nav v-if="applicants.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="applicants.prev_page_url" :href="applicants.prev_page_url" class="underline">Previous</Link>
            <span v-else />
            <span>Page {{ applicants.current_page }} of {{ applicants.last_page }}</span>
            <Link v-if="applicants.next_page_url" :href="applicants.next_page_url" class="underline">Next</Link>
            <span v-else />
        </nav>
    </PageShell>
</template>

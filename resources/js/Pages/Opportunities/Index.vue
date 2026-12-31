<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    opportunities: { type: Object, required: true },
    canApply: { type: Boolean, required: true },
});

const form = useForm({});
const applyingTo = ref(null);

const apply = (id) => {
    applyingTo.value = id;
    form.post(route('opportunities.apply', id), { preserveScroll: true });
};
</script>

<template>
    <PageShell title="Open opportunities">
        <EmptyState v-if="!opportunities.data.length" title="No open opportunities">Please check back later.</EmptyState>

        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <li v-for="job in opportunities.data" :key="job.id" class="flex flex-col rounded-lg bg-white p-4 shadow-sm">
                <h2 class="font-semibold text-gray-900">{{ job.title }}</h2>
                <p class="text-sm text-gray-600">{{ job.company }}</p>
                <p class="mt-1 text-sm capitalize text-gray-500">{{ [job.city, job.workMode, job.type.replace('_', ' ')].filter(Boolean).join(' · ') }}</p>
                <div v-if="canApply" class="mt-auto pt-3">
                    <span v-if="job.applied" class="text-sm font-medium text-green-700">Applied</span>
                    <PrimaryButton v-else :disabled="form.processing" :class="{ 'opacity-50': form.processing }" @click="apply(job.id)">
                        {{ form.processing && applyingTo === job.id ? 'Applying…' : 'Apply' }}
                    </PrimaryButton>
                </div>
            </li>
        </ul>

        <nav v-if="opportunities.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="opportunities.prev_page_url" :href="opportunities.prev_page_url" class="underline">Previous</Link>
            <span v-else />
            <span>Page {{ opportunities.current_page }} of {{ opportunities.last_page }}</span>
            <Link v-if="opportunities.next_page_url" :href="opportunities.next_page_url" class="underline">Next</Link>
            <span v-else />
        </nav>
    </PageShell>
</template>

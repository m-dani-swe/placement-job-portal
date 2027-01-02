<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, onUnmounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    opportunities: { type: Object, required: true },
    filters: { type: Object, required: true },
    cities: { type: Array, required: true },
});

const form = reactive({ ...props.filters });
const loading = ref(false);
const filtered = computed(() => Object.values(props.filters).some(Boolean));

let timer;
const search = () => {
    clearTimeout(timer);
    // Empty filters are left out of the URL. A new search starts at page 1.
    const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value));
    router.get(route('opportunities.index'), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
};
const searchSoon = () => {
    clearTimeout(timer);
    timer = setTimeout(search, 400);
};
const clear = () => {
    Object.keys(form).forEach((key) => (form[key] = ''));
    search();
};

// Keeps the inputs right after following a link that changes the URL.
watch(
    () => props.filters,
    (filters, previous) => {
        if (JSON.stringify(filters) !== JSON.stringify(previous)) {
            Object.keys(filters).forEach((key) => {
                if (form[key].trim() !== filters[key]) form[key] = filters[key];
            });
        }
    },
);
onUnmounted(() => clearTimeout(timer));
</script>

<template>
    <PageShell title="Opportunities">
        <form role="search" class="grid gap-3 rounded-lg bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="search">
            <label class="text-sm font-medium text-gray-700">
                Search
                <input v-model="form.q" type="search" placeholder="Title or company" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" @input="searchSoon" />
            </label>
            <label class="text-sm font-medium text-gray-700">
                Work mode
                <select v-model="form.work_mode" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" @change="search">
                    <option value="">Any</option>
                    <option value="onsite">On site</option>
                    <option value="remote">Remote</option>
                    <option value="hybrid">Hybrid</option>
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700">
                City
                <select v-model="form.city" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" @change="search">
                    <option value="">Any</option>
                    <option v-for="city in cities" :key="city" :value="city">{{ city }}</option>
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700">
                Type
                <select v-model="form.type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" @change="search">
                    <option value="">Any</option>
                    <option value="full_time">Full time</option>
                    <option value="part_time">Part time</option>
                    <option value="internship">Internship</option>
                    <option value="contract">Contract</option>
                </select>
            </label>
        </form>

        <div class="flex items-center justify-between gap-3 text-sm text-gray-600" aria-live="polite">
            <p>{{ loading ? 'Searching…' : `${opportunities.total} found` }}</p>
            <button v-if="filtered" type="button" class="underline" @click="clear">Clear filters</button>
        </div>

        <EmptyState v-if="!opportunities.data.length" :title="filtered ? 'No matches' : 'No open opportunities'">
            {{ filtered ? 'Try a different search or clear the filters.' : 'Please check back later.' }}
        </EmptyState>

        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3" :class="{ 'opacity-50': loading }">
            <li v-for="job in opportunities.data" :key="job.id" class="flex min-w-0 flex-col rounded-lg bg-white p-4 shadow-sm">
                <h2 class="break-words font-semibold text-gray-900">{{ job.title }}</h2>
                <p class="text-sm text-gray-600">{{ job.company }}</p>
                <p class="mt-1 text-sm capitalize text-gray-500">{{ [job.city, job.workMode, job.type.replace('_', ' ')].filter(Boolean).join(' · ') }}</p>
                <ul v-if="job.skills.length" class="mt-2 flex flex-wrap gap-1" aria-label="Skills">
                    <li v-for="skill in job.skills" :key="skill" class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">{{ skill }}</li>
                </ul>
                <div class="mt-auto flex items-center justify-between pt-3">
                    <Link :href="route('opportunities.show', job.id)" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700" :aria-label="`View details for ${job.title}`">
                        View details
                    </Link>
                    <span v-if="job.applied" class="text-sm font-medium text-green-700">Applied</span>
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

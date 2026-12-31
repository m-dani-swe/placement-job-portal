<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const props = defineProps({
    candidates: { type: Object, required: true },
    filters: { type: Object, required: true },
    skills: { type: Array, required: true },
    cities: { type: Array, required: true },
});

const form = reactive({ ...props.filters, skills: [...props.filters.skills] });
const loading = ref(false);

const search = () => {
    const query = Object.fromEntries(Object.entries(form).filter(([, value]) => (Array.isArray(value) ? value.length : value !== '' && value !== null)));
    router.get(route('candidates.index'), query, {
        preserveState: true,
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
};
const clear = () => {
    Object.assign(form, { keyword: '', city: '', min_experience: '', skills: [] });
    search();
};
</script>

<template>
    <PageShell title="Find candidates">
        <form role="search" class="space-y-4 rounded-lg bg-white p-4 shadow-sm" @submit.prevent="search">
            <div class="grid gap-3 sm:grid-cols-3">
                <label class="text-sm font-medium text-gray-700">
                    Keyword
                    <input v-model="form.keyword" type="search" maxlength="100" placeholder="Name, headline or bio" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </label>
                <label class="text-sm font-medium text-gray-700">
                    City
                    <select v-model="form.city" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Any</option>
                        <option v-for="city in cities" :key="city" :value="city">{{ city }}</option>
                    </select>
                </label>
                <label class="text-sm font-medium text-gray-700">
                    Minimum years of experience
                    <input v-model="form.min_experience" type="number" min="0" max="60" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </label>
            </div>
            <fieldset>
                <legend class="text-sm font-medium text-gray-700">Skills (must have all, up to 10)</legend>
                <div class="mt-2 grid max-h-40 grid-cols-2 gap-2 overflow-y-auto sm:grid-cols-4">
                    <label v-for="skill in skills" :key="skill.id" class="flex items-center gap-2 text-sm">
                        <input v-model="form.skills" type="checkbox" :value="skill.id" :disabled="form.skills.length >= 10 && !form.skills.includes(skill.id)" class="rounded border-gray-300" />
                        {{ skill.name }}
                    </label>
                </div>
            </fieldset>
            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="loading">{{ loading ? 'Searching…' : 'Search' }}</PrimaryButton>
                <button type="button" class="text-sm underline" @click="clear">Clear</button>
            </div>
        </form>

        <p class="text-sm text-gray-600" aria-live="polite">{{ candidates.total }} found. Only candidates who chose to be searchable are listed.</p>

        <EmptyState v-if="!candidates.data.length" title="No matching candidates">Try fewer filters.</EmptyState>

        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <li v-for="person in candidates.data" :key="person.id" class="min-w-0 rounded-lg bg-white p-4 shadow-sm">
                <h2 class="break-words font-semibold text-gray-900">{{ person.name }}</h2>
                <p class="text-sm text-gray-600">{{ person.headline }}</p>
                <p class="mt-1 text-sm text-gray-500">{{ [person.city, `${person.experience} years`].filter(Boolean).join(' · ') }}</p>
                <ul class="mt-2 flex flex-wrap gap-1" aria-label="Skills">
                    <li v-for="skill in person.skills" :key="skill" class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">{{ skill }}</li>
                </ul>
            </li>
        </ul>

        <nav v-if="candidates.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="candidates.prev_page_url" :href="candidates.prev_page_url" class="underline">Previous</Link>
            <span v-else />
            <span>Page {{ candidates.current_page }} of {{ candidates.last_page }}</span>
            <Link v-if="candidates.next_page_url" :href="candidates.next_page_url" class="underline">Next</Link>
            <span v-else />
        </nav>
    </PageShell>
</template>

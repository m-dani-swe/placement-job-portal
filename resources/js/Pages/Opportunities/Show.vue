<script setup>
import ApplyModal from '@/Components/ApplyModal.vue';
import PageShell from '@/Components/PageShell.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    opportunity: { type: Object, required: true },
    applyState: { type: String, required: true },
    resumeUrl: { type: String, default: null },
    canManage: { type: Boolean, required: true },
});

const applying = ref(false);

const countdown = computed(() => {
    const days = props.opportunity.daysLeft;

    if (days === null) return 'No deadline';
    if (days < 0) return 'Deadline passed';
    if (days === 0) return 'Closes today';

    return `${days} ${days === 1 ? 'day' : 'days'} left to apply`;
});

const salary = computed(() => {
    const { salaryMin: min, salaryMax: max } = props.opportunity;
    const format = (value) => value.toLocaleString('en');

    if (min !== null && max !== null) return `${format(min)} – ${format(max)}`;
    if (min !== null) return `From ${format(min)}`;

    return max !== null ? `Up to ${format(max)}` : 'Not stated';
});

// Only http(s) links are made clickable.
const website = computed(() => (/^https?:\/\//i.test(props.opportunity.company?.website ?? '') ? props.opportunity.company.website : null));
</script>

<template>
    <PageShell :title="opportunity.title">
        <Link :href="route('opportunities.index')" class="text-sm text-indigo-700 underline">Back to opportunities</Link>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="min-w-0 space-y-4 lg:col-span-2">
                <section class="rounded-lg bg-white p-4 shadow-sm">
                    <p class="text-sm capitalize text-gray-600">{{ [opportunity.city, opportunity.workMode, opportunity.type.replace('_', ' ')].filter(Boolean).join(' · ') }}</p>
                    <p class="mt-1 text-sm text-gray-600">Salary: {{ salary }}</p>
                    <h2 class="mt-4 font-semibold text-gray-800">About the role</h2>
                    <p class="mt-2 whitespace-pre-line break-words text-sm text-gray-700">{{ opportunity.description }}</p>
                    <h2 class="mt-4 font-semibold text-gray-800">Required skills</h2>
                    <ul v-if="opportunity.skills.length" class="mt-2 flex flex-wrap gap-2">
                        <li v-for="skill in opportunity.skills" :key="skill" class="rounded-full bg-indigo-50 px-3 py-1 text-sm text-indigo-800">{{ skill }}</li>
                    </ul>
                    <p v-else class="mt-2 text-sm text-gray-600">None listed.</p>
                </section>
            </div>

            <aside class="min-w-0 space-y-4">
                <section class="rounded-lg bg-white p-4 shadow-sm">
                    <p class="font-semibold text-gray-900">{{ countdown }}</p>
                    <p v-if="opportunity.deadline" class="text-sm text-gray-600">Deadline: {{ opportunity.deadline }}</p>
                    <div class="mt-3">
                        <PrimaryButton v-if="applyState === 'open'" type="button" @click="applying = true">Apply Now</PrimaryButton>
                        <p v-else-if="applyState === 'applied'" class="font-medium text-green-700">Already Applied</p>
                        <p v-else-if="applyState === 'closed'" class="font-medium text-gray-600">Closed / Expired</p>
                        <Link v-else-if="canManage" :href="route('opportunities.applicants', opportunity.id)" class="text-sm text-indigo-700 underline">Manage applicants</Link>
                        <p v-else class="text-sm text-gray-600">Only candidate accounts can apply.</p>
                        <a v-if="resumeUrl" :href="resumeUrl" class="mt-2 block text-sm text-indigo-700 underline">Download your resume</a>
                    </div>
                </section>

                <section v-if="opportunity.company" class="rounded-lg bg-white p-4 text-sm text-gray-600 shadow-sm">
                    <h2 class="font-semibold text-gray-800">{{ opportunity.company.name }}</h2>
                    <p>{{ [opportunity.company.industry, opportunity.company.city].filter(Boolean).join(' · ') }}</p>
                    <a v-if="website" :href="website" target="_blank" rel="noopener noreferrer" class="break-all text-indigo-700 underline">{{ website }}</a>
                </section>
            </aside>
        </div>

        <ApplyModal v-if="applyState === 'open'" :show="applying" :opportunity-id="opportunity.id" :title="opportunity.title" @close="applying = false" />
    </PageShell>
</template>

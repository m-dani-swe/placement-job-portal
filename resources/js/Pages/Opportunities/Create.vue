<script setup>
import FormField from '@/Components/FormField.vue';
import PageShell from '@/Components/PageShell.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps({ companies: { type: Array, required: true }, skills: { type: Array, required: true } });

const company = useForm({ name: '', city: '' });
const job = useForm({
    company_id: props.companies[0]?.id ?? '',
    title: '',
    description: '',
    type: 'full_time',
    work_mode: 'onsite',
    city: '',
    salary_min: '',
    salary_max: '',
    deadline: '',
    status: 'active',
    skill_ids: [],
});

watch(
    () => props.companies,
    (list) => (job.company_id ||= list[0]?.id ?? ''),
);
</script>

<template>
    <PageShell title="Post opportunity">
        <form v-if="!companies.length" class="max-w-2xl space-y-4 rounded-lg bg-white p-4 shadow-sm" @submit.prevent="company.post(route('companies.store'))">
            <h2 class="font-semibold text-gray-800">First, create your company</h2>
            <FormField label="Company name" :error="company.errors.name">
                    <input v-model="company.name" type="text" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
            <FormField label="City" :error="company.errors.city">
                    <input v-model="company.city" type="text"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
            <PrimaryButton :disabled="company.processing">{{ company.processing ? 'Saving…' : 'Create company' }}</PrimaryButton>
        </form>

        <form v-else class="max-w-2xl space-y-4 rounded-lg bg-white p-4 shadow-sm" @submit.prevent="job.post(route('opportunities.store'))">
            <FormField label="Company" :error="job.errors.company_id">
                <select v-model="job.company_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    <option v-for="item in companies" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select>
            </FormField>
            <FormField label="Title" :error="job.errors.title">
                    <input v-model="job.title" type="text" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
            <FormField label="Description" :error="job.errors.description">
                <textarea v-model="job.description" rows="5" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
            </FormField>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Type" :error="job.errors.type">
                    <select v-model="job.type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="full_time">Full time</option><option value="part_time">Part time</option><option value="internship">Internship</option><option value="contract">Contract</option>
                    </select>
                </FormField>
                <FormField label="Work mode" :error="job.errors.work_mode">
                    <select v-model="job.work_mode" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="onsite">On site</option><option value="remote">Remote</option><option value="hybrid">Hybrid</option>
                    </select>
                </FormField>
                <FormField label="City" :error="job.errors.city">
                    <input v-model="job.city" type="text"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
                <FormField label="Deadline" :error="job.errors.deadline">
                    <input v-model="job.deadline" type="date"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
                <FormField label="Minimum salary" :error="job.errors.salary_min">
                    <input v-model="job.salary_min" type="number" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
                <FormField label="Maximum salary" :error="job.errors.salary_max">
                    <input v-model="job.salary_max" type="number" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
                <FormField label="Status" :error="job.errors.status">
                    <select v-model="job.status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="active">Publish now</option><option value="draft">Save as draft</option>
                    </select>
                </FormField>
            </div>
            <fieldset>
                <legend class="text-sm font-medium text-gray-700">Required skills</legend>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <label v-for="skill in skills" :key="skill.id" class="flex items-center gap-2 text-sm">
                        <input v-model="job.skill_ids" type="checkbox" :value="skill.id" class="rounded border-gray-300" />
                        {{ skill.name }}
                    </label>
                </div>
                <p v-if="job.errors.skill_ids" class="mt-1 text-sm text-red-600">{{ job.errors.skill_ids }}</p>
            </fieldset>
            <PrimaryButton :disabled="job.processing">{{ job.processing ? 'Saving…' : 'Save opportunity' }}</PrimaryButton>
        </form>
    </PageShell>
</template>

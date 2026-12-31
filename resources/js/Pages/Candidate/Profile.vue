<script setup>
import FormField from '@/Components/FormField.vue';
import PageShell from '@/Components/PageShell.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    profile: { type: Object, required: true },
    skills: { type: Array, required: true },
});

const form = useForm({ ...props.profile });
const errors = computed(() => Object.values(form.errors));

const addEducation = () => form.educations.push({ institution: '', degree: '', start_year: '', end_year: '' });
const addExperience = () => form.experiences.push({ company_name: '', title: '', start_date: '', end_date: '', description: '' });
</script>

<template>
    <PageShell title="My profile">
        <form class="max-w-2xl space-y-5 rounded-lg bg-white p-4 shadow-sm" @submit.prevent="form.put(route('candidate.profile.update'), { preserveScroll: true })">
            <ul v-if="errors.length" role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                <li v-for="message in errors" :key="message">{{ message }}</li>
            </ul>
            <FormField label="Headline" :error="form.errors.headline">
                    <input v-model="form.headline" type="text"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
            <FormField label="About you" :error="form.errors.bio">
                <textarea v-model="form.bio" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
            </FormField>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="City" :error="form.errors.city">
                    <input v-model="form.city" type="text"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
                <FormField label="Years of experience" :error="form.errors.experience_years">
                    <input v-model="form.experience_years" type="number" min="0" max="60" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </FormField>
            </div>
            <FormField label="Who can find your profile" :error="form.errors.visibility">
                    <select v-model="form.visibility" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="private">Only employers I apply to</option><option value="searchable">Employers can search for me</option>
                    </select>
                </FormField>

            <fieldset>
                <legend class="text-sm font-medium text-gray-700">Skills</legend>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <label v-for="skill in skills" :key="skill.id" class="flex items-center gap-2 text-sm">
                        <input v-model="form.skill_ids" type="checkbox" :value="skill.id" class="rounded border-gray-300" />
                        {{ skill.name }}
                    </label>
                </div>
            </fieldset>

            <fieldset class="space-y-2">
                <legend class="text-sm font-medium text-gray-700">Education</legend>
                <div v-for="(row, i) in form.educations" :key="i" class="grid gap-2 rounded-md border border-gray-200 p-3 sm:grid-cols-2">
                    <input v-model="row.institution" aria-label="Institution" placeholder="Institution" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    <input v-model="row.degree" aria-label="Degree" placeholder="Degree" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    <input v-model="row.start_year" type="number" aria-label="Start year" placeholder="Start year" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    <input v-model="row.end_year" type="number" aria-label="End year" placeholder="End year" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    <button type="button" class="justify-self-start text-sm text-red-700 underline" @click="form.educations.splice(i, 1)">Remove</button>
                </div>
                <SecondaryButton @click="addEducation">Add education</SecondaryButton>
            </fieldset>

            <fieldset class="space-y-2">
                <legend class="text-sm font-medium text-gray-700">Experience</legend>
                <div v-for="(row, i) in form.experiences" :key="i" class="grid gap-2 rounded-md border border-gray-200 p-3 sm:grid-cols-2">
                    <input v-model="row.company_name" aria-label="Company" placeholder="Company" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    <input v-model="row.title" aria-label="Job title" placeholder="Job title" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    <label class="text-sm">Start date <input v-model="row.start_date" type="date" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" /></label>
                    <label class="text-sm">End date <input v-model="row.end_date" type="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" /></label>
                    <button type="button" class="justify-self-start text-sm text-red-700 underline" @click="form.experiences.splice(i, 1)">Remove</button>
                </div>
                <SecondaryButton @click="addExperience">Add experience</SecondaryButton>
            </fieldset>

            <PrimaryButton :disabled="form.processing">{{ form.processing ? 'Saving…' : 'Save profile' }}</PrimaryButton>
        </form>
    </PageShell>
</template>

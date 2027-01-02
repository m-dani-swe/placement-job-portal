<script setup>
import FormField from '@/Components/FormField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ company: { type: Object, default: null } });

const form = useForm({
    name: props.company?.name ?? '',
    industry: props.company?.industry ?? '',
    city: props.company?.city ?? '',
    website: props.company?.website ?? '',
});

const save = () =>
    props.company
        ? form.patch(route('companies.update', props.company.id), { preserveScroll: true })
        : form.post(route('companies.store'), { preserveScroll: true });
</script>

<template>
    <form class="max-w-2xl space-y-4 rounded-lg bg-white p-4 shadow-sm" @submit.prevent="save">
        <h2 class="font-semibold text-gray-800">
            {{ company ? company.name : 'Create your company' }}
            <span v-if="company" class="ml-2 text-sm font-normal text-gray-500">{{ company.verification_status }}</span>
        </h2>
        <FormField label="Company name" :error="form.errors.name">
            <input v-model="form.name" type="text" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
        </FormField>
        <FormField label="Industry" :error="form.errors.industry">
            <input v-model="form.industry" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
        </FormField>
        <FormField label="City" :error="form.errors.city">
            <input v-model="form.city" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
        </FormField>
        <FormField label="Website" :error="form.errors.website">
            <input v-model="form.website" type="url" placeholder="https://example.com" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
        </FormField>
        <PrimaryButton :disabled="form.processing">{{ form.processing ? 'Saving…' : 'Save company' }}</PrimaryButton>
    </form>
</template>

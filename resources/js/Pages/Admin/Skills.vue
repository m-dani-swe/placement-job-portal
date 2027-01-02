<script setup>
import FormField from '@/Components/FormField.vue';
import PageShell from '@/Components/PageShell.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { router, useForm } from '@inertiajs/vue3';

defineProps({ skills: { type: Array, required: true } });

const form = useForm({ name: '' });
const add = () => form.post(route('admin.skills.store'), { preserveScroll: true, onSuccess: () => form.reset() });
const remove = (skill) =>
    window.confirm(`Remove ${skill.name}? It is also removed from profiles and opportunities.`) &&
    router.delete(route('admin.skills.destroy', skill.id), { preserveScroll: true });
</script>

<template>
    <PageShell title="Skills">
        <form class="flex max-w-md items-end gap-2" @submit.prevent="add">
            <FormField label="New skill" :error="form.errors.name" class="flex-1">
                <input v-model="form.name" type="text" required maxlength="100" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
            </FormField>
            <PrimaryButton :disabled="form.processing">Add</PrimaryButton>
        </form>
        <ul class="flex flex-wrap gap-2">
            <li v-for="skill in skills" :key="skill.id" class="flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm shadow-sm">
                {{ skill.name }}
                <button type="button" class="text-red-700" :aria-label="`Remove ${skill.name}`" @click="remove(skill)">&#10005;</button>
            </li>
        </ul>
    </PageShell>
</template>

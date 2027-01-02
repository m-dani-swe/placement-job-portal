<script setup>
import CompanyForm from '@/Components/CompanyForm.vue';
import PageShell from '@/Components/PageShell.vue';

defineProps({ companies: { type: Array, required: true } });
</script>

<template>
    <PageShell title="Company">
        <CompanyForm v-for="company in companies" :key="company.id" :company="company" />
        <CompanyForm v-if="!companies.length" />
    </PageShell>
</template>

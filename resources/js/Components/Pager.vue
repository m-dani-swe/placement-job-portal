<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ page: { type: Object, required: true } });
</script>

<template>
    <nav v-if="page.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
        <Link v-if="page.prev_page_url" :href="page.prev_page_url" class="underline">Previous</Link>
        <span v-else />
        <span>Page {{ page.current_page }} of {{ page.last_page }}</span>
        <Link v-if="page.next_page_url" :href="page.next_page_url" class="underline">Next</Link>
        <span v-else />
    </nav>
</template>

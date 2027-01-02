<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageShell from '@/Components/PageShell.vue';
import Pager from '@/Components/Pager.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { router } from '@inertiajs/vue3';

defineProps({ notifications: { type: Object, required: true } });

const markRead = () => router.patch(route('notifications.read'), {}, { preserveScroll: true });
</script>

<template>
    <PageShell title="Notifications">
        <template #action>
            <SecondaryButton v-if="$page.props.unreadNotifications" @click="markRead">Mark all as read</SecondaryButton>
        </template>

        <EmptyState v-if="!notifications.data.length" title="No notifications">Updates to your applications appear here.</EmptyState>
        <ul class="space-y-3">
            <li v-for="item in notifications.data" :key="item.id" class="rounded-lg bg-white p-4 text-sm shadow-sm" :class="{ 'border-l-4 border-indigo-500': !item.read }">
                <p class="break-words text-gray-900">
                    Your application for <strong>{{ item.opportunity }}</strong> moved from {{ item.from }} to {{ item.to }}.
                </p>
                <p class="mt-1 text-gray-500">{{ item.date }}<span v-if="!item.read"> · New</span></p>
            </li>
        </ul>
        <Pager :page="notifications" />
    </PageShell>
</template>

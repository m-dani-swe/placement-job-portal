<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const user = computed(() => usePage().props.auth.user);

const links = computed(() => [
    { name: 'dashboard', label: 'Dashboard' },
    { name: 'opportunities.index', label: 'Opportunities' },
    ...(user.value.role === 'candidate' ? [{ name: 'applications.index', label: 'My applications' }, { name: 'candidate.profile.edit', label: 'My profile' }] : []),
    ...(user.value.role === 'employer' ? [
              { name: 'opportunities.mine', label: 'My opportunities' },
              { name: 'opportunities.create', label: 'Post opportunity' },
              { name: 'companies.index', label: 'Company' },
              { name: 'candidates.index', label: 'Find candidates' },
          ]
        : []),
    ...(user.value.role === 'admin' ? [{ name: 'admin.skills.index', label: 'Skills' }, { name: 'admin.logs', label: 'Activity log' }] : []),
    { name: 'notifications.index', label: 'Notifications', badge: usePage().props.unreadNotifications },
    { name: 'profile.edit', label: 'Account' },
]);
</script>

<template>
    <div class="flex h-full flex-col overflow-y-auto p-4">
        <Link :href="route('dashboard')" aria-label="Dashboard" class="mb-6 block px-2">
            <ApplicationLogo class="h-9 w-auto fill-current text-gray-800" />
        </Link>

        <nav class="space-y-1" aria-label="Main">
            <Link
                v-for="link in links"
                :key="link.name"
                :href="route(link.name)"
                :aria-current="route().current(link.name) ? 'page' : undefined"
                class="block rounded-md px-3 py-2 text-sm font-medium"
                :class="route().current(link.name) ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-50'"
            >
                {{ link.label }}
                <span v-if="link.badge" class="ml-2 rounded-full bg-indigo-600 px-2 text-xs text-white">{{ link.badge }}</span>
            </Link>
        </nav>

        <div class="mt-auto border-t border-gray-200 px-2 pt-4">
            <p class="truncate text-sm font-medium text-gray-900">{{ user.name }}</p>
            <span class="mt-1 inline-block rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium capitalize text-indigo-800">
                {{ user.role }}
            </span>
            <Link :href="route('logout')" method="post" as="button" class="mt-3 block text-sm text-gray-600 underline">
                Log out
            </Link>
        </div>
    </div>
</template>

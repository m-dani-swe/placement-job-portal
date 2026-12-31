<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import FlashBanner from '@/Components/FlashBanner.vue';
import SidebarNav from '@/Components/SidebarNav.vue';
import { router } from '@inertiajs/vue3';
import { nextTick, onMounted, onUnmounted, ref } from 'vue';

const open = ref(false);
const closeButton = ref(null);
const menuButton = ref(null);

const openDrawer = () => {
    open.value = true;
    nextTick(() => closeButton.value.focus());
};
const closeDrawer = () => {
    open.value = false;
    nextTick(() => menuButton.value?.focus());
};
const onKey = (event) => event.key === 'Escape' && open.value && closeDrawer();

let stopListening;
onMounted(() => {
    window.addEventListener('keydown', onKey);
    stopListening = router.on('navigate', () => (open.value = false));
});
onUnmounted(() => {
    window.removeEventListener('keydown', onKey);
    stopListening?.();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <aside class="fixed inset-y-0 left-0 hidden w-64 flex-col border-r border-gray-200 bg-white lg:flex">
            <SidebarNav />
        </aside>

        <div v-if="open" class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
            <div class="absolute inset-0 bg-gray-900/50" @click="closeDrawer" />
            <div class="relative flex h-full w-72 max-w-[85%] flex-col bg-white shadow-xl">
                <button ref="closeButton" type="button" class="absolute right-2 top-3 rounded-md p-2 text-gray-500" aria-label="Close menu" @click="closeDrawer">
                    &#10005;
                </button>
                <SidebarNav />
            </div>
        </div>

        <div class="lg:pl-64">
            <div class="flex h-14 items-center justify-between border-b border-gray-200 bg-white px-4 lg:hidden">
                <button ref="menuButton" type="button" class="-ml-2 rounded-md p-2 text-gray-600" aria-label="Open menu" :aria-expanded="open" @click="openDrawer">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <ApplicationLogo class="h-8 w-auto fill-current text-gray-800" />
                <span class="w-8" />
            </div>

            <header v-if="$slots.header" class="bg-white shadow-sm">
                <div class="mx-auto max-w-6xl px-4 py-5 sm:px-6">
                    <slot name="header" />
                </div>
            </header>

            <main>
                <FlashBanner />
                <slot />
            </main>
        </div>
    </div>
</template>

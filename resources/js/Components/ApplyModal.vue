<script setup>
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';

const MAX_BYTES = 2 * 1024 * 1024;

const props = defineProps({
    show: { type: Boolean, required: true },
    opportunityId: { type: Number, required: true },
    title: { type: String, required: true },
});
const emit = defineEmits(['close']);

const form = useForm({ cover_note: '', resume: null });

const pickResume = (event) => {
    const file = event.target.files[0] ?? null;
    let error = '';

    if (file && !file.name.toLowerCase().endsWith('.pdf')) error = 'The resume must be a PDF file.';
    else if (file && file.size > MAX_BYTES) error = 'The resume must be 2 MB or smaller.';

    form.clearErrors('resume');
    form.resume = error ? null : file;

    if (error) {
        form.setError('resume', error);
        event.target.value = '';
    }
};

const close = () => {
    if (form.processing) return;
    form.reset();
    form.clearErrors();
    emit('close');
};

const submit = () =>
    form.post(route('opportunities.apply', props.opportunityId), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <form class="space-y-4 p-5" aria-labelledby="apply-title" @submit.prevent="submit">
            <h2 id="apply-title" class="text-lg font-semibold text-gray-900">Apply for {{ title }}</h2>

            <div>
                <label for="cover_note" class="text-sm font-medium text-gray-700">Cover letter (optional)</label>
                <textarea id="cover_note" v-model="form.cover_note" rows="6" maxlength="5000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                <p class="text-right text-xs text-gray-500">{{ form.cover_note.length }}/5000</p>
                <InputError :message="form.errors.cover_note" />
            </div>

            <div>
                <label for="resume" class="text-sm font-medium text-gray-700">Resume (optional, PDF, up to 2 MB)</label>
                <input id="resume" type="file" accept="application/pdf,.pdf" class="mt-1 block w-full text-sm" @change="pickResume" />
                <InputError class="mt-1" :message="form.errors.resume" />
            </div>

            <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="w-full" />

            <div class="flex justify-end gap-3">
                <SecondaryButton :disabled="form.processing" @click="close">Cancel</SecondaryButton>
                <PrimaryButton :disabled="form.processing" :class="{ 'opacity-50': form.processing }">
                    {{ form.processing ? 'Sending…' : 'Send application' }}
                </PrimaryButton>
            </div>
        </form>
    </Modal>
</template>

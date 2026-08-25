<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';
import { ref } from 'vue';
import { emailResults } from '@/actions/App/Http/Controllers/ToolUsageController';
import InputError from '@/components/InputError.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';

const props = defineProps<{
    /** Null until the run has been recorded; the offer stays hidden until then. */
    token: string | null;
    label: string;
}>();

const open = ref(false);

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    company: '',
});

const submit = () => {
    if (!props.token) {
        return;
    }

    form.post(emailResults.url(props.token), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            open.value = false;
        },
    });
};
</script>

<template>
    <div v-if="token" class="mt-6 border-t border-[#eceee6] pt-6">
        <button
            v-if="!open && !form.recentlySuccessful"
            type="button"
            class="inline-flex items-center gap-2 text-sm font-bold text-[#7bc043] transition hover:text-[#69a935]"
            @click="open = true"
        >
            <Mail class="h-4 w-4" />
            {{ label }}
        </button>

        <p
            v-else-if="form.recentlySuccessful"
            class="rounded-lg border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-3 text-sm font-bold text-[#0b2545]"
            role="status"
        >
            Your results are on their way. Check your email for a copy.
        </p>

        <form v-else class="space-y-4" novalidate @submit.prevent="submit">
            <p class="text-sm font-bold text-[#0b2545]">{{ label }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tr-first-name" :class="publicLabelClass">
                        First Name*
                    </label>
                    <input
                        id="tr-first-name"
                        v-model="form.first_name"
                        type="text"
                        autocomplete="given-name"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.first_name"
                    />
                </div>
                <div>
                    <label for="tr-last-name" :class="publicLabelClass">
                        Last Name*
                    </label>
                    <input
                        id="tr-last-name"
                        v-model="form.last_name"
                        type="text"
                        autocomplete="family-name"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.last_name" />
                </div>
                <div>
                    <label for="tr-email" :class="publicLabelClass">
                        Work Email*
                    </label>
                    <input
                        id="tr-email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>
                <div>
                    <label for="tr-company" :class="publicLabelClass">
                        Company Name
                    </label>
                    <input
                        id="tr-company"
                        v-model="form.company"
                        type="text"
                        autocomplete="organization"
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.company" />
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ form.processing ? 'Sending…' : 'Send My Results' }}
                    <Mail class="h-4 w-4" />
                </button>
                <button
                    type="button"
                    class="text-sm font-bold text-[#7d8a9a] transition hover:text-[#0b2545]"
                    @click="open = false"
                >
                    Cancel
                </button>
            </div>
            <p class="text-xs leading-6 text-[#7d8a9a]">
                We will send your results and may contact you about them. We
                respect your privacy and will not sell your information.
            </p>
        </form>
    </div>
</template>

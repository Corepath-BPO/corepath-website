<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ClipboardCheck, Download } from 'lucide-vue-next';
import { store as storeChecklist } from '@/actions/App/Http/Controllers/ArticleChecklistController';
import InputError from '@/components/InputError.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';

export type ArticleChecklistData = {
    key: string;
    title: string;
    summary: string;
    /** False while the file has not been added; the email says so. */
    available: boolean;
};

const props = defineProps<{
    checklist: ArticleChecklistData;
    /** The article the offer sits inside — the lead is recorded against it. */
    postSlug: string;
}>();

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    company: '',
    tool_tokens: [] as string[],
});

const submit = () => {
    // Carries whatever the reader ran before this, the same way every other
    // public form does, so the lead arrives with their score attached.
    form.tool_tokens = toolTokens();

    form.submit(storeChecklist(props.postSlug), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <aside
        class="my-12 overflow-hidden rounded-2xl border border-[#7bc043]/40 bg-[#f8faf6]"
    >
        <div class="grid gap-0 md:grid-cols-[1fr_1fr]">
            <div class="p-7 lg:p-9">
                <span
                    class="inline-flex items-center gap-2 rounded-full bg-[#7bc043]/15 px-3 py-1 text-[11px] font-bold tracking-wider text-[#4a7a1f] uppercase"
                >
                    <ClipboardCheck class="h-3.5 w-3.5" />
                    Free checklist
                </span>
                <h2
                    class="mt-4 text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
                >
                    {{ checklist.title }}
                </h2>
                <p class="mt-3 text-sm leading-7 text-[#4b6074]">
                    {{ checklist.summary }}
                </p>
            </div>

            <div
                class="border-t border-[#e3ead9] bg-white p-7 md:border-t-0 md:border-l lg:p-9"
            >
                <form class="space-y-4" novalidate @submit.prevent="submit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                :for="`cl-first-${checklist.key}`"
                                :class="publicLabelClass"
                            >
                                First Name*
                            </label>
                            <input
                                :id="`cl-first-${checklist.key}`"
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
                            <label
                                :for="`cl-last-${checklist.key}`"
                                :class="publicLabelClass"
                            >
                                Last Name*
                            </label>
                            <input
                                :id="`cl-last-${checklist.key}`"
                                v-model="form.last_name"
                                type="text"
                                autocomplete="family-name"
                                required
                                :class="publicFieldClass"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.last_name"
                            />
                        </div>
                    </div>

                    <div>
                        <label
                            :for="`cl-email-${checklist.key}`"
                            :class="publicLabelClass"
                        >
                            Work Email*
                        </label>
                        <input
                            :id="`cl-email-${checklist.key}`"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            :class="publicFieldClass"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <label
                            :for="`cl-company-${checklist.key}`"
                            :class="publicLabelClass"
                        >
                            Company
                        </label>
                        <input
                            :id="`cl-company-${checklist.key}`"
                            v-model="form.company"
                            type="text"
                            autocomplete="organization"
                            :class="publicFieldClass"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.company"
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#7bc043] px-6 py-3 text-sm font-bold tracking-wide text-white uppercase transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <Download class="h-4 w-4" />
                        {{
                            form.processing
                                ? 'Sending…'
                                : 'Send me the checklist'
                        }}
                    </button>

                    <p class="text-xs leading-5 text-[#7d8a9a]">
                        We email it straight over. No newsletter, and we will
                        not pass your details to anyone.
                    </p>
                </form>
            </div>
        </div>
    </aside>
</template>

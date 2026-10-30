<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import { store as storeLead } from '@/actions/App/Http/Controllers/TradeShowController';
import InputError from '@/components/InputError.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';

const props = defineProps<{
    heading: string;
    text: string;
    submitLabel: string;
    /** The ways to meet still on offer: no booth once the show has closed. */
    meetingOptions: Choice[];
    /** The roles named on the page, offered as a pick-list. */
    roles: string[];
}>();

/**
 * Short on purpose: it is filled in on a phone at the booth, or by somebody
 * who walked past one.
 */
const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    company: '',
    position_wanted: '',
    meeting: props.meetingOptions[0]?.value ?? '',
    message: '',
    tool_tokens: [] as string[],
});

const submit = () => {
    form.tool_tokens = toolTokens();

    form.submit(storeLead(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <div class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-10">
        <h2
            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
        >
            {{ heading }}
        </h2>
        <p class="mt-3 max-w-2xl text-sm leading-7 text-[#4b6074]">
            {{ text }}
        </p>

        <form class="mt-8 space-y-5" novalidate @submit.prevent="submit">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="ts-first-name" :class="publicLabelClass">
                        First Name*
                    </label>
                    <input
                        id="ts-first-name"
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
                    <label for="ts-last-name" :class="publicLabelClass">
                        Last Name*
                    </label>
                    <input
                        id="ts-last-name"
                        v-model="form.last_name"
                        type="text"
                        autocomplete="family-name"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.last_name" />
                </div>
                <div>
                    <label for="ts-email" :class="publicLabelClass">
                        Work Email*
                    </label>
                    <input
                        id="ts-email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        placeholder="you@company.com"
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>
                <div>
                    <label for="ts-phone" :class="publicLabelClass">
                        Phone Number
                    </label>
                    <input
                        id="ts-phone"
                        v-model="form.phone"
                        type="tel"
                        autocomplete="tel"
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>
                <div>
                    <label for="ts-company" :class="publicLabelClass">
                        Company Name*
                    </label>
                    <input
                        id="ts-company"
                        v-model="form.company"
                        type="text"
                        autocomplete="organization"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.company" />
                </div>
                <div>
                    <label for="ts-role" :class="publicLabelClass">
                        Role You Need
                    </label>
                    <select
                        id="ts-role"
                        v-model="form.position_wanted"
                        :class="publicFieldClass"
                    >
                        <option value="">Not sure yet</option>
                        <option v-for="role in roles" :key="role" :value="role">
                            {{ role }}
                        </option>
                    </select>
                    <InputError
                        class="mt-2"
                        :message="form.errors.position_wanted"
                    />
                </div>
            </div>

            <div>
                <label for="ts-meeting" :class="publicLabelClass">
                    How Would You Like to Meet?*
                </label>
                <select
                    id="ts-meeting"
                    v-model="form.meeting"
                    required
                    :class="publicFieldClass"
                >
                    <option
                        v-for="option in meetingOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError class="mt-2" :message="form.errors.meeting" />
            </div>

            <div>
                <label for="ts-message" :class="publicLabelClass">
                    What Is Piling Up in Your Office?
                </label>
                <textarea
                    id="ts-message"
                    v-model="form.message"
                    rows="4"
                    placeholder="Takeoffs for new plans, POs, warranty calls…"
                    :class="publicFieldClass"
                ></textarea>
                <InputError class="mt-2" :message="form.errors.message" />
            </div>

            <div class="space-y-4 border-t border-[#eceee6] pt-6">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                >
                    {{ form.processing ? 'Sending…' : submitLabel }}
                    <Send
                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                    />
                </button>
                <p class="text-xs leading-6 text-[#7d8a9a]">
                    By submitting this form, you agree that CorePathBPO may
                    contact you regarding your inquiry. We respect your privacy
                    and will not sell your information.
                </p>
            </div>
        </form>
    </div>
</template>

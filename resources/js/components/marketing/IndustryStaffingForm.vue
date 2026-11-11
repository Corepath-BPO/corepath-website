<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import { watch } from 'vue';
import { store as storeEnquiry } from '@/actions/App/Http/Controllers/IndustryStaffingController';
import InputError from '@/components/InputError.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';

const props = defineProps<{
    industries: Choice[];
    /** The vertical this page is about, preselected so nobody has to pick it. */
    defaultIndustry: string;
    heading: string;
    text: string;
    submitLabel: string;
    confirmation: string;
    /**
     * A position chosen elsewhere on the page, e.g. by a "Hire an Offshore
     * CAD Drafter" button. Fills the field only while it is still empty, so
     * nothing the visitor typed is overwritten.
     */
    presetPosition?: string | null;
}>();

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    company: '',
    company_website: '',
    industry: props.defaultIndustry,
    position_wanted: '',
    headcount_wanted: '',
    required_systems: '',
    preferred_schedule: '',
    target_start_date: '',
    message: '',
    tool_tokens: [] as string[],
});

watch(
    () => props.presetPosition,
    (position) => {
        if (position && form.position_wanted.trim() === '') {
            form.position_wanted = position;
        }
    },
    // The pop-up mounts the form after the position was chosen.
    { immediate: true },
);

const submit = () => {
    form.tool_tokens = toolTokens();

    form.submit(storeEnquiry(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.industry = props.defaultIndustry;
        },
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
                    <label for="is-first-name" :class="publicLabelClass">
                        First Name*
                    </label>
                    <input
                        id="is-first-name"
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
                    <label for="is-last-name" :class="publicLabelClass">
                        Last Name*
                    </label>
                    <input
                        id="is-last-name"
                        v-model="form.last_name"
                        type="text"
                        autocomplete="family-name"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.last_name" />
                </div>
                <div>
                    <label for="is-email" :class="publicLabelClass">
                        Work Email*
                    </label>
                    <input
                        id="is-email"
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
                    <label for="is-phone" :class="publicLabelClass">
                        Phone Number
                    </label>
                    <input
                        id="is-phone"
                        v-model="form.phone"
                        type="tel"
                        autocomplete="tel"
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>
                <div>
                    <label for="is-company" :class="publicLabelClass">
                        Company Name*
                    </label>
                    <input
                        id="is-company"
                        v-model="form.company"
                        type="text"
                        autocomplete="organization"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.company" />
                </div>
                <div>
                    <label for="is-website" :class="publicLabelClass">
                        Company Website
                    </label>
                    <input
                        id="is-website"
                        v-model="form.company_website"
                        type="text"
                        inputmode="url"
                        placeholder="company.com"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.company_website"
                    />
                </div>
                <div>
                    <label for="is-industry" :class="publicLabelClass">
                        Industry*
                    </label>
                    <select
                        id="is-industry"
                        v-model="form.industry"
                        required
                        :class="publicFieldClass"
                    >
                        <option value="" disabled>Select your industry</option>
                        <option
                            v-for="option in industries"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.industry" />
                </div>
                <div>
                    <label for="is-role" :class="publicLabelClass">
                        Role Needed*
                    </label>
                    <input
                        id="is-role"
                        v-model="form.position_wanted"
                        type="text"
                        required
                        placeholder="Leasing coordinator, estimator, dispatcher…"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.position_wanted"
                    />
                </div>
                <div>
                    <label for="is-headcount" :class="publicLabelClass">
                        Number of Employees Needed
                    </label>
                    <input
                        id="is-headcount"
                        v-model="form.headcount_wanted"
                        type="number"
                        min="1"
                        inputmode="numeric"
                        placeholder="1"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.headcount_wanted"
                    />
                </div>
                <div>
                    <label for="is-schedule" :class="publicLabelClass">
                        Preferred Work Schedule
                    </label>
                    <input
                        id="is-schedule"
                        v-model="form.preferred_schedule"
                        type="text"
                        placeholder="8am–5pm CST, Monday to Friday"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.preferred_schedule"
                    />
                </div>
                <div>
                    <label for="is-start" :class="publicLabelClass">
                        Target Start Date
                    </label>
                    <input
                        id="is-start"
                        v-model="form.target_start_date"
                        type="date"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.target_start_date"
                    />
                </div>
            </div>

            <div>
                <label for="is-systems" :class="publicLabelClass">
                    Required Systems or Software
                </label>
                <textarea
                    id="is-systems"
                    v-model="form.required_systems"
                    rows="2"
                    placeholder="AppFolio, Procore, ServiceTitan, QuickBooks…"
                    :class="[publicFieldClass, 'resize-none']"
                ></textarea>
                <InputError
                    class="mt-2"
                    :message="form.errors.required_systems"
                />
            </div>

            <div>
                <label for="is-message" :class="publicLabelClass">
                    Additional Information
                </label>
                <textarea
                    id="is-message"
                    v-model="form.message"
                    rows="4"
                    placeholder="The workload you want covered, and anything that would make or break the role."
                    :class="[publicFieldClass, 'resize-none']"
                ></textarea>
                <InputError class="mt-2" :message="form.errors.message" />
            </div>

            <div
                v-if="form.recentlySuccessful"
                class="rounded-lg border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-3 text-sm font-bold text-[#0b2545]"
                role="status"
            >
                {{ confirmation }}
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

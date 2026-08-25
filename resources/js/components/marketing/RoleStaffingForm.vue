<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import { ref } from 'vue';
import { store as storeRoleEnquiry } from '@/actions/App/Http/Controllers/RoleStaffingController';
import InputError from '@/components/InputError.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';

const props = defineProps<{
    industries: Choice[];
    /** Offered only where the answer changes the quote. */
    engagementTypes?: Choice[];
    /** The vertical this role usually sits in, preselected as a starting point. */
    defaultIndustry: string;
    /** The role the page is about, so nobody retypes the page title. */
    defaultPosition: string;
    heading: string;
    text: string;
    submitLabel: string;
    consent: string;
    confirmation: string;
}>();

const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    company: '',
    company_website: '',
    industry: props.defaultIndustry,
    position_wanted: props.defaultPosition,
    headcount_wanted: '',
    engagement_type: '',
    years_experience: '',
    required_skills: '',
    required_systems: '',
    preferred_schedule: '',
    target_start_date: '',
    budget_note: '',
    message: '',
    attachment: null as File | null,
    tool_tokens: [] as string[],
});

const onFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;

    form.attachment = target.files?.[0] ?? null;
};

const submit = () => {
    form.tool_tokens = toolTokens();

    form.submit(storeRoleEnquiry(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.industry = props.defaultIndustry;
            form.position_wanted = props.defaultPosition;

            if (fileInput.value) {
                fileInput.value.value = '';
            }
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
                    <label for="rs-first-name" :class="publicLabelClass">
                        First Name*
                    </label>
                    <input
                        id="rs-first-name"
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
                    <label for="rs-last-name" :class="publicLabelClass">
                        Last Name*
                    </label>
                    <input
                        id="rs-last-name"
                        v-model="form.last_name"
                        type="text"
                        autocomplete="family-name"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.last_name" />
                </div>
                <div>
                    <label for="rs-email" :class="publicLabelClass">
                        Work Email*
                    </label>
                    <input
                        id="rs-email"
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
                    <label for="rs-phone" :class="publicLabelClass">
                        Phone Number
                    </label>
                    <input
                        id="rs-phone"
                        v-model="form.phone"
                        type="tel"
                        autocomplete="tel"
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>
                <div>
                    <label for="rs-company" :class="publicLabelClass">
                        Company Name*
                    </label>
                    <input
                        id="rs-company"
                        v-model="form.company"
                        type="text"
                        autocomplete="organization"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.company" />
                </div>
                <div>
                    <label for="rs-website" :class="publicLabelClass">
                        Company Website
                    </label>
                    <input
                        id="rs-website"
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
                    <label for="rs-industry" :class="publicLabelClass">
                        Industry*
                    </label>
                    <select
                        id="rs-industry"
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
                    <label for="rs-position" :class="publicLabelClass">
                        Position Needed*
                    </label>
                    <input
                        id="rs-position"
                        v-model="form.position_wanted"
                        type="text"
                        required
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.position_wanted"
                    />
                </div>
                <div>
                    <label for="rs-headcount" :class="publicLabelClass">
                        Number of Employees Needed
                    </label>
                    <input
                        id="rs-headcount"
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
                <div v-if="engagementTypes?.length">
                    <label for="rs-engagement" :class="publicLabelClass">
                        Full-Time or Part-Time
                    </label>
                    <select
                        id="rs-engagement"
                        v-model="form.engagement_type"
                        :class="publicFieldClass"
                    >
                        <option value="">No preference</option>
                        <option
                            v-for="option in engagementTypes"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError
                        class="mt-2"
                        :message="form.errors.engagement_type"
                    />
                </div>
                <div>
                    <label for="rs-experience" :class="publicLabelClass">
                        Required Years of Experience
                    </label>
                    <input
                        id="rs-experience"
                        v-model="form.years_experience"
                        type="number"
                        min="0"
                        max="60"
                        inputmode="numeric"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.years_experience"
                    />
                </div>
                <div>
                    <label for="rs-schedule" :class="publicLabelClass">
                        Preferred Work Schedule
                    </label>
                    <input
                        id="rs-schedule"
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
                    <label for="rs-start" :class="publicLabelClass">
                        Target Start Date
                    </label>
                    <input
                        id="rs-start"
                        v-model="form.target_start_date"
                        type="date"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.target_start_date"
                    />
                </div>
                <div class="sm:col-span-2">
                    <label for="rs-budget" :class="publicLabelClass">
                        Estimated Budget
                    </label>
                    <input
                        id="rs-budget"
                        v-model="form.budget_note"
                        type="text"
                        placeholder="$10–$13 per hour, or a monthly figure"
                        :class="publicFieldClass"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.budget_note"
                    />
                </div>
            </div>

            <div>
                <label for="rs-skills" :class="publicLabelClass">
                    Required Skills
                </label>
                <textarea
                    id="rs-skills"
                    v-model="form.required_skills"
                    rows="3"
                    :class="[publicFieldClass, 'resize-none']"
                ></textarea>
                <InputError
                    class="mt-2"
                    :message="form.errors.required_skills"
                />
            </div>

            <div>
                <label for="rs-systems" :class="publicLabelClass">
                    Required Systems or Software
                </label>
                <textarea
                    id="rs-systems"
                    v-model="form.required_systems"
                    rows="2"
                    :class="[publicFieldClass, 'resize-none']"
                ></textarea>
                <InputError
                    class="mt-2"
                    :message="form.errors.required_systems"
                />
            </div>

            <div>
                <label for="rs-message" :class="publicLabelClass">
                    Additional Responsibilities
                </label>
                <textarea
                    id="rs-message"
                    v-model="form.message"
                    rows="4"
                    :class="[publicFieldClass, 'resize-none']"
                ></textarea>
                <InputError class="mt-2" :message="form.errors.message" />
            </div>

            <div>
                <label for="rs-attachment" :class="publicLabelClass">
                    Upload a Job Description
                </label>
                <input
                    id="rs-attachment"
                    ref="fileInput"
                    type="file"
                    accept=".pdf,.doc,.docx"
                    class="mt-2 block w-full cursor-pointer rounded-lg border border-[#eceee6] bg-white text-sm text-[#4b6074] file:mr-4 file:cursor-pointer file:border-0 file:bg-[#f5f7f9] file:px-4 file:py-3 file:text-sm file:font-bold file:text-[#0b2545]"
                    @change="onFileChange"
                />
                <p class="mt-2 text-xs text-[#7d8a9a]">
                    PDF or Word, up to 5 MB.
                </p>
                <InputError class="mt-2" :message="form.errors.attachment" />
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
                <p class="text-xs leading-6 text-[#7d8a9a]">{{ consent }}</p>
            </div>
        </form>
    </div>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import { ref } from 'vue';
import { store as storeProfiles } from '@/actions/App/Http/Controllers/SampleProfileController';
import InputError from '@/components/InputError.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';

defineProps<{ industries: Choice[] }>();

const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    company: '',
    company_website: '',
    industry: '',
    position_wanted: '',
    headcount_wanted: '',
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

    form.submit(storeProfiles(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();

            // Resetting the form clears the model but not the file input's own
            // value, which would keep showing a file that is no longer attached.
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
};
</script>

<template>
    <div class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-9">
        <h3
            class="text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
        >
            See the Talent Available for Your Role
        </h3>
        <p class="mt-3 max-w-2xl text-sm leading-7 text-[#4b6074]">
            Tell us what position you are considering, and we’ll provide
            representative candidate profiles that illustrate the experience and
            skills available for that type of role.
        </p>

        <form class="mt-7 space-y-8" novalidate @submit.prevent="submit">
            <fieldset class="space-y-5">
                <legend
                    class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                >
                    About you
                </legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="sp-first-name" :class="publicLabelClass">
                            First Name*
                        </label>
                        <input
                            id="sp-first-name"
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
                        <label for="sp-last-name" :class="publicLabelClass">
                            Last Name*
                        </label>
                        <input
                            id="sp-last-name"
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
                    <div>
                        <label for="sp-email" :class="publicLabelClass">
                            Work Email*
                        </label>
                        <input
                            id="sp-email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            :class="publicFieldClass"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>
                    <div>
                        <label for="sp-phone" :class="publicLabelClass">
                            Phone Number
                        </label>
                        <input
                            id="sp-phone"
                            v-model="form.phone"
                            type="tel"
                            autocomplete="tel"
                            :class="publicFieldClass"
                        />
                        <InputError class="mt-2" :message="form.errors.phone" />
                    </div>
                    <div>
                        <label for="sp-company" :class="publicLabelClass">
                            Company Name*
                        </label>
                        <input
                            id="sp-company"
                            v-model="form.company"
                            type="text"
                            autocomplete="organization"
                            required
                            :class="publicFieldClass"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.company"
                        />
                    </div>
                    <div>
                        <label for="sp-website" :class="publicLabelClass">
                            Company Website
                        </label>
                        <input
                            id="sp-website"
                            v-model="form.company_website"
                            type="text"
                            inputmode="url"
                            :class="publicFieldClass"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.company_website"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="sp-industry" :class="publicLabelClass">
                            Industry*
                        </label>
                        <select
                            id="sp-industry"
                            v-model="form.industry"
                            required
                            :class="publicFieldClass"
                        >
                            <option value="" disabled>
                                Select your industry
                            </option>
                            <option
                                v-for="industry in industries"
                                :key="industry.value"
                                :value="industry.value"
                            >
                                {{ industry.label }}
                            </option>
                        </select>
                        <InputError
                            class="mt-2"
                            :message="form.errors.industry"
                        />
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-5">
                <legend
                    class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                >
                    The role
                </legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="sp-position" :class="publicLabelClass">
                            Position Title*
                        </label>
                        <input
                            id="sp-position"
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
                        <label for="sp-headcount" :class="publicLabelClass">
                            Number of Employees Needed
                        </label>
                        <input
                            id="sp-headcount"
                            v-model="form.headcount_wanted"
                            type="number"
                            min="1"
                            inputmode="numeric"
                            :class="publicFieldClass"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.headcount_wanted"
                        />
                    </div>
                    <div>
                        <label for="sp-experience" :class="publicLabelClass">
                            Required Years of Experience
                        </label>
                        <input
                            id="sp-experience"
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
                        <label for="sp-schedule" :class="publicLabelClass">
                            Preferred Work Schedule
                        </label>
                        <input
                            id="sp-schedule"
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
                        <label for="sp-start" :class="publicLabelClass">
                            Target Start Date
                        </label>
                        <input
                            id="sp-start"
                            v-model="form.target_start_date"
                            type="date"
                            :class="publicFieldClass"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.target_start_date"
                        />
                    </div>
                    <div>
                        <label for="sp-budget" :class="publicLabelClass">
                            Estimated Budget or Hourly Rate
                        </label>
                        <input
                            id="sp-budget"
                            v-model="form.budget_note"
                            type="text"
                            placeholder="$10–$13 per hour"
                            :class="publicFieldClass"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.budget_note"
                        />
                    </div>
                </div>

                <div>
                    <label for="sp-skills" :class="publicLabelClass">
                        Required Skills*
                    </label>
                    <textarea
                        id="sp-skills"
                        v-model="form.required_skills"
                        rows="3"
                        required
                        placeholder="Quantity takeoffs, bid preparation, subcontractor coordination…"
                        :class="[publicFieldClass, 'resize-none']"
                    ></textarea>
                    <InputError
                        class="mt-2"
                        :message="form.errors.required_skills"
                    />
                </div>

                <div>
                    <label for="sp-systems" :class="publicLabelClass">
                        Required Systems or Software
                    </label>
                    <textarea
                        id="sp-systems"
                        v-model="form.required_systems"
                        rows="2"
                        placeholder="Procore, Bluebeam, QuickBooks, ServiceTitan…"
                        :class="[publicFieldClass, 'resize-none']"
                    ></textarea>
                    <InputError
                        class="mt-2"
                        :message="form.errors.required_systems"
                    />
                </div>

                <div>
                    <label for="sp-message" :class="publicLabelClass">
                        Additional Role Information
                    </label>
                    <textarea
                        id="sp-message"
                        v-model="form.message"
                        rows="4"
                        :class="[publicFieldClass, 'resize-none']"
                    ></textarea>
                    <InputError class="mt-2" :message="form.errors.message" />
                </div>

                <div>
                    <label for="sp-attachment" :class="publicLabelClass">
                        Resume or Job Description Upload
                    </label>
                    <input
                        id="sp-attachment"
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.doc,.docx"
                        class="mt-2 block w-full cursor-pointer rounded-lg border border-[#eceee6] bg-white text-sm text-[#4b6074] file:mr-4 file:cursor-pointer file:border-0 file:bg-[#f5f7f9] file:px-4 file:py-3 file:text-sm file:font-bold file:text-[#0b2545]"
                        @change="onFileChange"
                    />
                    <p class="mt-2 text-xs text-[#7d8a9a]">
                        PDF or Word, up to 5 MB.
                    </p>
                    <InputError
                        class="mt-2"
                        :message="form.errors.attachment"
                    />
                </div>
            </fieldset>

            <div
                v-if="form.recentlySuccessful"
                class="rounded-lg border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-3 text-sm font-bold text-[#0b2545]"
                role="status"
            >
                Thank you. We’ve received your request and will review the role
                requirements. A CorePathBPO representative will contact you
                within one business day to discuss the next step.
            </div>

            <div class="space-y-4 border-t border-[#eceee6] pt-6">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                >
                    {{
                        form.processing ? 'Sending…' : 'Request Sample Profiles'
                    }}
                    <Send
                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                    />
                </button>
                <p class="text-xs leading-6 text-[#7d8a9a]">
                    Sample profiles are provided for planning and evaluation
                    purposes. Candidate availability is subject to confirmation
                    when recruitment begins.
                </p>
            </div>
        </form>
    </div>
</template>

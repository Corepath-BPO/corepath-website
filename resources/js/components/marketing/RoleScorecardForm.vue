<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowRight, Check, Download } from 'lucide-vue-next';
import { computed } from 'vue';
import { store as storeScorecard } from '@/actions/App/Http/Controllers/RoleScorecardController';
import InputError from '@/components/InputError.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';
import { contact } from '@/routes';

const props = withDefaults(
    defineProps<{
        industries: Choice[];
        scorecardUrl?: string | null;
        consultationHref?: string;
    }>(),
    { scorecardUrl: null, consultationHref: '' },
);

const consultationLink = computed(
    () => props.consultationHref || `${contact.url()}#consultation`,
);

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    company: '',
    position_wanted: '',
    industry: '',
    tool_tokens: [] as string[],
});

const submit = () => {
    form.tool_tokens = toolTokens();

    form.submit(storeScorecard(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

/** What the completed scorecard captures, so a visitor knows what they are getting. */
const scorecardContents = [
    'Position title',
    'Department',
    'Direct supervisor',
    'Work schedule and time zone',
    'Role purpose',
    'Primary responsibilities',
    'Daily tasks',
    'Weekly tasks',
    'Monthly tasks',
    'Systems and software',
    'Required experience',
    'Required technical skills',
    'Communication expectations',
    'Expected turnaround times',
    'Quality standards',
    'Key performance indicators',
    'Decision-making authority',
    'Approval requirements',
    'Escalation procedures',
    'First 30-day priorities',
    'First 60-day expectations',
    'First 90-day success measures',
];
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-[1fr_1fr] lg:gap-8">
        <div class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-9">
            <h3
                class="text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
            >
                Define the Role Before You Hire
            </h3>
            <p class="mt-3 text-sm leading-7 text-[#4b6074]">
                Download our role scorecard to document responsibilities,
                systems, expected outputs, performance standards, decision
                limits, and escalation procedures.
            </p>

            <form class="mt-7 space-y-5" novalidate @submit.prevent="submit">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="sc-first-name" :class="publicLabelClass">
                            First Name*
                        </label>
                        <input
                            id="sc-first-name"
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
                        <label for="sc-last-name" :class="publicLabelClass">
                            Last Name*
                        </label>
                        <input
                            id="sc-last-name"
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
                        <label for="sc-email" :class="publicLabelClass">
                            Work Email*
                        </label>
                        <input
                            id="sc-email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            :class="publicFieldClass"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>
                    <div>
                        <label for="sc-company" :class="publicLabelClass">
                            Company Name*
                        </label>
                        <input
                            id="sc-company"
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
                        <label for="sc-position" :class="publicLabelClass">
                            Role You Are Planning to Hire*
                        </label>
                        <input
                            id="sc-position"
                            v-model="form.position_wanted"
                            type="text"
                            required
                            placeholder="Bookkeeper, dispatcher, estimator…"
                            :class="publicFieldClass"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.position_wanted"
                        />
                    </div>
                    <div>
                        <label for="sc-industry" :class="publicLabelClass">
                            Industry*
                        </label>
                        <select
                            id="sc-industry"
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

                <div
                    v-if="form.recentlySuccessful"
                    class="rounded-lg border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-3 text-sm font-bold text-[#0b2545]"
                    role="status"
                >
                    Your Offshore Role Scorecard is ready. Check your email for
                    the download link and instructions for completing it.
                </div>

                <div class="space-y-4 border-t border-[#eceee6] pt-6">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                    >
                        {{
                            form.processing
                                ? 'Sending…'
                                : 'Get the Free Role Scorecard'
                        }}
                        <Download class="h-4 w-4" />
                    </button>
                    <p class="text-xs leading-6 text-[#7d8a9a]">
                        Need help defining the role?
                        <a
                            :href="consultationLink"
                            class="font-bold text-[#7bc043] hover:text-[#69a935]"
                        >
                            Schedule a free role-planning consultation with
                            CorePathBPO.
                        </a>
                    </p>
                </div>
            </form>
        </div>

        <div
            class="rounded-2xl border border-[#eceee6] bg-[#f5f7f9] p-7 lg:p-9"
        >
            <p
                class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
            >
                What the scorecard captures
            </p>
            <ul class="mt-5 grid gap-x-6 gap-y-2.5 sm:grid-cols-2">
                <li
                    v-for="item in scorecardContents"
                    :key="item"
                    class="flex gap-2.5 text-sm leading-6 text-[#33475b]"
                >
                    <span
                        class="mt-1 grid h-4 w-4 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                    >
                        <Check class="h-2.5 w-2.5" />
                    </span>
                    {{ item }}
                </li>
            </ul>
            <a
                v-if="scorecardUrl"
                :href="scorecardUrl"
                download
                class="group mt-7 inline-flex items-center gap-2 text-sm font-bold text-[#7bc043] transition hover:text-[#69a935]"
            >
                Download it directly
                <ArrowRight
                    class="h-4 w-4 transition group-hover:translate-x-0.5"
                />
            </a>
        </div>
    </div>
</template>

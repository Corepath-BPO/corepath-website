<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarCheck,
    Clock,
    Phone,
    Send,
    Video,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { store as storeBooking } from '@/actions/App/Http/Controllers/BookingController';
import InputError from '@/components/InputError.vue';
import BookingSlotPicker from '@/components/marketing/BookingSlotPicker.vue';
import StaffingArrangementField from '@/components/marketing/StaffingArrangementField.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { contact } from '@/routes';

const props = defineProps<{
    isOpen: boolean;
    meetingMinutes: number;
    month: string;
    slots: string[];
    industries: Choice[];
    timelines: Choice[];
    engagementTypes: Choice[];
    meetingMethods: (Choice & { hint: string })[];
}>();

const timezone = ref(
    Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/New_York',
);
const selected = ref<string | null>(null);
const day = ref<string | null>(null);
const step = ref<'time' | 'details'>('time');
const loading = ref(false);

const form = useForm({
    starts_at: '',
    timezone: '',
    meeting_method: 'teams',
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    company: '',
    company_website: '',
    industry: '',
    employee_count: '',
    position_wanted: '',
    engagement_type: 'not_sure',
    headcount_wanted: '',
    hiring_timeline: '',
    message: '',
});

const selectedLabel = computed(() =>
    selected.value
        ? new Date(selected.value).toLocaleString('en-US', {
              timeZone: timezone.value,
              weekday: 'long',
              month: 'long',
              day: 'numeric',
              hour: 'numeric',
              minute: '2-digit',
          })
        : '',
);

const changeMonth = (month: string) => {
    router.reload({
        data: { month },
        only: ['slots', 'month'],
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
};

const submit = () => {
    if (!selected.value) {
        step.value = 'time';

        return;
    }

    form.starts_at = selected.value;
    form.timezone = timezone.value;

    form.submit(storeBooking(), {
        preserveScroll: true,
        onError: (errors) => {
            // The time went while they were typing: back to the calendar,
            // with fresh slots, and the reason on screen.
            if (errors.starts_at) {
                selected.value = null;
                step.value = 'time';
                changeMonth(props.month);
            }
        },
    });
};
</script>

<template>
    <MarketingLayout
        title="Book a Consultation | CorePathBPO"
        description="Pick a time that suits you for a free consultation about a dedicated offshore employee for your business."
    >
        <main class="bg-[#f7f8f4] px-4 py-16 md:py-24">
            <div class="mx-auto max-w-4xl">
                <div class="text-center">
                    <p
                        class="text-xs font-bold tracking-widest text-[#7bc043] uppercase"
                    >
                        Free consultation
                    </p>
                    <h1
                        class="mt-3 text-3xl font-black tracking-tight text-[#0b2545] md:text-4xl"
                    >
                        Book a call with our team
                    </h1>
                    <p
                        class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-[#4b6074]"
                    >
                        Choose a time, then tell us a little about the role you
                        need, so the call goes straight to what matters.
                    </p>
                    <p
                        class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-[#0b2545]"
                    >
                        <Clock class="size-4 text-[#7bc043]" />
                        {{ meetingMinutes }} minutes · Teams video or phone call
                    </p>
                </div>

                <div
                    v-if="!isOpen"
                    class="mt-10 rounded-2xl border border-[#eceee6] bg-white p-8 text-center"
                >
                    <p class="font-bold text-[#0b2545]">
                        Online booking is not open right now.
                    </p>
                    <p class="mt-2 text-sm text-[#4b6074]">
                        Send us your details instead and we will reach out
                        within one business day.
                    </p>
                    <Link
                        :href="contact()"
                        class="mt-5 inline-flex rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white hover:bg-[#69a935]"
                    >
                        Go to the contact form
                    </Link>
                </div>

                <div
                    v-else
                    class="mt-10 rounded-2xl border border-[#eceee6] bg-white p-6 shadow-sm md:p-10"
                >
                    <template v-if="step === 'time'">
                        <BookingSlotPicker
                            v-model:timezone="timezone"
                            v-model:selected="selected"
                            v-model:day="day"
                            :slots="slots"
                            :month="month"
                            :loading="loading"
                            @update:month="changeMonth"
                        />

                        <InputError
                            class="mt-4"
                            :message="form.errors.starts_at"
                        />

                        <div
                            class="mt-8 flex flex-col items-start gap-3 border-t border-[#eceee6] pt-6 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <p class="text-sm text-[#4b6074]">
                                <template v-if="selected">
                                    <CalendarCheck
                                        class="mr-1 inline size-4 text-[#7bc043]"
                                    />
                                    {{ selectedLabel }}
                                </template>
                                <template v-else>Pick a day and time.</template>
                            </p>
                            <button
                                type="button"
                                :disabled="!selected"
                                class="rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-50"
                                @click="step = 'details'"
                            >
                                Continue
                            </button>
                        </div>
                    </template>

                    <form
                        v-else
                        class="space-y-8"
                        novalidate
                        @submit.prevent="submit"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#edf7e8] px-4 py-3"
                        >
                            <p class="text-sm font-bold text-[#0b2545]">
                                <CalendarCheck
                                    class="mr-1 inline size-4 text-[#7bc043]"
                                />
                                {{ selectedLabel }}
                                <span class="font-normal text-[#4b6074]">
                                    ({{ timezone.replace(/_/g, ' ') }})
                                </span>
                            </p>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-sm font-bold text-[#0b2545] hover:underline"
                                @click="step = 'time'"
                            >
                                <ArrowLeft class="size-4" />
                                Change time
                            </button>
                        </div>

                        <fieldset class="space-y-3">
                            <legend
                                class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                            >
                                How should we meet?
                            </legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label
                                    v-for="method in meetingMethods"
                                    :key="method.value"
                                    class="flex cursor-pointer items-start gap-3 rounded-lg border px-4 py-3 transition"
                                    :class="
                                        form.meeting_method === method.value
                                            ? 'border-[#7bc043] bg-[#edf7e8]'
                                            : 'border-[#dfe3da] hover:border-[#7bc043]'
                                    "
                                >
                                    <input
                                        v-model="form.meeting_method"
                                        type="radio"
                                        name="meeting_method"
                                        :value="method.value"
                                        class="mt-1 accent-[#7bc043]"
                                    />
                                    <span>
                                        <span
                                            class="flex items-center gap-2 text-sm font-bold text-[#0b2545]"
                                        >
                                            <component
                                                :is="
                                                    method.value === 'phone'
                                                        ? Phone
                                                        : Video
                                                "
                                                class="size-4 text-[#7bc043]"
                                            />
                                            {{ method.label }}
                                        </span>
                                        <span
                                            class="mt-0.5 block text-xs text-[#4b6074]"
                                        >
                                            {{ method.hint }}
                                        </span>
                                    </span>
                                </label>
                            </div>
                            <InputError :message="form.errors.meeting_method" />
                        </fieldset>

                        <fieldset class="space-y-5">
                            <legend
                                class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                            >
                                About you
                            </legend>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="first-name"
                                        :class="publicLabelClass"
                                        >First Name*</label
                                    >
                                    <input
                                        id="first-name"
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
                                        for="last-name"
                                        :class="publicLabelClass"
                                        >Last Name*</label
                                    >
                                    <input
                                        id="last-name"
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
                                    <label for="email" :class="publicLabelClass"
                                        >Work Email*</label
                                    >
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        autocomplete="email"
                                        required
                                        placeholder="you@company.com"
                                        :class="publicFieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.email"
                                    />
                                </div>
                                <div>
                                    <label for="phone" :class="publicLabelClass"
                                        >Phone Number{{
                                            form.meeting_method === 'phone'
                                                ? '*'
                                                : ''
                                        }}</label
                                    >
                                    <input
                                        id="phone"
                                        v-model="form.phone"
                                        type="tel"
                                        autocomplete="tel"
                                        placeholder="+1 (555) 123-4567"
                                        :class="publicFieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.phone"
                                    />
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="space-y-5">
                            <legend
                                class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                            >
                                Your company
                            </legend>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="company"
                                        :class="publicLabelClass"
                                        >Company Name*</label
                                    >
                                    <input
                                        id="company"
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
                                    <label
                                        for="company-website"
                                        :class="publicLabelClass"
                                        >Company Website</label
                                    >
                                    <input
                                        id="company-website"
                                        v-model="form.company_website"
                                        type="text"
                                        inputmode="url"
                                        autocomplete="url"
                                        placeholder="company.com"
                                        :class="publicFieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.company_website"
                                    />
                                </div>
                                <div>
                                    <label
                                        for="industry"
                                        :class="publicLabelClass"
                                        >Industry*</label
                                    >
                                    <select
                                        id="industry"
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
                                <div>
                                    <label
                                        for="employee-count"
                                        :class="publicLabelClass"
                                        >Number of Employees</label
                                    >
                                    <input
                                        id="employee-count"
                                        v-model="form.employee_count"
                                        type="number"
                                        min="1"
                                        inputmode="numeric"
                                        placeholder="25"
                                        :class="publicFieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.employee_count"
                                    />
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="space-y-5">
                            <legend
                                class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                            >
                                What you need
                            </legend>
                            <div>
                                <label
                                    for="position-wanted"
                                    :class="publicLabelClass"
                                    >Role or Department You Need Support
                                    With*</label
                                >
                                <input
                                    id="position-wanted"
                                    v-model="form.position_wanted"
                                    type="text"
                                    required
                                    placeholder="Estimator, bookkeeper, dispatcher, customer support…"
                                    :class="publicFieldClass"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.position_wanted"
                                />
                            </div>
                            <StaffingArrangementField
                                v-model="form.engagement_type"
                                :options="engagementTypes"
                                :error="form.errors.engagement_type"
                            />
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="headcount-wanted"
                                        :class="publicLabelClass"
                                        >How Many Employees Are You
                                        Considering?</label
                                    >
                                    <input
                                        id="headcount-wanted"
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
                                    <label
                                        for="hiring-timeline"
                                        :class="publicLabelClass"
                                        >When Would You Like the Employee to
                                        Start?</label
                                    >
                                    <select
                                        id="hiring-timeline"
                                        v-model="form.hiring_timeline"
                                        :class="publicFieldClass"
                                    >
                                        <option value="">
                                            Select a timeline
                                        </option>
                                        <option
                                            v-for="timeline in timelines"
                                            :key="timeline.value"
                                            :value="timeline.value"
                                        >
                                            {{ timeline.label }}
                                        </option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.hiring_timeline"
                                    />
                                </div>
                            </div>
                            <div>
                                <label for="message" :class="publicLabelClass"
                                    >Tell Us About Your Staffing Needs</label
                                >
                                <textarea
                                    id="message"
                                    v-model="form.message"
                                    rows="5"
                                    placeholder="The tasks you want covered, the tools your team works in, and anything that would make or break the role."
                                    :class="[publicFieldClass, 'resize-none']"
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.message"
                                />
                            </div>
                        </fieldset>

                        <div class="space-y-4 border-t border-[#eceee6] pt-6">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                            >
                                {{
                                    form.processing
                                        ? 'Booking…'
                                        : 'Confirm My Consultation'
                                }}
                                <Send
                                    class="size-4 transition group-hover:translate-x-0.5"
                                />
                            </button>
                            <p class="text-xs leading-6 text-[#7d8a9a]">
                                By booking, you agree that CorePathBPO may
                                contact you regarding your inquiry. We respect
                                your privacy and will not sell your information.
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </MarketingLayout>
</template>

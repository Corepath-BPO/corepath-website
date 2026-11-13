<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    Calculator,
    Check,
    ChevronRight,
    ClipboardCheck,
    Clock,
    FileText,
    Mail,
    MapPin,
    Phone,
    Send,
    Users,
} from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';
import { store as storeConsultation } from '@/actions/App/Http/Controllers/ConsultationController';
import InputError from '@/components/InputError.vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import ReadinessAssessment from '@/components/marketing/ReadinessAssessment.vue';
import RoleScorecardForm from '@/components/marketing/RoleScorecardForm.vue';
import SampleProfilesForm from '@/components/marketing/SampleProfilesForm.vue';
import SavingsCalculator from '@/components/marketing/SavingsCalculator.vue';
import StaffingArrangementField from '@/components/marketing/StaffingArrangementField.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';
import { home } from '@/routes';
import * as bookings from '@/routes/bookings';

defineProps<{
    industries: Choice[];
    timelines: Choice[];
    engagementTypes: Choice[];
    contactMethods: Choice[];
    scorecardUrl: string | null;
}>();

const form = useForm({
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
    preferred_contact_method: '',
    preferred_meeting_at: '',
    heard_about_us: '',
    // Whatever this browser ran before filling the form in: the score or the
    // estimate is the most useful thing on the lead, and it costs nothing.
    tool_tokens: [] as string[],
});

const submitForm = () => {
    form.tool_tokens = toolTokens();

    form.submit(storeConsultation(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

type ToolKey = 'readiness' | 'savings' | 'scorecard' | 'profiles';

/**
 * One tool at a time. Four forms stacked on the page at once is the reason
 * most contact pages get abandoned, so a card opens its own and closes the
 * others.
 */
const activeTool = ref<ToolKey | null>(null);
const toolPanel = ref<HTMLElement | null>(null);

const tools: {
    key: ToolKey;
    icon: typeof ClipboardCheck;
    heading: string;
    description: string;
    cta: string;
}[] = [
    {
        key: 'readiness',
        icon: ClipboardCheck,
        heading: 'Is Your Business Ready for an Offshore Employee?',
        description:
            'Complete a short assessment to evaluate your processes, workload, management capacity, technology, and role readiness.',
        cta: 'Take the Readiness Assessment',
    },
    {
        key: 'savings',
        icon: Calculator,
        heading: 'Estimate Your Potential Staffing Savings',
        description:
            'Compare the estimated annual cost of a U.S.-based employee with a dedicated offshore professional supported by CorePathBPO.',
        cta: 'Calculate My Potential Savings',
    },
    {
        key: 'scorecard',
        icon: FileText,
        heading: 'Define the Role Before You Hire',
        description:
            'Download our role scorecard to document responsibilities, systems, expected outputs, performance standards, decision limits, and escalation procedures.',
        cta: 'Get the Free Role Scorecard',
    },
    {
        key: 'profiles',
        icon: Users,
        heading: 'See the Talent Available for Your Role',
        description:
            'Tell us what position you are considering, and we’ll provide representative candidate profiles that illustrate the experience and skills available for that type of role.',
        cta: 'Request Sample Profiles',
    },
];

const activeToolHeading = computed(
    () => tools.find((tool) => tool.key === activeTool.value)?.heading ?? '',
);

async function openTool(key: ToolKey): Promise<void> {
    activeTool.value = activeTool.value === key ? null : key;

    if (activeTool.value === null) {
        return;
    }

    await nextTick();
    toolPanel.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function goToConsultation(): void {
    document
        .getElementById('consultation')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/** Which offer suits which visitor, for someone who cannot tell from the cards. */
const guidance: {
    situation: string;
    action: string;
    label: string;
    tool: ToolKey | null;
}[] = [
    {
        situation: 'Ready to discuss hiring',
        action: 'Free consultation',
        label: 'Schedule a Consultation',
        tool: null,
    },
    {
        situation: 'Unsure whether the business is prepared',
        action: 'Readiness assessment',
        label: 'Assess My Readiness',
        tool: 'readiness',
    },
    {
        situation: 'Comparing employment costs',
        action: 'Savings calculator',
        label: 'Estimate My Savings',
        tool: 'savings',
    },
    {
        situation: 'Still defining the position',
        action: 'Role scorecard',
        label: 'Download the Scorecard',
        tool: 'scorecard',
    },
    {
        situation: 'Wants to understand available talent',
        action: 'Sample profiles',
        label: 'Request Sample Profiles',
        tool: 'profiles',
    },
];

const trustLine = [
    'Office-Based Teams',
    'U.S. Business Hours',
    'Dedicated Employees',
    'Reliable Infrastructure',
];

const contactInfo = [
    {
        icon: Mail,
        label: 'Email',
        value: 'john@corepathbpo.com',
        href: 'mailto:john@corepathbpo.com',
    },
    {
        icon: Phone,
        label: 'Phone',
        value: '+1 (281) 545-7685',
        href: 'tel:+12815457685',
    },
    {
        icon: MapPin,
        label: 'Office',
        value: '2/F Pormento Bldg, Fag St, Poblacion II, 7207 Oroquieta City, Philippines',
        href: 'https://maps.google.com/maps?q=Pormento+Bldg+Poblacion+II+Oroquieta+City+Philippines',
    },
    {
        icon: Clock,
        label: 'Business hours',
        value: 'Aligned to U.S. business hours · Monday – Friday',
        href: null,
    },
];

const heroPhoto = '/contact-us.jpg';
</script>

<template>
    <MarketingLayout
        title="Contact | CorePathBPO"
        description="Speak with CorePathBPO about a dedicated offshore team, assess your readiness, estimate your savings, or request sample candidate profiles."
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section
                class="relative flex min-h-[50vh] items-end overflow-hidden bg-[#0b2545]"
            >
                <OptimizedPicture
                    :src="heroPhoto"
                    alt=""
                    fetchpriority="high"
                    class="mk-kenburns absolute inset-0 h-full w-full object-cover"
                    :style="{ objectPosition: '100% 60%' }"
                />
                <div
                    class="absolute inset-0 bg-gradient-to-r from-[#0b2545] via-[#0b2545]/85 via-55% to-[#0b2545]/40"
                    aria-hidden="true"
                ></div>
                <div
                    class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#7bc043]/40 to-transparent"
                    aria-hidden="true"
                ></div>
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-28 right-12 h-32 w-32 opacity-25 lg:right-32"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute right-1/4 -bottom-20 h-72 w-72 opacity-15"
                />

                <div
                    class="relative mx-auto w-full max-w-7xl px-5 pt-36 pb-16 text-white lg:px-8 lg:pt-44 lg:pb-24"
                >
                    <nav
                        class="mk-enter flex items-center gap-2 text-xs font-bold tracking-wider text-white/50 uppercase"
                        aria-label="Breadcrumb"
                    >
                        <Link
                            :href="home.url()"
                            class="transition hover:text-white"
                        >
                            Home
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">Contact</span>
                    </nav>
                    <h1
                        class="mk-enter mt-6 max-w-3xl text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        style="--enter-delay: 100ms"
                    >
                        Let’s Build the
                        <span class="text-[#7bc043]">Right</span>
                        Offshore Team for Your Business
                    </h1>
                    <p
                        class="mk-enter mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                        style="--enter-delay: 220ms"
                    >
                        Whether you are ready to hire or still evaluating
                        offshore staffing, choose the next step that works best
                        for you. Speak with our team, assess your readiness,
                        estimate your savings, or request information about a
                        specific role.
                    </p>
                    <div
                        class="mk-enter mt-8 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs font-bold text-white/85 sm:text-sm"
                        style="--enter-delay: 340ms"
                    >
                        <template
                            v-for="(item, index) in trustLine"
                            :key="item"
                        >
                            <span
                                v-if="index > 0"
                                class="text-[#7bc043]"
                                aria-hidden="true"
                                >•</span
                            >
                            <span>{{ item }}</span>
                        </template>
                    </div>
                </div>
            </section>

            <!-- PRIMARY CONVERSION -->
            <section
                id="consultation"
                class="relative scroll-mt-24 overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-12 h-64 w-64 opacity-10"
                />
                <div class="relative mx-auto max-w-4xl px-5 lg:px-8">
                    <div
                        class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-10"
                    >
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Book a Free Consultation
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-[#4b6074]">
                            Tell us about the roles, responsibilities, or
                            operational challenges you want to address. We’ll
                            help you determine whether a dedicated offshore
                            employee is the right solution.
                        </p>
                        <p class="mt-3 text-sm font-bold text-[#0b2545]">
                            Prefer to pick a time now?
                            <Link
                                :href="bookings.show()"
                                class="text-[#7bc043] underline underline-offset-2 hover:text-[#69a935]"
                                >Book a call on our calendar</Link
                            >
                        </p>

                        <form
                            class="mt-8 space-y-8"
                            novalidate
                            @submit.prevent="submitForm"
                        >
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
                                        >
                                            First Name*
                                        </label>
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
                                        >
                                            Last Name*
                                        </label>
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
                                        <label
                                            for="email"
                                            :class="publicLabelClass"
                                        >
                                            Work Email*
                                        </label>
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
                                        <label
                                            for="phone"
                                            :class="publicLabelClass"
                                        >
                                            Phone Number
                                        </label>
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
                                        >
                                            Company Name*
                                        </label>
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
                                        >
                                            Company Website
                                        </label>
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
                                            :message="
                                                form.errors.company_website
                                            "
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="industry"
                                            :class="publicLabelClass"
                                        >
                                            Industry*
                                        </label>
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
                                        >
                                            Number of Employees
                                        </label>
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
                                            :message="
                                                form.errors.employee_count
                                            "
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
                                    >
                                        Role or Department You Need Support
                                        With*
                                    </label>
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
                                        >
                                            How Many Employees Are You
                                            Considering?
                                        </label>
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
                                            :message="
                                                form.errors.headcount_wanted
                                            "
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="hiring-timeline"
                                            :class="publicLabelClass"
                                        >
                                            When Would You Like the Employee to
                                            Start?
                                        </label>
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
                                            :message="
                                                form.errors.hiring_timeline
                                            "
                                        />
                                    </div>
                                </div>
                                <div>
                                    <label
                                        for="message"
                                        :class="publicLabelClass"
                                    >
                                        Tell Us About Your Staffing Needs
                                    </label>
                                    <textarea
                                        id="message"
                                        v-model="form.message"
                                        rows="5"
                                        placeholder="The tasks you want covered, the tools your team works in, and anything that would make or break the role."
                                        :class="[
                                            publicFieldClass,
                                            'resize-none',
                                        ]"
                                    ></textarea>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.message"
                                    />
                                </div>
                            </fieldset>

                            <fieldset class="space-y-5">
                                <legend
                                    class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                                >
                                    How to reach you
                                </legend>
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label
                                            for="preferred-contact-method"
                                            :class="publicLabelClass"
                                        >
                                            Preferred Contact Method
                                        </label>
                                        <select
                                            id="preferred-contact-method"
                                            v-model="
                                                form.preferred_contact_method
                                            "
                                            :class="publicFieldClass"
                                        >
                                            <option value="">
                                                No preference
                                            </option>
                                            <option
                                                v-for="method in contactMethods"
                                                :key="method.value"
                                                :value="method.value"
                                            >
                                                {{ method.label }}
                                            </option>
                                        </select>
                                        <InputError
                                            class="mt-2"
                                            :message="
                                                form.errors
                                                    .preferred_contact_method
                                            "
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="preferred-meeting-at"
                                            :class="publicLabelClass"
                                        >
                                            Preferred Meeting Date and Time
                                        </label>
                                        <input
                                            id="preferred-meeting-at"
                                            v-model="form.preferred_meeting_at"
                                            type="datetime-local"
                                            :class="publicFieldClass"
                                        />
                                        <InputError
                                            class="mt-2"
                                            :message="
                                                form.errors.preferred_meeting_at
                                            "
                                        />
                                    </div>
                                </div>
                                <div>
                                    <label
                                        for="heard-about-us"
                                        :class="publicLabelClass"
                                    >
                                        How Did You Hear About CorePathBPO?
                                    </label>
                                    <input
                                        id="heard-about-us"
                                        v-model="form.heard_about_us"
                                        type="text"
                                        placeholder="Google, LinkedIn, a referral…"
                                        :class="publicFieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.heard_about_us"
                                    />
                                </div>
                            </fieldset>

                            <div
                                v-if="form.recentlySuccessful"
                                class="rounded-lg border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-3 text-sm font-bold text-[#0b2545]"
                                role="status"
                            >
                                Thank you for contacting CorePathBPO. We’ve
                                received your information, and a member of our
                                team will contact you within one business day.
                            </div>

                            <div
                                class="space-y-4 border-t border-[#eceee6] pt-6"
                            >
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                                >
                                    {{
                                        form.processing
                                            ? 'Sending…'
                                            : 'Schedule My Free Consultation'
                                    }}
                                    <Send
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </button>
                                <p class="text-xs leading-6 text-[#7d8a9a]">
                                    By submitting this form, you agree that
                                    CorePathBPO may contact you regarding your
                                    inquiry. We respect your privacy and will
                                    not sell your information.
                                </p>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            <!-- SECONDARY CONVERSION -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-8 hidden h-28 w-28 opacity-20 lg:block"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-2xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Not Ready to Schedule a Consultation?
                        </h2>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            Start with one of these free resources to evaluate
                            whether offshore staffing is right for your
                            business.
                        </p>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2"
                    >
                        <article
                            v-for="(tool, index) in tools"
                            :key="tool.key"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            :class="[
                                'stagger-item mk-lift group flex flex-col rounded-2xl border bg-white p-7',
                                activeTool === tool.key
                                    ? 'border-[#7bc043] shadow-lg shadow-[#0b2545]/5'
                                    : 'border-[#eceee6] hover:border-[#7bc043]/60',
                            ]"
                        >
                            <div
                                class="mk-icon-pop grid h-12 w-12 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component :is="tool.icon" class="h-6 w-6" />
                            </div>
                            <h3
                                class="mt-6 text-lg font-black tracking-tight text-[#0b2545] md:text-xl"
                            >
                                {{ tool.heading }}
                            </h3>
                            <p
                                class="mt-3 flex-1 text-sm leading-7 text-[#4b6074]"
                            >
                                {{ tool.description }}
                            </p>
                            <button
                                type="button"
                                :aria-expanded="activeTool === tool.key"
                                :class="[
                                    'group mt-6 inline-flex items-center justify-center gap-2 rounded-md px-6 py-3.5 text-sm font-bold transition',
                                    activeTool === tool.key
                                        ? 'bg-[#7bc043] text-white hover:bg-[#69a935]'
                                        : 'bg-[#0b2545] text-white hover:bg-[#16375f]',
                                ]"
                                @click="openTool(tool.key)"
                            >
                                {{
                                    activeTool === tool.key ? 'Close' : tool.cta
                                }}
                                <ArrowRight
                                    class="h-4 w-4 transition group-hover:translate-x-0.5"
                                />
                            </button>
                        </article>
                    </div>

                    <!-- SELECTED TOOL -->
                    <div
                        v-if="activeTool"
                        ref="toolPanel"
                        class="mt-10 scroll-mt-24 rounded-2xl border border-[#eceee6] bg-[#f5f7f9] p-6 lg:p-8"
                    >
                        <h3
                            class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                        >
                            {{ activeToolHeading }}
                        </h3>
                        <div class="mt-6">
                            <ReadinessAssessment
                                v-if="activeTool === 'readiness'"
                                :scorecard-url="scorecardUrl"
                                consultation-href="#consultation"
                            />
                            <SavingsCalculator
                                v-else-if="activeTool === 'savings'"
                                consultation-href="#consultation"
                            />
                            <RoleScorecardForm
                                v-else-if="activeTool === 'scorecard'"
                                :industries="industries"
                                :scorecard-url="scorecardUrl"
                                consultation-href="#consultation"
                            />
                            <SampleProfilesForm
                                v-else-if="activeTool === 'profiles'"
                                :industries="industries"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <!-- WHICH OPTION IS RIGHT FOR ME -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        Which option is right for me?
                    </h2>
                    <div
                        class="mt-8 overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                    >
                        <div class="overflow-x-auto">
                            <table
                                class="w-full min-w-[720px] text-left text-sm"
                            >
                                <thead>
                                    <tr class="bg-[#0b2545] text-white">
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            Your situation
                                        </th>
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            Recommended action
                                        </th>
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            Next step
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#eceee6]">
                                    <tr
                                        v-for="row in guidance"
                                        :key="row.situation"
                                    >
                                        <td
                                            class="px-5 py-4 font-bold text-[#0b2545]"
                                        >
                                            {{ row.situation }}
                                        </td>
                                        <td class="px-5 py-4 text-[#4b6074]">
                                            {{ row.action }}
                                        </td>
                                        <td class="px-5 py-4">
                                            <button
                                                type="button"
                                                class="inline-flex items-center gap-1.5 rounded-md border border-[#dfe4e9] px-4 py-2 text-xs font-bold whitespace-nowrap text-[#0b2545] transition hover:border-[#7bc043] hover:text-[#7bc043]"
                                                @click="
                                                    row.tool
                                                        ? openTool(row.tool)
                                                        : goToConsultation()
                                                "
                                            >
                                                {{ row.label }}
                                                <ArrowRight
                                                    class="h-3.5 w-3.5"
                                                />
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FINAL CTA -->
            <section class="bg-white py-16 lg:py-24">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="relative overflow-hidden rounded-2xl bg-[#0b2545] px-8 py-14 text-white sm:px-10 lg:px-16 lg:py-16"
                    >
                        <DecorShape
                            variant="dots"
                            color="#7bc043"
                            class="mk-float pointer-events-none absolute top-6 right-8 h-24 w-24 opacity-30"
                        />
                        <DecorShape
                            variant="rings"
                            color="#7bc043"
                            class="mk-spin-slow pointer-events-none absolute -bottom-16 -left-16 h-56 w-56 opacity-15"
                        />
                        <div
                            class="relative flex flex-col items-start gap-10 lg:flex-row lg:items-center lg:justify-between lg:gap-16"
                        >
                            <div class="max-w-xl">
                                <h2
                                    class="text-3xl leading-tight font-black tracking-tight md:text-4xl"
                                >
                                    Still Not Sure Where to Start?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Tell us what challenge you are trying to
                                    solve. We’ll help you identify the right
                                    role, staffing approach, and next
                                    step—without pressure or obligation.
                                </p>
                            </div>
                            <div
                                class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row lg:shrink-0"
                            >
                                <button
                                    type="button"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                    @click="goToConsultation"
                                >
                                    Talk to a Staffing Specialist
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </button>
                                <a
                                    href="mailto:john@corepathbpo.com"
                                    class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-white/10"
                                >
                                    <Mail class="h-4 w-4 text-[#7bc043]" />
                                    Email Our Team
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CONTACT DETAILS, HOURS & CONSENT -->
            <section
                class="border-t border-[#eceee6] bg-[#f5f7f9] py-16 lg:py-20"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        data-stagger-group
                        class="stagger-grid grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <component
                            :is="item.href ? 'a' : 'div'"
                            v-for="(item, index) in contactInfo"
                            :key="item.label"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            :href="item.href ?? undefined"
                            :target="
                                item.href && item.href.startsWith('http')
                                    ? '_blank'
                                    : undefined
                            "
                            :rel="
                                item.href && item.href.startsWith('http')
                                    ? 'noopener noreferrer'
                                    : undefined
                            "
                            :class="[
                                'stagger-item group rounded-xl border border-[#eceee6] bg-white p-6',
                                item.href
                                    ? 'mk-lift hover:border-[#7bc043]/60'
                                    : '',
                            ]"
                        >
                            <div
                                class="mk-icon-pop grid h-11 w-11 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component :is="item.icon" class="h-5 w-5" />
                            </div>
                            <p
                                class="mt-5 text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                            >
                                {{ item.label }}
                            </p>
                            <p
                                class="mt-2 text-sm leading-6 font-bold text-[#0b2545]"
                            >
                                {{ item.value }}
                            </p>
                        </component>
                    </div>

                    <div
                        class="mt-6 rounded-xl border border-[#eceee6] bg-white p-6 lg:p-8"
                    >
                        <div class="flex items-start gap-4">
                            <span
                                class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                            >
                                <Check class="h-3.5 w-3.5" />
                            </span>
                            <div>
                                <p
                                    class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                >
                                    Privacy and consent
                                </p>
                                <p
                                    class="mt-2 max-w-3xl text-sm leading-7 text-[#4b6074]"
                                >
                                    By submitting any form on this page, you
                                    agree that CorePathBPO may contact you
                                    regarding your inquiry. We respect your
                                    privacy and will not sell your information.
                                    Details you share about a role are used to
                                    prepare your consultation, estimate, or
                                    candidate profiles, and are held under the
                                    controls described on our
                                    <Link
                                        href="/security"
                                        class="font-bold text-[#7bc043] hover:text-[#69a935]"
                                    >
                                        security and compliance page </Link
                                    >.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Clock,
    ArrowRight,
    BookOpen,
    Calculator,
    Check,
    ChevronRight,
    ClipboardList,
    FileText,
    Minus,
    PencilRuler,
    Phone,
    Plus,
    Receipt,
    Target,
    Users,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import EnquiryDialog from '@/components/marketing/EnquiryDialog.vue';
import HeroHeadline from '@/components/marketing/HeroHeadline.vue';
import IndustryStaffingForm from '@/components/marketing/IndustryStaffingForm.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { Choice } from '@/lib/forms';
import { contact, home, pricing, security, services } from '@/routes';
import * as bookings from '@/routes/bookings';

type GroupIcon =
    | 'calculator'
    | 'clipboard'
    | 'drafting'
    | 'book'
    | 'receipt'
    | 'wallet'
    | 'users'
    | 'file';

type Process = { heading: string; steps: { title: string; text: string }[] };
type Faq = { heading: string; items: { question: string; answer: string }[] };

type Industry = {
    slug: string;
    label: string;
    /** This page's hero, and its card on /services. */
    photo: { hero: string; card: string; alt: string };
    consultation_industry: string;
    /** Overrides the "{label} Offshore Staffing" page title. */
    page_title?: string;
    hero: {
        eyebrow: string;
        headline: string;
        text: string;
        highlight: string | null;
        primary_cta: string;
        secondary_cta: string;
        /** That the role is offered full-time or part-time. */
        availability: string;
    };
    pain: {
        heading: string;
        text: string | null;
        paragraphs?: string[];
        points: string[];
        /** A closing line printed in bold under the paragraphs. */
        emphasis?: string;
    };
    solution: { heading: string; paragraphs: string[] };
    roles: {
        heading: string;
        /**
         * 'list' stacks the groups as rows in one card; 'cards' gives each
         * group a card with its description; columns of roles otherwise.
         */
        layout?: 'list' | 'cards';
        groups: {
            title: string;
            roles: string[];
            description?: string;
            icon?: GroupIcon;
            /** The group's own page, where it has one. */
            href?: string;
        }[];
    };
    /** A specialty with a section of its own; only some pages have one. */
    specialty?: {
        id: string;
        eyebrow: string;
        heading: string;
        subheading: string;
        text: string;
        roles: string[];
        cta: {
            button: string;
            position: string;
            learn_more: { label: string; href: string };
        };
    };
    /** Why choose us; only some pages have one. */
    reasons?: {
        heading: string;
        items: {
            title: string;
            text: string;
            image: string;
            image_alt: string;
        }[];
    };
    /** Common objections answered in turn; only some pages have one. */
    concerns?: {
        eyebrow: string;
        heading: string;
        paragraphs: string[];
        items: {
            question: string;
            tagline: string;
            paragraphs: string[];
            /** A checklist printed after the paragraphs. */
            points?: string[];
            /** Paragraphs printed after the checklist. */
            after?: string[];
            emphasis: string;
        }[];
        closing: { heading: string; paragraphs: string[]; cta: string };
    };
    /** An illustrative cost card; only some pages have one. */
    pricing?: {
        eyebrow: string;
        heading: string;
        text: string;
        label: string;
        rate: string;
        rate_label: string;
        monthly: string;
        monthly_label: string;
        note: string;
    };
    workflows?: { heading: string; items: string[] };
    systems?: {
        heading: string;
        text: string;
        items: string[];
        disclaimer: string;
    };
    kpis?: { heading: string; text: string; items: string[] };
    teams?: {
        heading: string;
        tiers: { title: string; roles: string[]; note: string | null }[];
        note: string;
    };
    case_study?: {
        heading: string;
        paragraphs: string[];
        cta_label: string | null;
        cta_url: string | null;
    };
    /** Replace the shared process and FAQ when a page has its own. */
    process?: Process;
    faq?: Faq;
    cta: {
        heading: string;
        text: string;
        primary: string;
        secondary: string | null;
        /** Small print under the buttons. */
        note?: string;
    };
};

const props = defineProps<{
    industry: Industry;
    shared: {
        trust_line: string[];
        process: Process;
        faq: Faq;
        form: {
            heading: string;
            text: string;
            submit: string;
            confirmation: string;
        };
    };
    related: {
        label: string;
        slug: string;
        headline: string;
        photo: string;
    }[];
    industryOptions: Choice[];
}>();

const openFaq = ref<number | null>(0);
const toggleFaq = (index: number) => {
    openFaq.value = openFaq.value === index ? null : index;
};

const processSection = computed(
    () => props.industry.process ?? props.shared.process,
);
const faqSection = computed(() => props.industry.faq ?? props.shared.faq);

const groupIcons = {
    calculator: Calculator,
    clipboard: ClipboardList,
    drafting: PencilRuler,
    book: BookOpen,
    receipt: Receipt,
    wallet: Wallet,
    users: Users,
    file: FileText,
} as const;

/** Handed to the enquiry form when a specialty's button sends a visitor there. */
const presetPosition = ref<string | null>(null);

/** The booking buttons open the enquiry form in a pop-up rather than scrolling to it. */
const enquiryOpen = ref(false);
const openEnquiry = (position: string | null = null) => {
    if (position) {
        presetPosition.value = position;
    }

    enquiryOpen.value = true;
};
</script>

<template>
    <MarketingLayout
        :title="
            industry.page_title ??
            `${industry.label} Offshore Staffing | CorePathBPO`
        "
        :description="industry.hero.text"
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section
                class="relative flex min-h-[50vh] items-end overflow-hidden bg-[#0b2545]"
            >
                <OptimizedPicture
                    :src="industry.photo.hero"
                    alt=""
                    fetchpriority="high"
                    class="mk-kenburns absolute inset-0 h-full w-full object-cover"
                    :style="{ objectPosition: '100% 55%' }"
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
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-12 right-1/4 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-12 bottom-12 h-28 w-28 opacity-25 lg:right-32"
                />

                <div
                    class="relative mx-auto w-full max-w-7xl px-5 pt-36 pb-16 text-white lg:px-8 lg:pt-44 lg:pb-24"
                >
                    <nav
                        class="flex items-center gap-2 text-xs font-bold tracking-wider text-white/50 uppercase"
                        aria-label="Breadcrumb"
                    >
                        <Link
                            :href="home.url()"
                            class="transition hover:text-white"
                        >
                            Home
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <Link
                            :href="services.url()"
                            class="transition hover:text-white"
                        >
                            Services
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">{{ industry.label }}</span>
                    </nav>

                    <p
                        class="mk-enter mt-7 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ industry.hero.eyebrow }}
                    </p>
                    <h1
                        class="mk-enter mt-4 max-w-3xl text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        style="--enter-delay: 100ms"
                    >
                        <HeroHeadline
                            :text="industry.hero.headline"
                            :highlight="industry.hero.highlight"
                        />
                    </h1>
                    <p
                        class="mk-enter mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                        style="--enter-delay: 200ms"
                    >
                        {{ industry.hero.text }}
                    </p>
                    <p
                        class="mk-enter mt-4 flex max-w-2xl items-start gap-2.5 rounded-lg border border-white/15 bg-white/5 px-4 py-3 text-sm leading-6 text-white/90"
                        style="--enter-delay: 280ms"
                    >
                        <Clock class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]" />
                        {{ industry.hero.availability }}
                    </p>

                    <div
                        class="mk-enter mt-8 flex flex-col items-stretch gap-3 sm:flex-row sm:items-center"
                        style="--enter-delay: 360ms"
                    >
                        <button
                            type="button"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                            @click="openEnquiry()"
                        >
                            {{ industry.hero.primary_cta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </button>
                        <a
                            href="#roles"
                            class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 bg-white/5 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/15"
                        >
                            {{ industry.hero.secondary_cta }}
                        </a>
                    </div>

                    <div
                        class="mt-8 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs font-bold text-white/85 sm:text-sm"
                    >
                        <template
                            v-for="(item, index) in shared.trust_line"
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

            <!-- PAIN POINTS -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ industry.pain.heading }}
                        </h2>
                        <p
                            v-if="industry.pain.text"
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ industry.pain.text }}
                        </p>
                        <p
                            v-for="paragraph in industry.pain.paragraphs ?? []"
                            :key="paragraph"
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            {{ paragraph }}
                        </p>
                        <p
                            v-if="industry.pain.emphasis"
                            class="mt-6 border-l-4 border-[#7bc043] pl-4 text-base leading-7 font-bold text-[#0b2545] md:text-lg"
                        >
                            {{ industry.pain.emphasis }}
                        </p>
                    </div>
                    <ul
                        v-if="industry.pain.points.length > 0"
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-x-8 gap-y-4 md:grid-cols-2"
                    >
                        <li
                            v-for="(point, index) in industry.pain.points"
                            :key="point"
                            :style="{ '--stagger-delay': `${index * 60}ms` }"
                            class="stagger-item flex gap-3"
                        >
                            <span
                                class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#f4d3d3] text-[#b93b3b]"
                            >
                                <X class="h-3 w-3" />
                            </span>
                            <span
                                class="text-sm leading-6 text-[#33475b] md:text-[0.95rem]"
                            >
                                {{ point }}
                            </span>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- SOLUTION -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-10 right-8 hidden h-28 w-28 opacity-20 lg:block"
                />
                <div class="relative mx-auto max-w-3xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ industry.solution.heading }}
                    </h2>
                    <p
                        v-for="paragraph in industry.solution.paragraphs"
                        :key="paragraph"
                        class="mt-5 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                    >
                        {{ paragraph }}
                    </p>
                </div>
            </section>

            <!-- ROLES -->
            <section id="roles" class="scroll-mt-24 bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ industry.roles.heading }}
                    </h2>
                    <ul
                        v-if="industry.roles.layout === 'list'"
                        data-stagger-group
                        class="stagger-grid mt-10 divide-y divide-[#eceee6] overflow-hidden rounded-2xl border border-[#eceee6] bg-white"
                    >
                        <li
                            v-for="(group, index) in industry.roles.groups"
                            :key="group.title"
                            class="stagger-item"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                        >
                            <component
                                :is="group.href ? Link : 'div'"
                                :href="group.href"
                                :class="[
                                    'flex items-start gap-5 px-6 py-6 sm:px-8',
                                    group.href
                                        ? 'group transition hover:bg-[#fafbf8]'
                                        : '',
                                ]"
                            >
                                <span
                                    v-if="group.icon"
                                    class="mk-icon-pop grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                                >
                                    <component
                                        :is="groupIcons[group.icon]"
                                        class="h-5 w-5"
                                    />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3
                                        class="text-base font-black text-[#0b2545] md:text-lg"
                                    >
                                        {{ group.title }}
                                    </h3>
                                    <p
                                        class="mt-1.5 text-sm leading-6 text-[#4b6074]"
                                    >
                                        {{ group.roles.join(', ') }}
                                    </p>
                                </div>
                                <ArrowRight
                                    v-if="group.href"
                                    class="mt-3 h-4 w-4 shrink-0 text-[#7bc043] transition group-hover:translate-x-0.5"
                                />
                            </component>
                        </li>
                    </ul>
                    <div
                        v-else-if="industry.roles.layout === 'cards'"
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <component
                            :is="group.href ? Link : 'article'"
                            v-for="(group, index) in industry.roles.groups"
                            :key="group.title"
                            :href="group.href"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift group flex flex-col rounded-xl border border-[#eceee6] bg-white p-7 hover:border-[#7bc043]/60"
                        >
                            <span
                                v-if="group.icon"
                                class="mk-icon-pop grid h-11 w-11 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component
                                    :is="groupIcons[group.icon]"
                                    class="h-5 w-5"
                                />
                            </span>
                            <h3
                                class="mt-5 text-base font-black text-[#0b2545] md:text-lg"
                            >
                                {{ group.title }}
                            </h3>
                            <p
                                v-if="group.description"
                                class="mt-2 flex-1 text-sm leading-6 text-[#4b6074]"
                            >
                                {{ group.description }}
                            </p>
                            <span
                                v-if="group.href"
                                class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7bc043]"
                            >
                                Learn more
                                <ArrowRight
                                    class="h-4 w-4 transition group-hover:translate-x-0.5"
                                />
                            </span>
                        </component>
                    </div>
                    <div
                        v-else
                        data-stagger-group
                        :class="[
                            'stagger-grid mt-10 grid gap-5 md:grid-cols-2',
                            industry.roles.groups.length === 3
                                ? 'lg:grid-cols-3'
                                : '',
                        ]"
                    >
                        <article
                            v-for="(group, index) in industry.roles.groups"
                            :key="group.title"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift rounded-xl border border-[#eceee6] bg-white p-7 hover:border-[#7bc043]/60"
                        >
                            <h3
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                {{ group.title }}
                            </h3>
                            <ul class="mt-5 space-y-2.5">
                                <li
                                    v-for="role in group.roles"
                                    :key="role"
                                    class="flex gap-3 text-sm leading-6 text-[#33475b]"
                                >
                                    <span
                                        class="mt-1 grid h-4 w-4 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                                    >
                                        <Check class="h-2.5 w-2.5" />
                                    </span>
                                    {{ role }}
                                </li>
                            </ul>
                        </article>
                    </div>
                </div>
            </section>

            <!-- SPECIALTY -->
            <section
                v-if="industry.specialty"
                :id="industry.specialty.id"
                class="relative scroll-mt-24 overflow-hidden bg-[#0b2545] py-16 text-white lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <div
                    class="relative mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-[3fr_2fr] lg:items-center lg:px-8"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ industry.specialty.eyebrow }}
                        </p>
                        <h2
                            class="mt-3 text-3xl font-black tracking-tight md:text-4xl"
                        >
                            {{ industry.specialty.heading }}
                        </h2>
                        <p class="mt-3 text-lg font-bold text-white/90">
                            {{ industry.specialty.subheading }}
                        </p>
                        <p
                            class="mt-4 text-sm leading-7 text-white/75 md:text-base md:leading-8"
                        >
                            {{ industry.specialty.text }}
                        </p>
                        <ul class="mt-6 flex flex-wrap gap-2">
                            <li
                                v-for="role in industry.specialty.roles"
                                :key="role"
                                class="rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-sm font-bold text-white/90"
                            >
                                {{ role }}
                            </li>
                        </ul>
                    </div>
                    <div
                        class="flex flex-col items-stretch gap-3 sm:flex-row lg:flex-col lg:items-start"
                    >
                        <button
                            type="button"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                            @click="
                                openEnquiry(industry.specialty.cta.position)
                            "
                        >
                            {{ industry.specialty.cta.button }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </button>
                        <Link
                            :href="industry.specialty.cta.learn_more.href"
                            class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-white/10"
                        >
                            {{ industry.specialty.cta.learn_more.label }}
                        </Link>
                    </div>
                </div>
            </section>

            <!-- REASONS -->
            <section
                v-if="industry.reasons"
                class="bg-[#f5f7f9] py-16 lg:py-20"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ industry.reasons.heading }}
                    </h2>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 lg:grid-cols-3"
                    >
                        <article
                            v-for="(reason, index) in industry.reasons.items"
                            :key="reason.title"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift group overflow-hidden rounded-xl border border-[#eceee6] bg-white hover:border-[#7bc043]/60"
                        >
                            <div class="aspect-[16/10] overflow-hidden">
                                <OptimizedPicture
                                    :src="reason.image"
                                    :alt="reason.image_alt"
                                    loading="lazy"
                                    class="mk-zoom h-full w-full object-cover"
                                />
                            </div>
                            <div class="p-7">
                                <h3
                                    class="text-lg font-black tracking-tight text-[#0b2545]"
                                >
                                    {{ reason.title }}
                                </h3>
                                <p
                                    class="mt-2 text-sm leading-7 text-[#4b6074]"
                                >
                                    {{ reason.text }}
                                </p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- CONCERNS -->
            <section v-if="industry.concerns" class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ industry.concerns.eyebrow }}
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ industry.concerns.heading }}
                        </h2>
                        <p
                            v-for="paragraph in industry.concerns.paragraphs"
                            :key="paragraph"
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            {{ paragraph }}
                        </p>
                    </div>
                    <ol class="mt-12 border-t border-[#eceee6]">
                        <li
                            v-for="(concern, index) in industry.concerns.items"
                            :key="concern.question"
                            class="grid gap-6 border-b border-[#eceee6] py-10 lg:grid-cols-[2fr_3fr] lg:gap-12"
                        >
                            <div class="flex gap-4">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#0b2545] text-sm font-black text-white"
                                >
                                    {{ index + 1 }}
                                </span>
                                <div>
                                    <h3
                                        class="text-lg leading-snug font-black tracking-tight text-[#0b2545] md:text-xl"
                                    >
                                        {{ concern.question }}
                                    </h3>
                                    <p
                                        class="mt-2 text-sm font-bold text-[#7bc043]"
                                    >
                                        {{ concern.tagline }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <p
                                    v-for="paragraph in concern.paragraphs"
                                    :key="paragraph"
                                    class="mt-3 text-sm leading-7 text-[#4b6074] first:mt-0 md:text-base"
                                >
                                    {{ paragraph }}
                                </p>
                                <ul
                                    v-if="concern.points"
                                    class="mt-4 grid gap-3 sm:grid-cols-2"
                                >
                                    <li
                                        v-for="point in concern.points"
                                        :key="point"
                                        class="flex gap-3"
                                    >
                                        <span
                                            class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                                        >
                                            <Check class="h-3 w-3" />
                                        </span>
                                        <span
                                            class="text-sm leading-6 text-[#33475b]"
                                        >
                                            {{ point }}
                                        </span>
                                    </li>
                                </ul>
                                <p
                                    v-for="paragraph in concern.after ?? []"
                                    :key="paragraph"
                                    class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                                >
                                    {{ paragraph }}
                                </p>
                                <p
                                    class="mt-5 border-l-4 border-[#7bc043] pl-4 text-base leading-7 font-bold text-[#0b2545]"
                                >
                                    {{ concern.emphasis }}
                                </p>
                            </div>
                        </li>
                    </ol>
                    <div
                        class="relative mt-14 overflow-hidden rounded-2xl bg-[#0b2545] px-8 py-12 text-white sm:px-10 lg:px-16"
                    >
                        <DecorShape
                            variant="dots"
                            color="#7bc043"
                            class="mk-float pointer-events-none absolute top-6 right-8 h-24 w-24 opacity-30"
                        />
                        <div
                            class="relative grid gap-8 lg:grid-cols-[3fr_auto] lg:items-center"
                        >
                            <div>
                                <h3
                                    class="text-2xl leading-tight font-black tracking-tight md:text-3xl"
                                >
                                    {{ industry.concerns.closing.heading }}
                                </h3>
                                <p
                                    v-for="paragraph in industry.concerns
                                        .closing.paragraphs"
                                    :key="paragraph"
                                    class="mt-4 text-sm leading-7 text-white/75 md:text-base"
                                >
                                    {{ paragraph }}
                                </p>
                            </div>
                            <Link
                                :href="bookings.show()"
                                class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                            >
                                {{ industry.concerns.closing.cta }}
                                <ArrowRight
                                    class="h-4 w-4 transition group-hover:translate-x-0.5"
                                />
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PRICING -->
            <section v-if="industry.pricing" class="bg-white py-16 lg:py-20">
                <div
                    class="mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-[2fr_3fr] lg:items-center lg:px-8"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ industry.pricing.eyebrow }}
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ industry.pricing.heading }}
                        </h2>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ industry.pricing.text }}
                        </p>
                        <Link
                            :href="pricing.url()"
                            class="group mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#7bc043] transition hover:text-[#69a935]"
                        >
                            See full pricing details
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </Link>
                    </div>
                    <div
                        class="rounded-2xl border border-[#eceee6] bg-[#f5f7f9] p-7 sm:p-9"
                    >
                        <p
                            class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                        >
                            {{ industry.pricing.label }}
                        </p>
                        <div class="mt-6 grid gap-6 sm:grid-cols-2">
                            <div>
                                <p
                                    class="text-3xl font-black tracking-tight text-[#0b2545] md:text-4xl"
                                >
                                    {{ industry.pricing.rate }}
                                </p>
                                <p class="mt-1 text-sm text-[#4b6074]">
                                    {{ industry.pricing.rate_label }}
                                </p>
                            </div>
                            <div>
                                <p
                                    class="text-3xl font-black tracking-tight text-[#0b2545] md:text-4xl"
                                >
                                    {{ industry.pricing.monthly }}
                                </p>
                                <p class="mt-1 text-sm text-[#4b6074]">
                                    {{ industry.pricing.monthly_label }}
                                </p>
                            </div>
                        </div>
                        <p
                            class="mt-6 border-t border-[#dfe4e9] pt-5 text-sm leading-6 text-[#33475b]"
                        >
                            {{ industry.pricing.note }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- WORKFLOWS -->
            <section
                v-if="industry.workflows"
                class="bg-[#f5f7f9] py-16 lg:py-20"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ industry.workflows.heading }}
                    </h2>
                    <ul
                        data-stagger-group
                        class="stagger-grid mt-8 grid gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <li
                            v-for="(item, index) in industry.workflows.items"
                            :key="item"
                            :style="{ '--stagger-delay': `${index * 50}ms` }"
                            class="stagger-item flex gap-3"
                        >
                            <span
                                class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                            >
                                <Check class="h-3 w-3" />
                            </span>
                            <span class="text-sm leading-6 text-[#33475b]">
                                {{ item }}
                            </span>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- SYSTEMS -->
            <section v-if="industry.systems" class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ industry.systems.heading }}
                        </h2>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ industry.systems.text }}
                        </p>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-8 flex flex-wrap gap-2.5"
                    >
                        <span
                            v-for="(system, index) in industry.systems.items"
                            :key="system"
                            :style="{ '--stagger-delay': `${index * 40}ms` }"
                            class="stagger-item rounded-full border border-[#dfe4e9] bg-[#f5f7f9] px-4 py-2 text-sm font-bold text-[#2b415b]"
                        >
                            {{ system }}
                        </span>
                    </div>
                    <p class="mt-6 max-w-3xl text-xs leading-6 text-[#7d8a9a]">
                        {{ industry.systems.disclaimer }}
                    </p>
                </div>
            </section>

            <!-- KPIS -->
            <section
                v-if="industry.kpis"
                class="relative overflow-hidden bg-[#0b2545] py-16 text-white lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <div
                            class="grid h-12 w-12 place-items-center rounded-xl bg-[#7bc043]/15 text-[#7bc043]"
                        >
                            <Target class="h-6 w-6" />
                        </div>
                        <h2
                            class="mt-5 text-2xl font-black tracking-tight md:text-3xl"
                        >
                            {{ industry.kpis.heading }}
                        </h2>
                        <p
                            class="mt-4 text-sm leading-7 text-white/75 md:text-base"
                        >
                            {{ industry.kpis.text }}
                        </p>
                    </div>
                    <ul
                        data-stagger-group
                        class="stagger-grid mt-8 grid gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <li
                            v-for="(item, index) in industry.kpis.items"
                            :key="item"
                            :style="{ '--stagger-delay': `${index * 50}ms` }"
                            class="stagger-item flex gap-3"
                        >
                            <span
                                class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]/20 text-[#7bc043]"
                            >
                                <Check class="h-3 w-3" />
                            </span>
                            <span class="text-sm leading-6 text-white/85">
                                {{ item }}
                            </span>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- TEAM STRUCTURES -->
            <section v-if="industry.teams" class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ industry.teams.heading }}
                    </h2>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 lg:grid-cols-3"
                    >
                        <article
                            v-for="(tier, index) in industry.teams.tiers"
                            :key="tier.title"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            :class="[
                                'stagger-item mk-lift flex flex-col rounded-2xl border p-7',
                                index === 1
                                    ? 'border-[#7bc043] bg-[#f7fbf3]'
                                    : 'border-[#eceee6] bg-white',
                            ]"
                        >
                            <h3
                                class="text-lg font-black tracking-tight text-[#0b2545]"
                            >
                                {{ tier.title }}
                            </h3>
                            <ul class="mt-5 flex-1 space-y-2.5">
                                <li
                                    v-for="role in tier.roles"
                                    :key="role"
                                    class="flex gap-3 text-sm leading-6 text-[#33475b]"
                                >
                                    <span
                                        class="mt-1 grid h-4 w-4 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                                    >
                                        <Check class="h-2.5 w-2.5" />
                                    </span>
                                    {{ role }}
                                </li>
                            </ul>
                            <p
                                v-if="tier.note"
                                class="mt-5 border-t border-[#eceee6] pt-4 text-xs leading-6 text-[#7d8a9a]"
                            >
                                {{ tier.note }}
                            </p>
                        </article>
                    </div>
                    <p class="mt-6 max-w-3xl text-xs leading-6 text-[#7d8a9a]">
                        {{ industry.teams.note }}
                    </p>
                </div>
            </section>

            <!-- CASE STUDY -->
            <section
                v-if="industry.case_study"
                class="bg-[#f5f7f9] py-16 lg:py-20"
            >
                <div class="mx-auto max-w-3xl px-5 lg:px-8">
                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        In practice
                    </p>
                    <h2
                        class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ industry.case_study.heading }}
                    </h2>
                    <p
                        v-for="paragraph in industry.case_study.paragraphs"
                        :key="paragraph"
                        class="mt-5 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                    >
                        {{ paragraph }}
                    </p>
                    <a
                        v-if="
                            industry.case_study.cta_url &&
                            industry.case_study.cta_label
                        "
                        :href="industry.case_study.cta_url"
                        class="group mt-7 inline-flex items-center gap-2 text-sm font-bold text-[#7bc043] transition hover:text-[#69a935]"
                    >
                        {{ industry.case_study.cta_label }}
                        <ArrowRight
                            class="h-4 w-4 transition group-hover:translate-x-0.5"
                        />
                    </a>
                </div>
            </section>

            <!-- HOW IT WORKS -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ processSection.heading }}
                    </h2>
                    <ol
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-5"
                    >
                        <li
                            v-for="(step, index) in processSection.steps"
                            :key="step.title"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift group rounded-xl border border-[#eceee6] bg-white p-6 hover:border-[#7bc043]/60"
                        >
                            <span
                                class="grid h-9 w-9 place-items-center rounded-full bg-[#0b2545] text-sm font-black text-white transition duration-300 group-hover:scale-110 group-hover:bg-[#7bc043]"
                            >
                                {{ index + 1 }}
                            </span>
                            <h3
                                class="mt-4 text-base font-black text-[#0b2545]"
                            >
                                {{ step.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ step.text }}
                            </p>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- FAQ -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ faqSection.heading }}
                    </h2>
                    <div data-stagger-group class="stagger-grid mt-8 space-y-3">
                        <div
                            v-for="(item, index) in faqSection.items"
                            :key="item.question"
                            :style="{ '--stagger-delay': `${index * 60}ms` }"
                            class="stagger-item overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                        >
                            <button
                                type="button"
                                :aria-expanded="openFaq === index"
                                class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left transition hover:bg-[#fafbf8]"
                                @click="toggleFaq(index)"
                            >
                                <span
                                    class="text-base font-bold text-[#0b2545]"
                                >
                                    {{ item.question }}
                                </span>
                                <span
                                    :class="[
                                        'grid h-8 w-8 shrink-0 place-items-center rounded-full transition',
                                        openFaq === index
                                            ? 'bg-[#7bc043] text-white'
                                            : 'bg-[#edf7e8] text-[#7bc043]',
                                    ]"
                                >
                                    <Minus
                                        v-if="openFaq === index"
                                        class="h-4 w-4"
                                    />
                                    <Plus v-else class="h-4 w-4" />
                                </span>
                            </button>
                            <div
                                v-show="openFaq === index"
                                class="px-6 pb-6 text-sm leading-7 text-[#4b6074]"
                            >
                                {{ item.answer }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CTA -->
            <section class="bg-white py-16 lg:py-20">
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
                            class="relative mx-auto flex max-w-3xl flex-col items-center text-center"
                        >
                            <h2
                                class="text-3xl leading-tight font-black tracking-tight md:text-4xl"
                            >
                                {{ industry.cta.heading }}
                            </h2>
                            <p
                                class="mt-5 text-base leading-7 text-white/75 md:text-lg md:leading-8"
                            >
                                {{ industry.cta.text }}
                            </p>
                            <div
                                class="mt-9 flex w-full flex-col gap-3 sm:w-auto sm:flex-row"
                            >
                                <button
                                    type="button"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                    @click="openEnquiry()"
                                >
                                    {{ industry.cta.primary }}
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </button>
                                <Link
                                    v-if="industry.cta.secondary"
                                    :href="contact.url()"
                                    class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-white/10"
                                >
                                    {{ industry.cta.secondary }}
                                </Link>
                            </div>
                            <p
                                v-if="industry.cta.note"
                                class="mt-5 text-sm text-white/65"
                            >
                                {{ industry.cta.note }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ENQUIRY FORM: opened by the booking buttons -->
            <EnquiryDialog
                v-model:open="enquiryOpen"
                :title="shared.form.heading"
                :description="shared.form.text"
            >
                <IndustryStaffingForm
                    class="border-0! p-0! lg:p-0!"
                    :industries="industryOptions"
                    :default-industry="industry.consultation_industry"
                    :heading="shared.form.heading"
                    :text="shared.form.text"
                    :submit-label="shared.form.submit"
                    :confirmation="shared.form.confirmation"
                    :preset-position="presetPosition"
                />
            </EnquiryDialog>

            <!-- RELATED -->
            <section class="border-t border-[#eceee6] bg-white py-14 lg:py-16">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                    >
                        Explore more
                    </h2>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <Link
                            v-for="(page, index) in related"
                            :key="page.slug"
                            :href="`/services/${page.slug}`"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift group overflow-hidden rounded-xl border border-[#eceee6] bg-white hover:border-[#7bc043]/60"
                        >
                            <div
                                class="aspect-[16/9] overflow-hidden bg-[#0b2545]"
                            >
                                <OptimizedPicture
                                    :src="page.photo"
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                                    class="mk-zoom h-full w-full object-cover"
                                />
                            </div>
                            <div class="p-6">
                                <p
                                    class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                                >
                                    {{ page.label }}
                                </p>
                                <p
                                    class="mt-2 text-base leading-6 font-bold text-[#0b2545]"
                                >
                                    {{ page.headline }}
                                </p>
                            </div>
                        </Link>
                        <Link
                            :href="security.url()"
                            class="stagger-item mk-lift group flex flex-col justify-end rounded-xl border border-[#eceee6] bg-[#f7fbf3] p-6 hover:border-[#7bc043]/60"
                            :style="{
                                '--stagger-delay': `${related.length * 90}ms`,
                            }"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Due diligence
                            </p>
                            <p
                                class="mt-2 text-base leading-6 font-bold text-[#0b2545]"
                            >
                                Security, Reliability &amp; Compliance
                            </p>
                        </Link>
                    </div>
                    <div
                        class="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-center text-sm font-bold"
                    >
                        <a
                            href="tel:+12815457685"
                            class="inline-flex items-center gap-2 text-[#0b2545] transition hover:text-[#7bc043]"
                        >
                            <Phone class="h-4 w-4 text-[#7bc043]" />
                            +1 (281) 545-7685
                        </a>
                        <Link
                            :href="services.url()"
                            class="text-[#7bc043] transition hover:text-[#69a935]"
                        >
                            All services
                        </Link>
                        <Link
                            :href="contact.url()"
                            class="text-[#7bc043] transition hover:text-[#69a935]"
                        >
                            Contact us
                        </Link>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    Briefcase,
    Building2,
    Check,
    ChevronRight,
    ClipboardList,
    Minus,
    Plus,
    ShieldCheck,
    UserCheck,
    Zap,
} from 'lucide-vue-next';
import { ref } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import HeroHeadline from '@/components/marketing/HeroHeadline.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import RoleStaffingForm from '@/components/marketing/RoleStaffingForm.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { Choice } from '@/lib/forms';
import { contact, home, readinessAssessment, security } from '@/routes';

type List = { title: string; intro?: string; items: string[] };
type Note = { title: string; text: string };

type Step = {
    number: string;
    stage: string;
    heading: string;
    paragraphs: string[];
    lists: List[];
    notes: Note[];
    cta: { label: string; route: string } | null;
};

defineProps<{
    content: {
        hero: {
            eyebrow: string;
            headline: string;
            highlight: string | null;
            paragraphs: string[];
            primary_cta: string;
            secondary_cta: string;
            trust_line: string;
        };
        timeline: {
            eyebrow: string;
            heading: string;
            paragraphs: string[];
            columns: string[];
            rows: { step: string; stage: string; timing: string }[];
            disclaimer: string;
        };
        steps: Step[];
        employment: {
            eyebrow: string;
            heading: string;
            paragraphs: string[];
            control: {
                heading: string;
                intro: string;
                items: string[];
                note: string;
            };
        };
        performance: {
            heading: string;
            paragraphs: string[];
            lists: List[];
            note: string;
        };
        departure: {
            heading: string;
            paragraphs: string[];
            lists: List[];
            note: string;
            absence: { heading: string; paragraphs: string[] };
        };
        replacement: {
            heading: string;
            paragraphs: string[];
            lists: List[];
            closing: string;
            note: string;
        };
        risk_controls: {
            eyebrow: string;
            heading: string;
            cards: { title: string; text: string }[];
        };
        ramp_up: {
            eyebrow: string;
            heading: string;
            phases: { title: string; subtitle: string; items: string[] }[];
            note: string;
        };
        cadence: {
            heading: string;
            columns: string[];
            rows: { frequency: string; activity: string }[];
            text: string;
        };
        faqs: { question: string; answer: string }[];
        cta: {
            heading: string;
            text: string;
            primary: string;
            secondary: string;
            note: string;
        };
        form: {
            heading: string;
            text: string;
            submit: string;
            consent: string;
            confirmation: string;
        };
    };
    industries: Choice[];
    engagementTypes: Choice[];
}>();

const heroPhoto = '/how-it-works.jpg';

/** One icon per risk-control card, in the order the cards are configured. */
const riskIcons = [
    UserCheck,
    ClipboardList,
    Building2,
    Zap,
    BarChart3,
    Briefcase,
];

/** Delay between cards as a grid staggers into view. */
const stagger = (index: number) => ({ '--stagger-delay': `${index * 90}ms` });

const openFaq = ref<number | null>(0);
const toggleFaq = (index: number) => {
    openFaq.value = openFaq.value === index ? null : index;
};
</script>

<template>
    <MarketingLayout
        title="How Offshore Staffing Works | CorePathBPO"
        description="See how CorePathBPO defines your role, recruits candidates, coordinates interviews, establishes employment, supports onboarding, and manages ongoing offshore staffing."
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
                    class="mk-spin-slow pointer-events-none absolute right-1/3 -bottom-20 h-72 w-72 opacity-15"
                />

                <div
                    class="relative mx-auto w-full max-w-7xl px-5 pt-36 pb-16 text-white lg:px-8 lg:pt-44 lg:pb-24"
                >
                    <nav
                        class="mk-enter flex items-center gap-2 text-xs font-bold tracking-wider text-white/50 uppercase"
                        style="--enter-delay: 0ms"
                        aria-label="Breadcrumb"
                    >
                        <Link
                            :href="home.url()"
                            class="transition hover:text-white"
                        >
                            Home
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">How It Works</span>
                    </nav>

                    <p
                        class="mk-enter mt-7 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        style="--enter-delay: 100ms"
                    >
                        {{ content.hero.eyebrow }}
                    </p>
                    <h1
                        class="mk-enter mt-4 max-w-4xl text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        style="--enter-delay: 200ms"
                    >
                        <HeroHeadline
                            :text="content.hero.headline"
                            :highlight="content.hero.highlight"
                        />
                    </h1>
                    <p
                        v-for="(paragraph, index) in content.hero.paragraphs"
                        :key="paragraph"
                        :style="{ '--enter-delay': `${320 + index * 80}ms` }"
                        class="mk-enter mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        {{ paragraph }}
                    </p>

                    <div
                        class="mk-enter mt-9 flex flex-col gap-3 sm:flex-row"
                        style="--enter-delay: 480ms"
                    >
                        <Link
                            :href="contact.url()"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                        >
                            {{ content.hero.primary_cta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </Link>
                        <a
                            href="#staffing-assessment"
                            class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/10"
                        >
                            {{ content.hero.secondary_cta }}
                        </a>
                    </div>

                    <p
                        class="mk-enter mt-8 text-xs font-bold tracking-wider text-white/50 uppercase"
                        style="--enter-delay: 580ms"
                    >
                        {{ content.hero.trust_line }}
                    </p>
                </div>
            </section>

            <!-- TIMELINE OVERVIEW -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-8 bottom-14 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-5xl px-5 lg:px-8">
                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ content.timeline.eyebrow }}
                    </p>
                    <h2
                        class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ content.timeline.heading }}
                    </h2>
                    <p
                        v-for="paragraph in content.timeline.paragraphs"
                        :key="paragraph"
                        class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                    >
                        {{ paragraph }}
                    </p>

                    <div
                        class="mt-8 overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                    >
                        <div class="overflow-x-auto">
                            <table
                                class="w-full min-w-[640px] text-left text-sm"
                            >
                                <thead>
                                    <tr class="bg-[#0b2545] text-white">
                                        <th
                                            v-for="(column, at) in content
                                                .timeline.columns"
                                            :key="column"
                                            :class="[
                                                'px-5 py-4 text-xs font-bold tracking-wider uppercase',
                                                at ===
                                                content.timeline.columns
                                                    .length -
                                                    1
                                                    ? 'bg-[#7bc043]'
                                                    : '',
                                            ]"
                                        >
                                            {{ column }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#eceee6]">
                                    <tr
                                        v-for="row in content.timeline.rows"
                                        :key="row.step"
                                    >
                                        <td
                                            class="px-5 py-4 font-black text-[#7bc043]"
                                        >
                                            {{ row.step }}
                                        </td>
                                        <td
                                            class="px-5 py-4 font-bold text-[#0b2545]"
                                        >
                                            {{ row.stage }}
                                        </td>
                                        <td
                                            class="bg-[#edf7e8] px-5 py-4 whitespace-nowrap text-[#0b2545]"
                                        >
                                            {{ row.timing }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <p class="mt-6 text-xs leading-6 text-[#7d8a9a]">
                        {{ content.timeline.disclaimer }}
                    </p>
                </div>
            </section>

            <!-- THE SIX STEPS -->
            <section
                v-for="(step, index) in content.steps"
                :id="`step-${step.number}`"
                :key="step.number"
                :class="[
                    'relative scroll-mt-24 overflow-hidden py-16 lg:py-20',
                    index % 2 === 0 ? 'bg-[#f5f7f9]' : 'bg-white',
                ]"
            >
                <!--
                    Six sections rendered from one template, so the decor
                    alternates with the index instead of repeating the same
                    corner six times down the page.
                -->
                <DecorShape
                    :variant="index % 2 === 0 ? 'dots' : 'plus'"
                    color="#7bc043"
                    :class="[
                        'pointer-events-none absolute h-28 w-28 opacity-25',
                        index % 2 === 0
                            ? 'mk-float top-14 right-8'
                            : 'mk-float-alt top-12 left-6',
                    ]"
                />
                <DecorShape
                    :variant="index % 2 === 0 ? 'rings' : 'blob'"
                    color="#7bc043"
                    :class="[
                        'pointer-events-none absolute',
                        index % 2 === 0
                            ? 'mk-spin-slow -bottom-20 -left-16 h-72 w-72 opacity-15'
                            : 'mk-pulse-soft -right-16 -bottom-24 h-64 w-64 opacity-10',
                    ]"
                />
                <div class="relative mx-auto max-w-6xl px-5 lg:px-8">
                    <div class="flex items-center gap-4">
                        <span
                            class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[#0b2545] text-sm font-black text-white"
                        >
                            {{ step.number }}
                        </span>
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ step.stage }}
                        </p>
                    </div>

                    <h2
                        class="mt-6 max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ step.heading }}
                    </h2>
                    <p
                        v-for="paragraph in step.paragraphs"
                        :key="paragraph"
                        class="mt-4 max-w-3xl text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                    >
                        {{ paragraph }}
                    </p>

                    <div
                        v-if="step.lists.length"
                        data-stagger-group
                        :class="[
                            'stagger-grid',
                            'mt-9 grid gap-6',
                            step.lists.length === 1
                                ? 'md:grid-cols-1'
                                : step.lists.length === 2
                                  ? 'md:grid-cols-2'
                                  : 'md:grid-cols-2 lg:grid-cols-3',
                        ]"
                    >
                        <div
                            v-for="(list, listIndex) in step.lists"
                            :key="list.title"
                            :style="stagger(listIndex)"
                            class="stagger-item mk-lift rounded-xl border border-[#eceee6] bg-white p-7 hover:border-[#7bc043]/60"
                        >
                            <h3 class="font-black text-[#0b2545]">
                                {{ list.title }}
                            </h3>
                            <p
                                v-if="list.intro"
                                class="mt-2 text-sm leading-6 text-[#4b6074]"
                            >
                                {{ list.intro }}
                            </p>
                            <ul
                                :class="[
                                    'mt-5 gap-x-8 gap-y-3',
                                    step.lists.length === 1
                                        ? 'grid sm:grid-cols-2 lg:grid-cols-3'
                                        : 'space-y-3',
                                ]"
                            >
                                <li
                                    v-for="item in list.items"
                                    :key="item"
                                    class="flex items-start gap-3 text-sm leading-6 text-[#4b6074]"
                                >
                                    <Check
                                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div
                        v-if="step.notes.length"
                        data-stagger-group
                        class="stagger-grid mt-8 grid gap-5 md:grid-cols-2"
                    >
                        <div
                            v-for="(note, noteIndex) in step.notes"
                            :key="note.title"
                            :style="stagger(noteIndex)"
                            class="stagger-item rounded-xl border-l-4 border-[#7bc043] bg-[#edf7e8] px-6 py-5"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                            >
                                {{ note.title }}
                            </p>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ note.text }}
                            </p>
                        </div>
                    </div>

                    <Link
                        v-if="step.cta"
                        :href="contact.url()"
                        class="group mt-8 inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                    >
                        {{ step.cta.label }}
                        <ArrowRight
                            class="h-4 w-4 transition group-hover:translate-x-0.5"
                        />
                    </Link>
                </div>
            </section>

            <!-- EMPLOYMENT STRUCTURE -->
            <section
                class="relative overflow-hidden bg-[#0b2545] py-16 text-white lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-20 -right-20 h-80 w-80 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute bottom-10 left-8 h-24 w-24 opacity-20"
                />
                <div class="relative mx-auto max-w-6xl px-5 lg:px-8">
                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ content.employment.eyebrow }}
                    </p>
                    <h2
                        class="mt-3 text-2xl font-black tracking-tight md:text-3xl"
                    >
                        {{ content.employment.heading }}
                    </h2>
                    <div class="mt-6 grid gap-10 lg:grid-cols-2">
                        <div>
                            <p
                                v-for="paragraph in content.employment
                                    .paragraphs"
                                :key="paragraph"
                                class="mt-4 text-sm leading-7 text-white/75 md:text-base md:leading-8"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                        <div
                            class="rounded-2xl border border-white/15 bg-white/5 p-8"
                        >
                            <h3 class="text-lg font-black">
                                {{ content.employment.control.heading }}
                            </h3>
                            <p class="mt-3 text-sm text-white/60">
                                {{ content.employment.control.intro }}
                            </p>
                            <ul
                                data-stagger-group
                                class="stagger-grid mt-5 grid gap-3 sm:grid-cols-2"
                            >
                                <li
                                    v-for="(item, index) in content.employment
                                        .control.items"
                                    :key="item"
                                    :style="stagger(index)"
                                    class="stagger-item flex items-start gap-3 text-sm leading-6 text-white/75"
                                >
                                    <Check
                                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                            <p class="mt-6 text-xs leading-6 text-white/50">
                                {{ content.employment.control.note }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PERFORMANCE, DEPARTURE, REPLACEMENT -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-14 right-8 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-16 h-64 w-64 opacity-10"
                />
                <div
                    class="relative mx-auto flex max-w-5xl flex-col gap-14 px-5 lg:px-8"
                >
                    <!-- PERFORMANCE -->
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ content.performance.heading }}
                        </h2>
                        <p
                            v-for="paragraph in content.performance.paragraphs"
                            :key="paragraph"
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            {{ paragraph }}
                        </p>
                        <div
                            data-stagger-group
                            class="stagger-grid mt-7 grid gap-6 md:grid-cols-2"
                        >
                            <div
                                v-for="(list, index) in content.performance
                                    .lists"
                                :key="list.title"
                                :style="stagger(index)"
                                class="stagger-item mk-lift rounded-xl border border-[#eceee6] bg-[#fafbf8] p-7 hover:border-[#7bc043]/60"
                            >
                                <h3 class="font-black text-[#0b2545]">
                                    {{ list.title }}
                                </h3>
                                <ul class="mt-5 space-y-3">
                                    <li
                                        v-for="item in list.items"
                                        :key="item"
                                        class="flex items-start gap-3 text-sm leading-6 text-[#4b6074]"
                                    >
                                        <Check
                                            class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                        />
                                        {{ item }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <p class="mt-6 text-xs leading-6 text-[#7d8a9a]">
                            {{ content.performance.note }}
                        </p>
                    </div>

                    <!-- RESIGNATION AND ABSENCE -->
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ content.departure.heading }}
                        </h2>
                        <p
                            v-for="paragraph in content.departure.paragraphs"
                            :key="paragraph"
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            {{ paragraph }}
                        </p>
                        <div
                            v-for="list in content.departure.lists"
                            :key="list.title"
                            class="mt-7 rounded-xl border border-[#eceee6] bg-[#fafbf8] p-7"
                        >
                            <h3 class="font-black text-[#0b2545]">
                                {{ list.title }}
                            </h3>
                            <ul
                                class="mt-5 grid gap-x-8 gap-y-3 sm:grid-cols-2"
                            >
                                <li
                                    v-for="item in list.items"
                                    :key="item"
                                    class="flex items-start gap-3 text-sm leading-6 text-[#4b6074]"
                                >
                                    <Check
                                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                        <p class="mt-6 text-xs leading-6 text-[#7d8a9a]">
                            {{ content.departure.note }}
                        </p>

                        <h3
                            class="mt-10 text-lg font-black tracking-tight text-[#0b2545]"
                        >
                            {{ content.departure.absence.heading }}
                        </h3>
                        <p
                            v-for="paragraph in content.departure.absence
                                .paragraphs"
                            :key="paragraph"
                            class="mt-3 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ paragraph }}
                        </p>
                    </div>

                    <!-- REPLACEMENT -->
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ content.replacement.heading }}
                        </h2>
                        <p
                            v-for="paragraph in content.replacement.paragraphs"
                            :key="paragraph"
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            {{ paragraph }}
                        </p>
                        <div
                            v-for="list in content.replacement.lists"
                            :key="list.title"
                            class="mt-7 rounded-xl border border-[#eceee6] bg-[#fafbf8] p-7"
                        >
                            <h3 class="font-black text-[#0b2545]">
                                {{ list.title }}
                            </h3>
                            <ul
                                class="mt-5 grid gap-x-8 gap-y-3 sm:grid-cols-2"
                            >
                                <li
                                    v-for="item in list.items"
                                    :key="item"
                                    class="flex items-start gap-3 text-sm leading-6 text-[#4b6074]"
                                >
                                    <Check
                                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                        <p
                            class="mt-6 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ content.replacement.closing }}
                        </p>
                        <p class="mt-4 text-xs leading-6 text-[#7d8a9a]">
                            {{ content.replacement.note }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- RISK CONTROLS -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-14 left-6 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="blob"
                    color="#0b2545"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-12 h-64 w-64 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ content.risk_controls.eyebrow }}
                    </p>
                    <h2
                        class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ content.risk_controls.heading }}
                    </h2>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(card, index) in content.risk_controls.cards"
                            :key="card.title"
                            :style="stagger(index)"
                            class="stagger-item mk-lift group rounded-xl border border-[#eceee6] bg-white p-7 hover:border-[#7bc043]/60"
                        >
                            <div
                                class="mk-icon-pop grid h-11 w-11 place-items-center rounded-full bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component
                                    :is="riskIcons[index] ?? ShieldCheck"
                                    class="h-5 w-5"
                                />
                            </div>
                            <h3 class="mt-5 font-black text-[#0b2545]">
                                {{ card.title }}
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                {{ card.text }}
                            </p>
                        </article>
                    </div>

                    <Link
                        :href="security.url()"
                        class="group mt-8 inline-flex items-center gap-2 text-sm font-black text-[#0b2545] transition hover:text-[#69a935]"
                    >
                        Read how we protect client data and keep the office
                        running
                        <ArrowRight
                            class="h-4 w-4 text-[#7bc043] transition group-hover:translate-x-0.5"
                        />
                    </Link>
                </div>
            </section>

            <!-- FIRST 90 DAYS -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-10 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="dots"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-12 left-6 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ content.ramp_up.eyebrow }}
                    </p>
                    <h2
                        class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ content.ramp_up.heading }}
                    </h2>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-6 lg:grid-cols-3"
                    >
                        <div
                            v-for="(phase, index) in content.ramp_up.phases"
                            :key="phase.title"
                            :style="stagger(index)"
                            class="stagger-item mk-lift rounded-xl border border-[#eceee6] bg-[#fafbf8] p-7 hover:border-[#7bc043]/60"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                {{ phase.title }}
                            </p>
                            <h3 class="mt-2 font-black text-[#0b2545]">
                                {{ phase.subtitle }}
                            </h3>
                            <ul class="mt-5 space-y-3">
                                <li
                                    v-for="item in phase.items"
                                    :key="item"
                                    class="flex items-start gap-3 text-sm leading-6 text-[#4b6074]"
                                >
                                    <Check
                                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <p class="mt-7 text-xs leading-6 text-[#7d8a9a]">
                        {{ content.ramp_up.note }}
                    </p>
                </div>
            </section>

            <!-- MANAGEMENT CADENCE -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -left-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-8 bottom-12 h-28 w-28 opacity-20"
                />
                <div class="relative mx-auto max-w-5xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ content.cadence.heading }}
                    </h2>

                    <div
                        class="mt-8 overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                    >
                        <div class="overflow-x-auto">
                            <table
                                class="w-full min-w-[560px] text-left text-sm"
                            >
                                <thead>
                                    <tr class="bg-[#0b2545] text-white">
                                        <th
                                            v-for="column in content.cadence
                                                .columns"
                                            :key="column"
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            {{ column }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#eceee6]">
                                    <tr
                                        v-for="row in content.cadence.rows"
                                        :key="row.frequency"
                                    >
                                        <td
                                            class="px-5 py-4 font-bold text-[#0b2545]"
                                        >
                                            {{ row.frequency }}
                                        </td>
                                        <td class="px-5 py-4 text-[#4b6074]">
                                            {{ row.activity }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <p
                        class="mt-6 text-sm leading-7 text-[#4b6074] md:text-base"
                    >
                        {{ content.cadence.text }}
                    </p>
                </div>
            </section>

            <!-- FAQ -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-10 bottom-16 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-4xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        Questions about the process
                    </h2>
                    <div data-stagger-group class="stagger-grid mt-8 space-y-3">
                        <div
                            v-for="(item, index) in content.faqs"
                            :key="item.question"
                            :style="stagger(index)"
                            class="stagger-item overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                        >
                            <button
                                type="button"
                                :aria-expanded="openFaq === index"
                                class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left transition hover:bg-[#fafbf8]"
                                @click="toggleFaq(index)"
                            >
                                <span
                                    class="text-base font-bold text-[#0b2545] md:text-lg"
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
                                class="px-6 pb-6 text-sm leading-7 text-[#4b6074] md:text-base"
                            >
                                {{ item.answer }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- STAFFING ASSESSMENT FORM -->
            <section
                id="staffing-assessment"
                class="relative scroll-mt-24 overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-10 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-20 -left-12 h-56 w-56 opacity-10"
                />
                <div class="relative mx-auto max-w-4xl px-5 lg:px-8">
                    <RoleStaffingForm
                        :industries="industries"
                        :engagement-types="engagementTypes"
                        default-industry=""
                        default-position=""
                        :heading="content.form.heading"
                        :text="content.form.text"
                        :submit-label="content.form.submit"
                        :consent="content.form.consent"
                        :confirmation="content.form.confirmation"
                    />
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
                                    {{ content.cta.heading }}
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    {{ content.cta.text }}
                                </p>
                                <p class="mt-4 text-xs text-white/50">
                                    {{ content.cta.note }}
                                </p>
                            </div>
                            <div
                                class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row lg:shrink-0"
                            >
                                <Link
                                    :href="contact.url()"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                >
                                    {{ content.cta.primary }}
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </Link>
                                <Link
                                    :href="readinessAssessment.url()"
                                    class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-white/10"
                                >
                                    {{ content.cta.secondary }}
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

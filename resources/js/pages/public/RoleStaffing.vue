<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Clock,
    ArrowRight,
    Check,
    ChevronRight,
    Info,
    Minus,
    Network,
    Phone,
    Plus,
    Target,
    X,
} from 'lucide-vue-next';
import { ref } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import EnquiryDialog from '@/components/marketing/EnquiryDialog.vue';
import HeroHeadline from '@/components/marketing/HeroHeadline.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import RoleStaffingForm from '@/components/marketing/RoleStaffingForm.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { Choice } from '@/lib/forms';
import { contact, home, services } from '@/routes';
import * as blog from '@/routes/blog';

type Listed = { heading: string; items: string[] };

type Role = {
    slug: string;
    label: string;
    /** This page's hero, and its card on /services. */
    photo: { hero: string; card: string; alt: string };
    consultation_industry: string;
    industry_page: string | null;
    industry_label: string | null;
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
    /** The positions the page staffs, where it covers more than one title. */
    titles?: Listed;
    problem: { heading: string; text: string | null; points: string[] };
    responsibilities: Listed;
    qualifications: Listed;
    systems: Listed;
    kpis: Listed;
    reporting: { heading: string; text: string; points: string[] };
    compliance_note: string | null;
    cta: { heading: string; button: string };
};

defineProps<{
    role: Role;
    shared: {
        model: { heading: string; text: string };
        process: { heading: string; steps: { title: string; text: string }[] };
        faq: { heading: string; items: { question: string; answer: string }[] };
        form: {
            heading: string;
            text: string;
            submit: string;
            consent: string;
            confirmation: string;
        };
        systems_disclaimer: string;
    };
    related: {
        slug: string;
        label: string;
        description: string;
        photo: string;
    }[];
    industryOptions: Choice[];
    engagementTypes: Choice[];
}>();

const openFaq = ref<number | null>(0);
const toggleFaq = (index: number) => {
    openFaq.value = openFaq.value === index ? null : index;
};

/** The booking buttons open the enquiry form in a pop-up rather than scrolling to it. */
const enquiryOpen = ref(false);
const openEnquiry = () => {
    enquiryOpen.value = true;
};
</script>

<template>
    <MarketingLayout
        :title="`Hire an Offshore ${role.label} | CorePathBPO`"
        :description="role.hero.text"
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section
                class="relative flex min-h-[50vh] items-end overflow-hidden bg-[#0b2545]"
            >
                <OptimizedPicture
                    :src="role.photo.hero"
                    alt=""
                    fetchpriority="high"
                    class="mk-kenburns absolute inset-0 h-full w-full object-cover"
                    :style="{ objectPosition: '100% 45%' }"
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
                <div
                    class="relative mx-auto w-full max-w-7xl px-5 pt-36 pb-16 text-white lg:px-8 lg:pt-44 lg:pb-24"
                >
                    <nav
                        class="flex flex-wrap items-center gap-2 text-xs font-bold tracking-wider text-white/50 uppercase"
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
                        <span class="text-white">{{ role.label }}</span>
                    </nav>

                    <p
                        class="mk-enter mt-7 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ role.hero.eyebrow }}
                    </p>
                    <h1
                        class="mk-enter mt-4 max-w-3xl text-4xl leading-[1.05] font-black tracking-tight md:text-5xl"
                        style="--enter-delay: 100ms"
                    >
                        <HeroHeadline
                            :text="role.hero.headline"
                            :highlight="role.hero.highlight"
                        />
                    </h1>
                    <p
                        class="mk-enter mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                        style="--enter-delay: 200ms"
                    >
                        {{ role.hero.text }}
                    </p>
                    <p
                        class="mk-enter mt-4 flex max-w-2xl items-start gap-2.5 rounded-lg border border-white/15 bg-white/5 px-4 py-3 text-sm leading-6 text-white/90"
                        style="--enter-delay: 280ms"
                    >
                        <Clock class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]" />
                        {{ role.hero.availability }}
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
                            {{ role.hero.primary_cta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </button>
                        <Link
                            :href="contact.url()"
                            class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 bg-white/5 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/15"
                        >
                            {{ role.hero.secondary_cta }}
                        </Link>
                    </div>
                </div>
            </section>

            <!-- TITLES -->
            <section
                v-if="role.titles"
                class="border-b border-[#eceee6] bg-white pt-12 pb-4 lg:pt-14"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                    >
                        {{ role.titles.heading }}
                    </h2>
                    <ul
                        data-stagger-group
                        class="stagger-grid mt-4 flex flex-wrap gap-2.5 pb-8"
                    >
                        <li
                            v-for="(title, index) in role.titles.items"
                            :key="title"
                            :style="{ '--stagger-delay': `${index * 50}ms` }"
                            class="stagger-item rounded-full border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-2 text-sm font-bold text-[#2b415b]"
                        >
                            {{ title }}
                        </li>
                    </ul>
                </div>
            </section>

            <!-- PROBLEM -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ role.problem.heading }}
                        </h2>
                        <p
                            v-if="role.problem.text"
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ role.problem.text }}
                        </p>
                    </div>
                    <ul
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-x-8 gap-y-4 md:grid-cols-2"
                    >
                        <li
                            v-for="(point, index) in role.problem.points"
                            :key="point"
                            :style="{ '--stagger-delay': `${index * 50}ms` }"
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

            <!-- RESPONSIBILITIES -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-8 hidden h-28 w-28 opacity-20 lg:block"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-12 h-64 w-64 opacity-10"
                />
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ role.responsibilities.heading }}
                    </h2>
                    <ul
                        data-stagger-group
                        class="stagger-grid mt-8 grid gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <li
                            v-for="(item, index) in role.responsibilities.items"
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

            <!-- QUALIFICATIONS + SYSTEMS -->
            <section class="bg-white py-16 lg:py-20">
                <div
                    class="mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-2 lg:gap-14 lg:px-8"
                >
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ role.qualifications.heading }}
                        </h2>
                        <ul
                            data-stagger-group
                            class="stagger-grid mt-7 space-y-3"
                        >
                            <li
                                v-for="(item, index) in role.qualifications
                                    .items"
                                :key="item"
                                :style="{
                                    '--stagger-delay': `${index * 50}ms`,
                                }"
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
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ role.systems.heading }}
                        </h2>
                        <div class="mt-7 flex flex-wrap gap-2.5">
                            <span
                                v-for="system in role.systems.items"
                                :key="system"
                                class="rounded-full border border-[#dfe4e9] bg-[#f5f7f9] px-4 py-2 text-sm font-bold text-[#2b415b]"
                            >
                                {{ system }}
                            </span>
                        </div>
                        <p class="mt-6 text-xs leading-6 text-[#7d8a9a]">
                            {{ shared.systems_disclaimer }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- KPIS -->
            <section
                class="relative overflow-hidden bg-[#0b2545] py-16 text-white lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="grid h-12 w-12 place-items-center rounded-xl bg-[#7bc043]/15 text-[#7bc043]"
                    >
                        <Target class="h-6 w-6" />
                    </div>
                    <h2
                        class="mt-5 max-w-3xl text-2xl font-black tracking-tight md:text-3xl"
                    >
                        {{ role.kpis.heading }}
                    </h2>
                    <ul
                        data-stagger-group
                        class="stagger-grid mt-8 grid gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <li
                            v-for="(item, index) in role.kpis.items"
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

            <!-- REPORTING STRUCTURE + STAFFING MODEL -->
            <section class="bg-white py-16 lg:py-20">
                <div
                    class="mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-2 lg:gap-14 lg:px-8"
                >
                    <div>
                        <div
                            class="grid h-12 w-12 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                        >
                            <Network class="h-6 w-6" />
                        </div>
                        <h2
                            class="mt-5 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ role.reporting.heading }}
                        </h2>
                        <p class="mt-4 text-sm leading-7 text-[#4b6074]">
                            {{ role.reporting.text }}
                        </p>
                        <ul
                            data-stagger-group
                            class="stagger-grid mt-6 space-y-3"
                        >
                            <li
                                v-for="(point, index) in role.reporting.points"
                                :key="point"
                                :style="{
                                    '--stagger-delay': `${index * 50}ms`,
                                }"
                                class="stagger-item flex gap-3"
                            >
                                <span
                                    class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                                >
                                    <Check class="h-3 w-3" />
                                </span>
                                <span class="text-sm leading-6 text-[#33475b]">
                                    {{ point }}
                                </span>
                            </li>
                        </ul>
                    </div>
                    <div
                        class="rounded-2xl border border-[#eceee6] bg-[#f5f7f9] p-8 lg:p-10"
                    >
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ shared.model.heading }}
                        </h2>
                        <p
                            class="mt-5 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            {{ shared.model.text }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- COMPLIANCE NOTE -->
            <section
                v-if="role.compliance_note"
                class="bg-white pb-16 lg:pb-20"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="flex gap-4 rounded-xl border border-[#e4d9b8] bg-[#fdf8e9] px-6 py-5"
                    >
                        <Info class="mt-0.5 h-5 w-5 shrink-0 text-[#a1801f]" />
                        <p class="text-sm leading-7 text-[#5c4a17]">
                            {{ role.compliance_note }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- HOW IT WORKS -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ shared.process.heading }}
                    </h2>
                    <ol
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-5"
                    >
                        <li
                            v-for="(step, index) in shared.process.steps"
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
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-8 bottom-20 hidden h-24 w-24 opacity-15 lg:block"
                />
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ shared.faq.heading }}
                    </h2>
                    <div data-stagger-group class="stagger-grid mt-8 space-y-3">
                        <div
                            v-for="(item, index) in shared.faq.items"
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
            <section class="bg-white pb-16 lg:pb-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="relative overflow-hidden rounded-2xl bg-[#0b2545] px-8 py-14 text-white sm:px-10 lg:px-16"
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
                                {{ role.cta.heading }}
                            </h2>
                            <div
                                class="mt-8 flex w-full flex-col gap-3 sm:w-auto sm:flex-row"
                            >
                                <button
                                    type="button"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                    @click="openEnquiry()"
                                >
                                    {{ role.cta.button }}
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </button>
                                <a
                                    href="tel:+12815457685"
                                    class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-white/10"
                                >
                                    <Phone class="h-4 w-4 text-[#7bc043]" />
                                    +1 (281) 545-7685
                                </a>
                            </div>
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
                <RoleStaffingForm
                    class="border-0! p-0! lg:p-0!"
                    :industries="industryOptions"
                    :engagement-types="engagementTypes"
                    :default-industry="role.consultation_industry"
                    :default-position="role.label"
                    :heading="shared.form.heading"
                    :text="shared.form.text"
                    :submit-label="shared.form.submit"
                    :consent="shared.form.consent"
                    :confirmation="shared.form.confirmation"
                />
            </EnquiryDialog>

            <!-- INTERNAL LINKS -->
            <section class="border-t border-[#eceee6] bg-white py-14 lg:py-16">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                    >
                        Related roles and reading
                    </h2>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <Link
                            v-for="(other, index) in related"
                            :key="other.slug"
                            :href="`/services/${other.slug}`"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift group overflow-hidden rounded-xl border border-[#eceee6] bg-white hover:border-[#7bc043]/60"
                        >
                            <div
                                class="aspect-[16/9] overflow-hidden bg-[#0b2545]"
                            >
                                <OptimizedPicture
                                    :src="other.photo"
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
                                    Related role
                                </p>
                                <p
                                    class="mt-2 text-base leading-6 font-bold text-[#0b2545]"
                                >
                                    {{ other.label }}
                                </p>
                            </div>
                        </Link>
                        <Link
                            v-if="role.industry_page"
                            :href="`/services/${role.industry_page}`"
                            class="stagger-item mk-lift group flex flex-col justify-end rounded-xl border border-[#eceee6] bg-[#f7fbf3] p-6 hover:border-[#7bc043]/60"
                            :style="{
                                '--stagger-delay': `${related.length * 90}ms`,
                            }"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Industry
                            </p>
                            <p
                                class="mt-2 text-base leading-6 font-bold text-[#0b2545]"
                            >
                                {{ role.industry_label }} Staffing
                            </p>
                        </Link>
                        <Link
                            :href="blog.index.url()"
                            class="stagger-item mk-lift group flex flex-col justify-end rounded-xl border border-[#eceee6] bg-[#f7fbf3] p-6 hover:border-[#7bc043]/60"
                            :style="{
                                '--stagger-delay': `${(related.length + 1) * 90}ms`,
                            }"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Reading
                            </p>
                            <p
                                class="mt-2 text-base leading-6 font-bold text-[#0b2545]"
                            >
                                Offshore staffing insights
                            </p>
                        </Link>
                    </div>
                    <div
                        class="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-center text-sm font-bold"
                    >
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

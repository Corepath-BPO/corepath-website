<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Check, ChevronRight, Phone } from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import HeroHeadline from '@/components/marketing/HeroHeadline.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import RoleStaffingForm from '@/components/marketing/RoleStaffingForm.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { Choice } from '@/lib/forms';
import { contact, faq, home } from '@/routes';

defineProps<{
    pricing: {
        intro: { heading: string; paragraphs: string[] };
        framework: {
            eyebrow: string;
            heading: string;
            text: string;
            columns: string[];
            rows: { level: string; examples: string; rate: string }[];
            note: string;
            cta: string;
        };
        page: {
            hero: {
                eyebrow: string;
                headline: string;
                highlight: string | null;
                text: string;
            };
            includes: {
                heading: string;
                text: string;
                groups: { title: string; items: string[] }[];
                note: string;
            };
            estimate: {
                heading: string;
                text: string;
                formula: string;
                example_label: string;
                example: string;
                note: string;
            };
            terms: {
                heading: string;
                items: { label: string; value: string }[];
            };
            more: { heading: string; text: string; link_label: string };
        };
        cta: { heading: string; text: string; primary: string };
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

const heroPhoto = '/services.jpg';

/** Delay between cards as a grid staggers into view. */
const stagger = (index: number) => ({ '--stagger-delay': `${index * 90}ms` });
</script>

<template>
    <MarketingLayout
        title="Offshore Staffing Costs and Pricing | CorePathBPO"
        description="What offshore staffing costs with CorePathBPO — hourly client rates by role level, what the rate covers, and how it compares with a freelancer or a U.S. hire."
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
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-12 bottom-12 h-28 w-28 opacity-25 lg:right-32"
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
                        <span class="text-white">Pricing</span>
                    </nav>

                    <p
                        class="mk-enter mt-7 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        style="--enter-delay: 100ms"
                    >
                        {{ pricing.page.hero.eyebrow }}
                    </p>
                    <h1
                        class="mk-enter mt-4 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        style="--enter-delay: 200ms"
                    >
                        <HeroHeadline
                            :text="pricing.page.hero.headline"
                            :highlight="pricing.page.hero.highlight"
                        />
                    </h1>
                    <p
                        class="mk-enter mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                        style="--enter-delay: 320ms"
                    >
                        {{ pricing.page.hero.text }}
                    </p>
                </div>
            </section>

            <!-- HOW PRICING WORKS -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-8 bottom-12 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-4xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ pricing.intro.heading }}
                    </h2>
                    <p
                        v-for="paragraph in pricing.intro.paragraphs"
                        :key="paragraph"
                        class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                    >
                        {{ paragraph }}
                    </p>
                </div>
            </section>

            <!-- RATE TABLE -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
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
                <div class="relative mx-auto max-w-5xl px-5 lg:px-8">
                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ pricing.framework.eyebrow }}
                    </p>
                    <h2
                        class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ pricing.framework.heading }}
                    </h2>
                    <p
                        class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                    >
                        {{ pricing.framework.text }}
                    </p>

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
                                            v-for="(column, at) in pricing
                                                .framework.columns"
                                            :key="column"
                                            :class="[
                                                'px-5 py-4 text-xs font-bold tracking-wider uppercase',
                                                at ===
                                                pricing.framework.columns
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
                                        v-for="row in pricing.framework.rows"
                                        :key="row.level"
                                    >
                                        <td
                                            class="px-5 py-4 font-bold whitespace-nowrap text-[#0b2545]"
                                        >
                                            {{ row.level }}
                                        </td>
                                        <td class="px-5 py-4 text-[#4b6074]">
                                            {{ row.examples }}
                                        </td>
                                        <td
                                            class="bg-[#edf7e8] px-5 py-4 font-black whitespace-nowrap text-[#0b2545]"
                                        >
                                            {{ row.rate }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <p class="mt-6 text-xs leading-6 text-[#7d8a9a]">
                        {{ pricing.framework.note }}
                    </p>

                    <a
                        href="#estimate"
                        class="group mt-7 inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                    >
                        {{ pricing.framework.cta }}
                        <ArrowRight
                            class="h-4 w-4 transition group-hover:translate-x-0.5"
                        />
                    </a>
                </div>
            </section>

            <!-- WHAT THE RATE COVERS -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-14 right-10 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="dots"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-14 left-6 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-6xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ pricing.page.includes.heading }}
                    </h2>
                    <p
                        class="mt-4 max-w-3xl text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                    >
                        {{ pricing.page.includes.text }}
                    </p>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-6 md:grid-cols-3"
                    >
                        <div
                            v-for="(group, index) in pricing.page.includes
                                .groups"
                            :key="group.title"
                            :style="stagger(index)"
                            class="stagger-item mk-lift rounded-xl border border-[#eceee6] bg-[#fafbf8] p-7 hover:border-[#7bc043]/60"
                        >
                            <h3 class="font-black text-[#0b2545]">
                                {{ group.title }}
                            </h3>
                            <ul class="mt-5 space-y-3">
                                <li
                                    v-for="item in group.items"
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

                    <p class="mt-8 text-xs leading-6 text-[#7d8a9a]">
                        {{ pricing.page.includes.note }}
                    </p>
                </div>
            </section>

            <!-- MONTHLY ESTIMATE -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-10 right-8 h-28 w-28 opacity-20"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -bottom-20 -left-16 h-64 w-64 opacity-15"
                />
                <div
                    class="relative mx-auto grid max-w-6xl gap-10 px-5 lg:grid-cols-2 lg:px-8"
                >
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ pricing.page.estimate.heading }}
                        </h2>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ pricing.page.estimate.text }}
                        </p>
                        <p
                            class="mt-6 rounded-xl border border-[#dbe8d2] bg-white px-6 py-5 text-sm font-bold text-[#0b2545] md:text-base"
                        >
                            {{ pricing.page.estimate.formula }}
                        </p>
                        <p
                            class="mt-5 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ pricing.page.estimate.example_label }}
                        </p>
                        <p
                            class="mt-2 text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ pricing.page.estimate.example }}
                        </p>
                        <p class="mt-5 text-xs leading-6 text-[#7d8a9a]">
                            {{ pricing.page.estimate.note }}
                        </p>
                    </div>

                    <div
                        class="rounded-2xl border border-[#eceee6] bg-white p-8"
                    >
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ pricing.page.terms.heading }}
                        </h2>
                        <dl class="mt-7 divide-y divide-[#eceee6]">
                            <div
                                v-for="term in pricing.page.terms.items"
                                :key="term.label"
                                class="flex flex-col gap-1 py-4 sm:flex-row sm:items-baseline sm:justify-between sm:gap-8"
                            >
                                <dt
                                    class="text-sm font-black text-[#0b2545] sm:shrink-0"
                                >
                                    {{ term.label }}
                                </dt>
                                <dd
                                    class="text-sm leading-6 text-[#4b6074] sm:text-right"
                                >
                                    {{ term.value }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </section>

            <!-- THE LONGER ANSWERS -->
            <section class="relative overflow-hidden bg-white py-14 lg:py-16">
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute top-8 right-10 h-20 w-20 opacity-20"
                />
                <div class="relative mx-auto max-w-4xl px-5 lg:px-8">
                    <div
                        class="rounded-2xl border border-[#dbe8d2] bg-[#edf7e8] px-8 py-9"
                    >
                        <h2 class="text-xl font-black text-[#0b2545]">
                            {{ pricing.page.more.heading }}
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-[#4b6074]">
                            {{ pricing.page.more.text }}
                        </p>
                        <Link
                            :href="faq.url()"
                            class="group mt-6 inline-flex items-center gap-2 text-sm font-black text-[#0b2545] transition hover:text-[#69a935]"
                        >
                            {{ pricing.page.more.link_label }}
                            <ArrowRight
                                class="h-4 w-4 text-[#7bc043] transition group-hover:translate-x-0.5"
                            />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- ESTIMATE REQUEST -->
            <section
                id="estimate"
                class="relative scroll-mt-24 overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -right-16 -bottom-16 h-72 w-72 opacity-15"
                />
                <div class="relative mx-auto max-w-4xl px-5 lg:px-8">
                    <div class="mb-8 text-center">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ pricing.cta.heading }}
                        </h2>
                        <p
                            class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-[#4b6074] md:text-base"
                        >
                            {{ pricing.cta.text }}
                        </p>
                    </div>

                    <RoleStaffingForm
                        :industries="industries"
                        :engagement-types="engagementTypes"
                        default-industry=""
                        default-position=""
                        :heading="pricing.form.heading"
                        :text="pricing.form.text"
                        :submit-label="pricing.form.submit"
                        :consent="pricing.form.consent"
                        :confirmation="pricing.form.confirmation"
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
                                    Prefer to talk it through?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Tell us the position and the schedule, and
                                    we will price it against the actual
                                    responsibilities — not a bracket.
                                </p>
                            </div>
                            <div
                                class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row lg:shrink-0"
                            >
                                <Link
                                    :href="contact.url()"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                >
                                    {{ pricing.cta.primary }}
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </Link>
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
        </main>
    </MarketingLayout>
</template>

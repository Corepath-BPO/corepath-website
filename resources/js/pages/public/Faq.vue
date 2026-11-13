<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ChevronRight, Minus, Phone, Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import PricingAnswer from '@/components/marketing/PricingAnswer.vue';
import type { Block } from '@/components/marketing/PricingAnswer.vue';
import RoleStaffingForm from '@/components/marketing/RoleStaffingForm.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { faqItems } from '@/lib/marketing';
import { contact, home } from '@/routes';

type Choice = { value: string; label: string };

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
        faq_heading: string;
        faqs: { question: string; blocks: Block[] }[];
        cta: {
            heading: string;
            text: string;
            primary: string;
            secondary: string;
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

const heroPhoto = '/faq.jpg';

/** The pricing questions run their own accordion, independent of the one above. */
const openPricing = ref<number | null>(0);
const togglePricing = (index: number) => {
    openPricing.value = openPricing.value === index ? null : index;
};

const extendedFaqItems = [
    ...faqItems,
    {
        question: 'How quickly can my team be up and running?',
        answer: 'Most clients begin interviewing candidates within 1-2 weeks of consultation. Onboarding, workspace, and equipment setup typically takes another week so a fully integrated team is usually live within 3-4 weeks.',
    },
    {
        question: 'Can I scale my team up or down?',
        answer: 'Yes. The CorePathBPO model is built for flexible scaling. You can add roles as you grow or adjust your team composition without long-term hiring friction.',
    },
    {
        question: 'What does the $8-$15 hourly rate include?',
        answer: 'Employee compensation, government-mandated benefits, HMO healthcare coverage, office space, computer equipment, IT infrastructure, and HR/admin support — all bundled into the fixed rate.',
    },
];

const openFaq = ref<number | null>(0);

/** Delay between items as a list staggers into view. */
const stagger = (index: number) => ({ '--stagger-delay': `${index * 90}ms` });
const toggleFaq = (index: number) => {
    openFaq.value = openFaq.value === index ? null : index;
};
</script>

<template>
    <MarketingLayout
        title="FAQ | CorePathBPO"
        description="Common questions about working with CorePathBPO — pricing, team management, working hours, reliability, and more."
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
                        <span class="text-white">FAQ</span>
                    </nav>
                    <h1
                        class="mk-enter mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        style="--enter-delay: 100ms"
                    >
                        Common questions before
                        <span class="text-[#7bc043]">building</span>
                        your team.
                    </h1>
                    <p
                        class="mk-enter mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                        style="--enter-delay: 220ms"
                    >
                        Everything you need to know about pricing, team
                        management, working hours, and how the CorePathBPO model
                        works.
                    </p>
                </div>
            </section>

            <!-- FAQ ACCORDION -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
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
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-12 h-64 w-64 opacity-10"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-8 bottom-20 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-4xl px-5 lg:px-8">
                    <div data-stagger-group class="stagger-grid space-y-3">
                        <div
                            v-for="(item, index) in extendedFaqItems"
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

            <!-- PRICING: HOW IT WORKS -->
            <section id="pricing" class="scroll-mt-24 bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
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
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-5xl px-5 lg:px-8">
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

            <!-- PRICING QUESTIONS -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ pricing.faq_heading }}
                    </h2>
                    <div data-stagger-group class="stagger-grid mt-8 space-y-3">
                        <div
                            v-for="(item, index) in pricing.faqs"
                            :key="item.question"
                            :style="stagger(index)"
                            class="stagger-item overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                        >
                            <button
                                type="button"
                                :aria-expanded="openPricing === index"
                                class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left transition hover:bg-[#fafbf8]"
                                @click="togglePricing(index)"
                            >
                                <span
                                    class="text-base font-bold text-[#0b2545] md:text-lg"
                                >
                                    {{ item.question }}
                                </span>
                                <span
                                    :class="[
                                        'grid h-8 w-8 shrink-0 place-items-center rounded-full transition',
                                        openPricing === index
                                            ? 'bg-[#7bc043] text-white'
                                            : 'bg-[#edf7e8] text-[#7bc043]',
                                    ]"
                                >
                                    <Minus
                                        v-if="openPricing === index"
                                        class="h-4 w-4"
                                    />
                                    <Plus v-else class="h-4 w-4" />
                                </span>
                            </button>
                            <div
                                v-show="openPricing === index"
                                class="px-6 pb-6"
                            >
                                <PricingAnswer :blocks="item.blocks" />
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ESTIMATE REQUEST -->
            <section
                id="estimate"
                class="scroll-mt-24 bg-[#f5f7f9] py-16 lg:py-20"
            >
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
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
                                    Still have a question?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Reach out and our team will respond within
                                    one business day — no pressure, no pitch.
                                </p>
                            </div>
                            <div
                                class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row lg:shrink-0"
                            >
                                <Link
                                    :href="contact.url()"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                >
                                    Ask a Question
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

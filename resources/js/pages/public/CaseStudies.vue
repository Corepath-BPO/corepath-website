<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ChevronRight, Quote } from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import HeroHeadline from '@/components/marketing/HeroHeadline.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { contact, home } from '@/routes';

type Entry = {
    slug: string;
    client: string;
    industry: string;
    headline: string;
    summary: string;
    challenge: string[];
    approach: string[];
    outcomes: { label: string; value: string }[];
    quote: { text: string; attribution: string } | null;
};

defineProps<{
    page: {
        eyebrow: string;
        headline: string;
        highlight: string | null;
        text: string;
        cta: { heading: string; text: string; label: string };
    };
    entries: Entry[];
}>();

const heroPhoto = '/services.jpg';
</script>

<template>
    <MarketingLayout
        title="Offshore Staffing Case Studies | CorePathBPO"
        description="How U.S. businesses use dedicated offshore employees to add operational capacity, keep work moving during U.S. hours, and report on it consistently."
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
                        aria-label="Breadcrumb"
                    >
                        <Link
                            :href="home.url()"
                            class="transition hover:text-white"
                        >
                            Home
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">Case Studies</span>
                    </nav>

                    <p
                        class="mk-enter mt-7 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        style="--enter-delay: 50ms"
                    >
                        {{ page.eyebrow }}
                    </p>
                    <h1
                        class="mk-enter mt-4 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        style="--enter-delay: 100ms"
                    >
                        <HeroHeadline
                            :text="page.headline"
                            :highlight="page.highlight"
                        />
                    </h1>
                    <p
                        class="mk-enter mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                        style="--enter-delay: 220ms"
                    >
                        {{ page.text }}
                    </p>
                </div>
            </section>

            <!-- STUDIES -->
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
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-12 h-64 w-64 opacity-10"
                />
                <div
                    class="relative mx-auto flex max-w-5xl flex-col gap-14 px-5 lg:px-8"
                >
                    <article
                        v-for="entry in entries"
                        :id="entry.slug"
                        :key="entry.slug"
                        class="scroll-mt-24 overflow-hidden rounded-2xl border border-[#eceee6]"
                    >
                        <div class="bg-[#f5f7f9] px-8 py-9 lg:px-10">
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                {{ entry.industry }}
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                {{ entry.headline }}
                            </h2>
                            <p class="mt-3 text-sm font-bold text-[#4b6074]">
                                {{ entry.client }}
                            </p>
                            <p
                                class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                            >
                                {{ entry.summary }}
                            </p>
                        </div>

                        <div class="px-8 py-9 lg:px-10">
                            <div class="grid gap-10 md:grid-cols-2">
                                <div>
                                    <h3
                                        class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                                    >
                                        The challenge
                                    </h3>
                                    <p
                                        v-for="paragraph in entry.challenge"
                                        :key="paragraph"
                                        class="mt-4 text-sm leading-7 text-[#4b6074]"
                                    >
                                        {{ paragraph }}
                                    </p>
                                </div>
                                <div>
                                    <h3
                                        class="text-xs font-bold tracking-wider text-[#0b2545] uppercase"
                                    >
                                        What we built
                                    </h3>
                                    <p
                                        v-for="paragraph in entry.approach"
                                        :key="paragraph"
                                        class="mt-4 text-sm leading-7 text-[#4b6074]"
                                    >
                                        {{ paragraph }}
                                    </p>
                                </div>
                            </div>

                            <dl
                                v-if="entry.outcomes.length"
                                data-stagger-group
                                class="stagger-grid mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                <div
                                    v-for="(outcome, index) in entry.outcomes"
                                    :key="outcome.label"
                                    class="stagger-item mk-lift rounded-xl border border-[#dbe8d2] bg-[#edf7e8] px-6 py-5 hover:border-[#7bc043]/60"
                                    :style="{
                                        '--stagger-delay': `${index * 90}ms`,
                                    }"
                                >
                                    <dt
                                        class="text-xs font-bold tracking-wider text-[#4b6074] uppercase"
                                    >
                                        {{ outcome.label }}
                                    </dt>
                                    <dd
                                        class="mt-2 text-xl font-black text-[#0b2545]"
                                    >
                                        {{ outcome.value }}
                                    </dd>
                                </div>
                            </dl>

                            <figure
                                v-if="entry.quote"
                                class="mt-10 border-l-4 border-[#7bc043] pl-6"
                            >
                                <Quote class="h-5 w-5 text-[#7bc043]" />
                                <blockquote
                                    class="mt-3 text-base leading-8 text-[#0b2545] italic"
                                >
                                    {{ entry.quote.text }}
                                </blockquote>
                                <figcaption
                                    class="mt-3 text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                >
                                    {{ entry.quote.attribution }}
                                </figcaption>
                            </figure>
                        </div>
                    </article>
                </div>
            </section>

            <!-- CTA -->
            <section class="bg-white pb-16 lg:pb-24">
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
                                    {{ page.cta.heading }}
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    {{ page.cta.text }}
                                </p>
                            </div>
                            <Link
                                :href="contact.url()"
                                class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935] lg:shrink-0"
                            >
                                {{ page.cta.label }}
                                <ArrowRight
                                    class="h-4 w-4 transition group-hover:translate-x-0.5"
                                />
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

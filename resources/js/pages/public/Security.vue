<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Check, ChevronRight, Phone } from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import HeroHeadline from '@/components/marketing/HeroHeadline.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { trustIcon } from '@/lib/trust';
import type { TrustSection } from '@/lib/trust';
import { contact, home } from '@/routes';

defineProps<{
    heading: string;
    headingHighlight: string | null;
    intro: string | null;
    sections: TrustSection[];
}>();

const heroPhoto = '/hero-bg.jpg';
</script>

<template>
    <MarketingLayout
        title="Security, Reliability & Compliance | CorePathBPO"
        description="How CorePathBPO protects client data — NDAs, employee screening, managed devices, MFA and access control, backups, fiber and Starlink redundancy, generator power, and Philippine employment compliance."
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
                    :style="{ objectPosition: '65% 35%' }"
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
                        <span class="text-white"
                            >Security &amp; Compliance</span
                        >
                    </nav>
                    <p
                        class="mk-enter mt-6 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        style="--enter-delay: 50ms"
                    >
                        Trust &amp; due diligence
                    </p>
                    <h1
                        class="mk-enter mt-4 max-w-3xl text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        style="--enter-delay: 100ms"
                    >
                        <HeroHeadline
                            :text="heading"
                            :highlight="headingHighlight"
                        />
                    </h1>
                    <!-- eslint-disable-next-line vue/no-v-html -- sanitized through the HTMLPurifier "policy" profile on save -->
                    <div
                        v-if="intro"
                        class="mk-enter rich-text rich-text-on-dark mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                        style="--enter-delay: 220ms"
                        v-html="intro"
                    ></div>
                </div>
            </section>

            <!-- SECTION INDEX -->
            <section
                v-if="sections.length > 1"
                class="relative overflow-hidden border-b border-[#eceee6] bg-[#f5f7f9] py-6"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-20 -right-16 hidden h-56 w-56 opacity-10 lg:block"
                />
                <div
                    data-stagger-group
                    class="stagger-grid mx-auto flex max-w-7xl flex-wrap gap-2.5 px-5 lg:px-8"
                >
                    <a
                        v-for="(section, index) in sections"
                        :key="section.slug"
                        :href="`#${section.slug}`"
                        :style="{ '--stagger-delay': `${index * 60}ms` }"
                        class="stagger-item inline-flex items-center gap-2 rounded-full border border-[#dfe4e9] bg-white px-4 py-2 text-xs font-bold text-[#2b415b] transition hover:border-[#7bc043] hover:text-[#7bc043]"
                    >
                        <component
                            :is="trustIcon(section.icon)"
                            class="h-3.5 w-3.5 text-[#7bc043]"
                        />
                        {{ section.title }}
                    </a>
                </div>
            </section>

            <!-- SECTIONS -->
            <section
                v-for="(section, index) in sections"
                :id="section.slug"
                :key="section.slug"
                :class="[
                    'relative scroll-mt-24 overflow-hidden py-14 lg:py-20',
                    index % 2 === 0 ? 'bg-white' : 'bg-[#f5f7f9]',
                ]"
            >
                <DecorShape
                    v-if="index % 2 === 1"
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-10 right-8 hidden h-24 w-24 opacity-20 lg:block"
                />
                <DecorShape
                    v-if="index % 2 === 0"
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-12 left-6 hidden h-24 w-24 opacity-10 lg:block"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-10 lg:grid-cols-[minmax(0,22rem)_1fr]">
                        <div>
                            <div
                                class="grid h-12 w-12 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component
                                    :is="trustIcon(section.icon)"
                                    class="h-6 w-6"
                                />
                            </div>
                            <h2
                                class="mt-5 text-2xl leading-tight font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                {{ section.title }}
                            </h2>
                            <!-- eslint-disable-next-line vue/no-v-html -- sanitized through the HTMLPurifier "policy" profile on save -->
                            <div
                                v-if="section.summary"
                                class="rich-text mt-4 text-sm leading-7 text-[#4b6074] md:text-base"
                                v-html="section.summary"
                            ></div>
                        </div>

                        <ul
                            data-stagger-group
                            class="stagger-grid grid gap-x-8 gap-y-4 sm:grid-cols-2"
                        >
                            <li
                                v-for="(item, itemIndex) in section.items"
                                :key="item"
                                class="stagger-item flex gap-3"
                                :style="{
                                    '--stagger-delay': `${itemIndex * 90}ms`,
                                }"
                            >
                                <span
                                    class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                                >
                                    <Check class="h-3 w-3" />
                                </span>
                                <span
                                    class="text-sm leading-6 text-[#33475b] md:text-[0.95rem]"
                                >
                                    {{ item }}
                                </span>
                            </li>
                        </ul>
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
                                    Need this in writing?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    We will walk your IT or compliance reviewer
                                    through any of it, sign your NDA, and answer
                                    a security questionnaire in your own format.
                                </p>
                            </div>
                            <div
                                class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row lg:shrink-0"
                            >
                                <Link
                                    :href="contact.url()"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                >
                                    Talk to Us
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

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    ChevronRight,
    ClipboardCheck,
    Phone,
} from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import ReadinessAssessment from '@/components/marketing/ReadinessAssessment.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { contact, home } from '@/routes';

defineProps<{ scorecardUrl: string | null }>();
</script>

<template>
    <MarketingLayout
        title="Offshore Readiness Assessment | CorePathBPO"
        description="A ten-question assessment of whether your business is ready for a dedicated offshore employee — your processes, workload, management capacity, technology, and role readiness."
        transparent-header
    >
        <main class="bg-white">
            <section
                class="relative overflow-hidden bg-[#0b2545] pt-36 pb-16 text-white lg:pt-44 lg:pb-20"
            >
                <div
                    class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#7bc043]/40 to-transparent"
                    aria-hidden="true"
                ></div>
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 right-1/4 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-12 bottom-10 h-28 w-28 opacity-25 lg:right-32"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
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
                            :href="contact.url()"
                            class="transition hover:text-white"
                        >
                            Contact
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">Readiness Assessment</span>
                    </nav>
                    <div
                        class="mt-7 grid h-12 w-12 place-items-center rounded-xl bg-[#7bc043]/15 text-[#7bc043]"
                    >
                        <ClipboardCheck class="h-6 w-6" />
                    </div>
                    <p
                        class="mt-6 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        Free readiness tool
                    </p>
                    <h1
                        class="mt-4 max-w-3xl text-4xl leading-[1.05] font-black tracking-tight md:text-5xl"
                    >
                        Is Your Business Ready for an Offshore Employee?
                    </h1>
                    <p
                        class="mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        Complete a short assessment to evaluate your processes,
                        workload, management capacity, technology, and role
                        readiness. Ten questions, no sign-up, and your answers
                        stay in your browser.
                    </p>
                </div>
            </section>

            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-14 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 hidden h-28 w-28 opacity-25 lg:block"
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
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
                    <ReadinessAssessment :scorecard-url="scorecardUrl" />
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
                                    Ready to put a name to the role?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Whatever you scored, the next step is the
                                    same: tell us the responsibilities you want
                                    covered and we will show you what the role
                                    looks like and what it costs.
                                </p>
                            </div>
                            <div
                                class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row lg:shrink-0"
                            >
                                <Link
                                    :href="contact.url()"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                >
                                    Book a Free Consultation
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

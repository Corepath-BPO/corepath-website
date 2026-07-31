<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    ChevronRight,
    MapPin,
} from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { home } from '@/routes';
import * as careers from '@/routes/careers';
import { form as applyForm } from '@/routes/careers/apply';

withDefaults(
    defineProps<{
        job: {
            title: string;
            slug: string;
            location: string | null;
            employment_type: string;
            department_name: string | null;
            description: string;
            banner_path: string | null;
        };
        justApplied?: boolean;
    }>(),
    { justApplied: false },
);

const heroPhoto = '/hero-bg.jpg';

// Set expectations before the wizard opens -- the form asks for references and
// a signed declaration, which is not what most job boards have trained
// applicants to expect from an "Apply" button.
const applicationChecklist = [
    'Resume or CV as a PDF',
    'Two professional references',
    'Any certifications or supporting documents',
];
</script>

<template>
    <MarketingLayout
        :title="`${job.title} | CorePathBPO`"
        :description="`Apply for the ${job.title} role at CorePathBPO.`"
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section
                class="relative flex min-h-[50vh] items-end overflow-hidden bg-[#0b2545] bg-cover bg-no-repeat"
                :style="{
                    backgroundImage: `url(${heroPhoto})`,
                    backgroundPosition: '100% 60%',
                }"
            >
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
                    class="mk-spin-slow pointer-events-none absolute -top-10 -right-12 h-72 w-72 opacity-20"
                />
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-24 bottom-10 h-32 w-32 opacity-30 lg:right-44"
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
                            :href="careers.index.url()"
                            class="transition hover:text-white"
                        >
                            Careers
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">{{ job.title }}</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        {{ job.title }}
                    </h1>
                    <p
                        class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-base leading-7 text-white/75 md:text-lg"
                    >
                        <span v-if="job.department_name">
                            {{ job.department_name }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <MapPin class="h-4 w-4 text-[#7bc043]" />
                            {{ job.location ?? 'Flexible' }}
                        </span>
                        <span>{{ job.employment_type }}</span>
                    </p>
                </div>
            </section>

            <!-- JOB DETAILS + APPLY -->
            <section class="relative overflow-x-clip bg-white py-16 lg:py-24">
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-10 lg:grid-cols-12 lg:gap-14">
                        <!-- LEFT: work details -->
                        <div class="lg:col-span-7">
                            <img
                                v-if="job.banner_path"
                                :src="job.banner_path"
                                :alt="job.title"
                                class="mb-8 w-full rounded-xl object-cover"
                            />

                            <!-- Body HTML is sanitized server-side before storage. -->
                            <div
                                class="rich-text max-w-none"
                                v-html="job.description"
                            ></div>
                        </div>

                        <!-- RIGHT: apply -->
                        <div class="lg:col-span-5">
                            <div
                                v-if="justApplied"
                                class="rounded-2xl border border-[#7bc043]/40 bg-[#edf7e8] p-7 lg:sticky lg:top-28 lg:p-8"
                            >
                                <span
                                    class="grid h-12 w-12 place-items-center rounded-full bg-[#7bc043]"
                                >
                                    <CheckCircle2 class="h-7 w-7 text-white" />
                                </span>
                                <h2
                                    class="mt-5 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                                >
                                    Application received
                                </h2>
                                <p
                                    class="mt-3 text-sm leading-6 text-[#4b6074]"
                                >
                                    Thank you. Your Electronic Employment
                                    Application for {{ job.title }} has been
                                    submitted, along with your documents and
                                    references. Our recruitment team reviews
                                    every application and will contact you
                                    through your preferred method if there is a
                                    fit.
                                </p>
                                <Link
                                    :href="careers.index.url()"
                                    class="group mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#0b2545] transition hover:text-[#69a935]"
                                >
                                    Browse other roles
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </Link>
                            </div>

                            <div
                                v-else
                                class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:sticky lg:top-28 lg:p-8"
                            >
                                <h2
                                    class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                                >
                                    Apply for this role
                                </h2>
                                <p
                                    class="mt-3 text-sm leading-6 text-[#4b6074]"
                                >
                                    Set aside about ten minutes. You will need
                                    your resume as a PDF and the details of two
                                    professional references.
                                </p>

                                <ul class="mt-6 space-y-2.5">
                                    <li
                                        v-for="requirement in applicationChecklist"
                                        :key="requirement"
                                        class="flex gap-3 text-sm leading-6 text-[#4b6074]"
                                    >
                                        <CheckCircle2
                                            class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                        />
                                        {{ requirement }}
                                    </li>
                                </ul>

                                <Link
                                    :href="applyForm.url(job.slug)"
                                    class="group mt-7 inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                                >
                                    Start your application
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </Link>

                                <p
                                    class="mt-4 text-xs leading-5 text-[#7d8a9a]"
                                >
                                    Your answers are saved on this device as you
                                    go, so you can stop and finish later.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

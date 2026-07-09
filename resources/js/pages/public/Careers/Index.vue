<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Briefcase, ChevronRight, MapPin } from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import TypewriterText from '@/components/marketing/TypewriterText.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { home } from '@/routes';
import * as careers from '@/routes/careers';

defineProps<{
    jobs: {
        title: string;
        slug: string;
        location: string | null;
        employment_type: string;
        department_name: string | null;
        banner_path: string | null;
    }[];
}>();

const rotatingRoles = ['support', 'operations', 'sales', 'admin'];

const heroPhoto = '/hero-bg.jpg';
</script>

<template>
    <MarketingLayout
        title="Careers | CorePathBPO"
        description="Explore open roles at CorePathBPO and apply to join our offshore team."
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
                        <span class="text-white">Careers</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        Build your career in
                        <span class="text-[#7bc043]">
                            <TypewriterText :words="rotatingRoles" />
                        </span>
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        Explore our open roles and apply in minutes to join a
                        dedicated offshore team supported by enterprise-grade
                        infrastructure.
                    </p>
                </div>
            </section>

            <!-- OPEN ROLES -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-24">
                <div class="relative mx-auto max-w-5xl px-5 lg:px-8">
                    <div
                        v-if="jobs.length === 0"
                        class="rounded-xl border border-dashed border-[#eceee6] p-12 text-center text-[#4b6074]"
                    >
                        <Briefcase class="mx-auto h-6 w-6 text-[#7bc043]" />
                        <p class="mt-3 text-sm">
                            No open positions right now. Please check back soon.
                        </p>
                    </div>

                    <div v-else class="grid gap-4">
                        <Link
                            v-for="job in jobs"
                            :key="job.slug"
                            :href="careers.show(job.slug).url"
                            class="group flex items-center justify-between gap-4 rounded-xl border border-[#eceee6] bg-white p-5 transition hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                        >
                            <div>
                                <h2
                                    class="font-bold text-[#0b2545] group-hover:text-[#7bc043]"
                                >
                                    {{ job.title }}
                                </h2>
                                <div
                                    class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-[#4b6074]"
                                >
                                    <span v-if="job.department_name">
                                        {{ job.department_name }}
                                    </span>
                                    <span
                                        class="inline-flex items-center gap-1"
                                    >
                                        <MapPin class="h-3 w-3" />
                                        {{ job.location ?? 'Flexible' }}
                                    </span>
                                    <span>{{ job.employment_type }}</span>
                                </div>
                            </div>
                            <ArrowRight
                                class="h-5 w-5 shrink-0 text-[#4b6074] transition group-hover:translate-x-1 group-hover:text-[#7bc043]"
                            />
                        </Link>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

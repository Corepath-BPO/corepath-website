<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeDollarSign,
    Check,
    CheckCircle2,
    ChevronRight,
    Phone,
    ShieldCheck,
} from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { practiceAreas } from '@/lib/marketing';
import { contact, home } from '@/routes';

type Photo = { hero: string; card: string; alt: string };

defineProps<{
    roles: {
        slug: string;
        label: string;
        description: string;
        cta: string;
        photo: Photo;
    }[];
    closing: { heading: string; text: string; cta: string };
}>();

/**
 * The verticals, above the practice areas: a visitor identifies by what their
 * company does long before they identify by which function they need staffed.
 */
const industries = [
    {
        label: 'Property Management',
        heading: 'Offshore Staffing for Property Management Companies',
        description:
            'Build a dedicated team to support leasing, applications, resident communication, maintenance coordination, accounting, renewals, inspections, and administrative operations.',
        cta: 'Explore Property Management Staffing',
        href: '/services/property-management-offshore-staffing',
        photo: '/photo-property-management-card.jpg',
        alt: 'A modern apartment building',
    },
    {
        label: 'Construction',
        heading: 'Offshore Staffing for Construction Companies',
        description:
            'Expand your preconstruction and project-management capacity with professionals who can assist with estimating, takeoffs, bid coordination, project documentation, purchasing, accounting, and administrative support.',
        cta: 'Explore Construction Staffing',
        href: '/services/construction-offshore-staffing',
        photo: '/photo-construction-card.jpg',
        alt: 'A construction crew working on a job site',
    },
    {
        label: 'Home Services',
        heading: 'Offshore Staffing for Home-Service Companies',
        description:
            'Strengthen your scheduling, dispatch, customer service, work-order coordination, estimating, invoicing, and operational follow-up with a dedicated offshore employee.',
        cta: 'Explore Home-Service Staffing',
        href: '/services/home-services-offshore-staffing',
        photo: '/photo-home-services-card.jpg',
        alt: 'An electrician working on a service panel',
    },
    {
        label: 'Accounting',
        heading: 'Offshore Staffing for Accounting Firms',
        description:
            'Add dedicated bookkeepers, AP and AR specialists, staff accountants, and payroll and tax-season support to your CPA firm, accounting firm, or bookkeeping company.',
        cta: 'Explore Accounting Staffing',
        href: '/services/accounting-offshore-staffing',
        photo: '/photo-accounting-card.jpg',
        alt: 'Tax forms and a calculator on a desk',
    },
];

const heroPhoto = '/services.jpg';

const pricingIncludes = [
    'Employee compensation and government mandated benefits',
    'HMO prepaid healthcare plan for employee and insurance coverage',
    'Office and computer equipment',
    'IT infrastructure',
    'HR and admin support',
];
</script>

<template>
    <MarketingLayout
        title="Services | CorePathBPO"
        description="Dedicated offshore staff across three practice areas — construction support, accounting and finance, and customer support and operations — fully supported by CorePathBPO."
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
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-24 right-10 h-32 w-32 opacity-25 lg:right-32"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute right-1/4 -bottom-16 h-64 w-64 opacity-15"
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
                        <span class="text-white">Services</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        Dedicated offshore staff for
                        <span class="text-[#7bc043]">construction support</span>
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        We staff three practice areas rather than a little of
                        everything — so the people you hire already know the
                        work.
                    </p>
                </div>
            </section>

            <!-- INDUSTRIES -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-8 hidden h-28 w-28 opacity-20 lg:block"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Offshore Teams Built Around Your Industry
                        </h2>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            Effective offshore staffing requires more than
                            matching a résumé to a job description. CorePathBPO
                            builds dedicated, office-based teams around your
                            industry’s workflows, systems, performance
                            standards, and customer expectations.
                        </p>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            Our professionals work U.S. business hours and are
                            supported by local management, reliable technology,
                            backup internet, and business continuity
                            infrastructure.
                        </p>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-4"
                    >
                        <article
                            v-for="(industry, index) in industries"
                            :key="industry.label"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift group flex flex-col overflow-hidden rounded-2xl border border-[#eceee6] bg-white hover:border-[#7bc043]/60"
                        >
                            <div
                                class="relative aspect-[16/10] overflow-hidden bg-[#0b2545]"
                            >
                                <OptimizedPicture
                                    :src="industry.photo"
                                    :alt="industry.alt"
                                    loading="lazy"
                                    decoding="async"
                                    width="800"
                                    height="500"
                                    class="mk-zoom h-full w-full object-cover"
                                />
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-[#0b2545]/80 via-[#0b2545]/10 to-transparent"
                                    aria-hidden="true"
                                ></div>
                                <p
                                    class="absolute bottom-4 left-5 rounded-full bg-[#7bc043] px-3 py-1 text-xs font-bold tracking-wider text-white uppercase shadow-lg shadow-black/20"
                                >
                                    {{ industry.label }}
                                </p>
                            </div>
                            <div class="flex flex-1 flex-col p-7">
                                <h3
                                    class="text-lg font-black tracking-tight text-[#0b2545] md:text-xl"
                                >
                                    {{ industry.heading }}
                                </h3>
                                <p
                                    class="mt-4 flex-1 text-sm leading-7 text-[#4b6074]"
                                >
                                    {{ industry.description }}
                                </p>
                                <Link
                                    :href="industry.href"
                                    class="group/cta mt-7 inline-flex items-center justify-center gap-2 rounded-md bg-[#0b2545] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#16375f]"
                                >
                                    {{ industry.cta }}
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover/cta:translate-x-1"
                                    />
                                </Link>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- PRACTICE AREAS -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-20 left-6 h-24 w-24 opacity-15"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -right-12 -bottom-24 h-64 w-64 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Practice Areas
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Three areas, staffed deeply
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                            We recruit against these roles year-round, so
                            candidates arrive knowing the vocabulary, the
                            software, and the deadlines your team works to.
                        </p>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 lg:grid-cols-3"
                    >
                        <article
                            v-for="(area, index) in practiceAreas"
                            :key="area.title"
                            class="stagger-item mk-lift flex flex-col rounded-2xl border border-[#eceee6] bg-white p-7 hover:border-[#7bc043]/60"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                        >
                            <h3
                                class="text-lg font-black tracking-tight text-[#0b2545]"
                            >
                                {{ area.title }}
                            </h3>
                            <ul class="mt-4 flex flex-wrap gap-2">
                                <li
                                    v-for="role in area.roles"
                                    :key="role"
                                    class="rounded-full bg-[#edf7e8] px-3 py-1 text-xs font-bold text-[#0b2545]"
                                >
                                    {{ role }}
                                </li>
                            </ul>
                            <ul
                                class="mt-5 space-y-2.5 border-t border-[#eceee6] pt-5"
                            >
                                <li
                                    v-for="item in area.items"
                                    :key="item"
                                    class="flex gap-3 text-sm leading-6 text-[#4b6074]"
                                >
                                    <CheckCircle2
                                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                        </article>
                    </div>
                </div>
            </section>

            <!-- ROLES -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Build Your Offshore Team by Role
                        </h2>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            Hire dedicated, office-based professionals for
                            clearly defined operational roles. CorePathBPO
                            recruits based on your required experience, systems,
                            schedule, and performance expectations.
                        </p>
                        <p
                            class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                        >
                            Your selected employee works your U.S. business
                            hours and becomes a dedicated extension of your
                            existing team.
                        </p>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(role, index) in roles"
                            :key="role.slug"
                            :style="{ '--stagger-delay': `${index * 90}ms` }"
                            class="stagger-item mk-lift group flex flex-col overflow-hidden rounded-2xl border border-[#eceee6] bg-white hover:border-[#7bc043]/60"
                        >
                            <div
                                class="relative aspect-[16/9] overflow-hidden bg-[#0b2545]"
                            >
                                <OptimizedPicture
                                    :src="role.photo.card"
                                    :alt="role.photo.alt"
                                    loading="lazy"
                                    decoding="async"
                                    width="800"
                                    height="450"
                                    class="mk-zoom h-full w-full object-cover"
                                />
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-[#0b2545]/60 to-transparent"
                                    aria-hidden="true"
                                ></div>
                            </div>
                            <div class="flex flex-1 flex-col p-7">
                                <h3
                                    class="text-lg font-black tracking-tight text-[#0b2545]"
                                >
                                    {{ role.label }}
                                </h3>
                                <p
                                    class="mt-3 flex-1 text-sm leading-7 text-[#4b6074]"
                                >
                                    {{ role.description }}
                                </p>
                                <Link
                                    :href="`/services/${role.slug}`"
                                    class="group mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#7bc043] transition hover:text-[#69a935]"
                                >
                                    {{ role.cta }}
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-1"
                                    />
                                </Link>
                            </div>
                        </article>
                    </div>

                    <div
                        class="mt-10 rounded-2xl border border-[#eceee6] bg-white px-8 py-10 text-center lg:px-12"
                    >
                        <h3
                            class="text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
                        >
                            {{ closing.heading }}
                        </h3>
                        <p
                            class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-[#4b6074]"
                        >
                            {{ closing.text }}
                        </p>
                        <Link
                            :href="contact.url()"
                            class="group mt-7 inline-flex items-center justify-center gap-2 rounded-md bg-[#0b2545] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#16375f]"
                        >
                            {{ closing.cta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- PRICING SNAPSHOT -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="diagonal"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-6 bottom-16 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-5 lg:grid-cols-[1.1fr_0.9fr]">
                        <article
                            class="relative overflow-hidden rounded-2xl bg-[#0b2545] p-8 text-white lg:p-10"
                        >
                            <DecorShape
                                variant="rings"
                                color="#7bc043"
                                class="mk-spin-slow pointer-events-none absolute -top-12 -right-12 h-48 w-48 opacity-15"
                            />
                            <DecorShape
                                variant="plus"
                                color="#7bc043"
                                class="mk-float pointer-events-none absolute right-6 bottom-6 h-20 w-20 opacity-30"
                            />
                            <p
                                class="relative text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Pricing Snapshot
                            </p>
                            <div class="mt-4 flex items-end gap-3">
                                <span
                                    class="text-5xl font-black tracking-tight md:text-6xl"
                                >
                                    $8-$15
                                </span>
                                <span
                                    class="pb-2 text-sm font-bold text-white/70"
                                >
                                    per hour
                                </span>
                            </div>
                            <p class="mt-2 text-sm text-white/70">
                                Role-dependent. No hidden cost. No overhead.
                            </p>

                            <p
                                class="mt-7 text-xs font-bold tracking-wider text-white/60 uppercase"
                            >
                                Everything included
                            </p>
                            <ul class="mt-3 grid gap-2">
                                <li
                                    v-for="item in pricingIncludes"
                                    :key="item"
                                    class="flex items-start gap-2.5 text-sm leading-6"
                                >
                                    <span
                                        class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]"
                                    >
                                        <Check class="h-3 w-3 text-white" />
                                    </span>
                                    {{ item }}
                                </li>
                            </ul>
                        </article>

                        <article
                            class="rounded-2xl border border-[#eceee6] bg-white p-8 lg:p-10"
                        >
                            <BadgeDollarSign class="h-7 w-7 text-[#7bc043]" />
                            <h3
                                class="mt-4 text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
                            >
                                Cost reduction without compromise.
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                Our office extension model bundles staff,
                                workspace, equipment, IT infrastructure, HR, and
                                admin support into one fixed hourly rate — so
                                you pay once and scale predictably.
                            </p>

                            <div class="mt-6 grid grid-cols-2 gap-3">
                                <div
                                    class="rounded-xl border border-[#eceee6] bg-[#f5f7f9] p-4"
                                >
                                    <p
                                        class="text-[0.65rem] font-bold tracking-wider text-[#7d8a9a] uppercase"
                                    >
                                        Typical U.S. Cost
                                    </p>
                                    <p
                                        class="mt-2 text-2xl font-black text-[#0b2545]"
                                    >
                                        $25-$45+/hr
                                    </p>
                                </div>
                                <div class="rounded-xl bg-[#edf7e8] p-4">
                                    <p
                                        class="text-[0.65rem] font-bold tracking-wider text-[#7bc043] uppercase"
                                    >
                                        With CorePathBPO
                                    </p>
                                    <p
                                        class="mt-2 text-2xl font-black text-[#0b2545]"
                                    >
                                        $8-$15/hr
                                    </p>
                                </div>
                            </div>
                            <p
                                class="mt-5 flex items-start gap-2 text-sm font-bold text-[#0b2545]"
                            >
                                <ShieldCheck
                                    class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                />
                                60-70% cost reduction vs. U.S. hiring
                            </p>
                        </article>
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
                                    Not sure which area fits?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Tell us what you're scaling and we'll map
                                    the roles to it — or tell you honestly if
                                    it's outside what we staff.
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

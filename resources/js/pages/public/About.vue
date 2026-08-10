<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeDollarSign,
    Building2,
    CheckCircle2,
    ChevronRight,
    Phone,
    ShieldCheck,
    Users,
    Wifi,
    Workflow,
} from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import TypewriterText from '@/components/marketing/TypewriterText.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { contact, home } from '@/routes';
import * as life from '@/routes/life';

const rotatingAudiences = [
    'U.S. companies',
    'SMBs',
    'property managers',
    'growing teams',
];

const heroPhoto = '/about-us.jpg';

const values = [
    'Reliability First',
    'Ownership & Accountability',
    'Client-Centered Partnership',
    'Operational Excellence',
    'Cost Efficiency with Value',
    'Integrity & Transparency',
    'Growth Mindset',
];

const whyChooseUs = [
    {
        icon: Users,
        title: 'Dedicated Employees',
        text: 'Exclusive staff who work only for you, integrated into your systems and workflows.',
    },
    {
        icon: BadgeDollarSign,
        title: '60-70% Cost Reduction',
        text: 'Fixed hourly rate of $8-$15 with no hidden cost or office overhead.',
    },
    {
        icon: Building2,
        title: 'Office Extension Model',
        text: 'Professional office, equipment, IT, HR, and admin operations included.',
    },
    {
        icon: Wifi,
        title: 'Enterprise Infrastructure',
        text: 'Fiber internet, Starlink backup, and generator-backed power.',
    },
    {
        icon: ShieldCheck,
        title: 'Full Client Control',
        text: 'You manage your team. We handle the operations and infrastructure.',
    },
    {
        icon: Workflow,
        title: 'Scalable Team Model',
        text: 'Grow your team quickly without the friction of local hiring cycles.',
    },
];

const philippinesAdvantages = [
    {
        title: 'Strong English Proficiency',
        result: 'Clear communication with clients, tenants, vendors, and internal teams without language barriers.',
    },
    {
        title: 'Fast Learners & Highly Adaptable',
        result: 'Faster onboarding, minimal training time, and smoother integration into your operations.',
    },
    {
        title: 'Strong Work Ethic & Accountability',
        result: 'Consistent output and dependable team members you can trust.',
    },
    {
        title: 'Cultural Alignment with U.S. Businesses',
        result: 'Seamless collaboration with your existing team and clients.',
    },
    {
        title: 'Customer Service Excellence',
        result: 'Better client interactions, higher satisfaction, and improved retention.',
    },
    {
        title: 'Long-Term Commitment & Team Stability',
        result: 'Reduced hiring disruption and long-term team continuity.',
    },
];

let staggerObserver: IntersectionObserver | null = null;

onMounted(() => {
    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;
    const targets = document.querySelectorAll<HTMLElement>(
        '[data-stagger-group]',
    );

    if (reduceMotion) {
        targets.forEach((el) => el.classList.add('is-visible'));

        return;
    }

    staggerObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    staggerObserver?.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.18 },
    );
    targets.forEach((el) => staggerObserver?.observe(el));
});

onUnmounted(() => {
    staggerObserver?.disconnect();
    staggerObserver = null;
});
</script>

<template>
    <MarketingLayout
        title="About | CorePathBPO"
        description="CorePathBPO.com Corp helps small and mid-sized U.S. businesses build dedicated offshore teams without the cost and complexity of traditional hiring."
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
                        <span class="text-white">About</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        Offshore workforce solutions for
                        <span class="text-[#7bc043]">
                            <TypewriterText :words="rotatingAudiences" />
                        </span>
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        CorePathBPO.com Corp helps small and mid-sized U.S.
                        businesses build dedicated teams without the cost and
                        complexity of traditional hiring.
                    </p>
                </div>
            </section>

            <!-- MISSION & VISION -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 h-24 w-24 opacity-25 lg:left-12"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-6 bottom-12 h-28 w-28 opacity-20 lg:right-16"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-6 md:grid-cols-2">
                        <article
                            class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-10"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Our Mission
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                Empowering scale, removing overhead.
                            </h2>
                            <p
                                class="mt-4 text-sm leading-7 text-[#4b6074] md:text-base md:leading-8"
                            >
                                To empower companies to scale efficiently by
                                providing dedicated offshore teams supported by
                                enterprise-grade infrastructure, delivering cost
                                efficiency, operational reliability, and full
                                workforce control without traditional overhead.
                            </p>
                        </article>
                        <article
                            class="rounded-2xl bg-[#0b2545] p-7 text-white lg:p-10"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Our Vision
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight md:text-3xl"
                            >
                                The most trusted offshore partner.
                            </h2>
                            <p
                                class="mt-4 text-sm leading-7 text-white/75 md:text-base md:leading-8"
                            >
                                To be the most trusted offshore workforce
                                partner for small and mid-sized U.S. businesses,
                                delivering reliable, high-quality results with
                                measurable business impact.
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- WHY CHOOSE US -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-10"
                />
                <DecorShape
                    variant="rings"
                    color="#0b2545"
                    class="mk-spin-slow pointer-events-none absolute -bottom-20 -left-16 h-64 w-64 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Why Choose CorePathBPO
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            What sets us apart
                        </h2>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(item, index) in whyChooseUs"
                            :key="item.title"
                            class="stagger-item group rounded-xl border border-[#eceee6] bg-white p-6 transition hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                            :style="{ '--stagger-delay': `${index * 80}ms` }"
                        >
                            <div
                                class="grid h-11 w-11 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043] transition group-hover:bg-[#7bc043] group-hover:text-white"
                            >
                                <component :is="item.icon" class="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-[#0b2545]">
                                {{ item.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ item.text }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- CORE VALUES -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="wave"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-10 right-10 h-12 w-48 opacity-30"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute bottom-16 left-8 h-20 w-20 opacity-30"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Core Values
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Standards that shape how we support every client.
                        </h2>
                    </div>
                    <div class="mt-10 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="value in values"
                            :key="value"
                            class="flex items-center gap-3 rounded-xl border border-[#eceee6] bg-white p-5 transition hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                        >
                            <span
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043]"
                            >
                                <CheckCircle2 class="h-4 w-4" />
                            </span>
                            <span class="text-sm font-bold text-[#0b2545]">
                                {{ value }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TALENT FROM PHILIPPINES -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute top-16 right-10 h-32 w-32 opacity-25"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -bottom-12 -left-12 h-56 w-56 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Talent from the Philippines
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            A proven workforce for U.S. businesses
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                            Companies across the U.S. continue to build teams in
                            the Philippines because of strong alignment with
                            Western business standards — communication,
                            adaptability, and work ethic.
                        </p>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(item, index) in philippinesAdvantages"
                            :key="item.title"
                            class="stagger-item rounded-xl border border-[#eceee6] bg-white p-6"
                            :style="{ '--stagger-delay': `${index * 80}ms` }"
                        >
                            <CheckCircle2 class="h-6 w-6 text-[#7bc043]" />
                            <h3 class="mt-4 text-base font-bold text-[#0b2545]">
                                {{ item.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ item.result }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- LIFE AT COREPATH -->
            <section
                class="border-t border-[#eceee6] bg-[#f8faf6] py-16 lg:py-20"
            >
                <div
                    class="mx-auto flex max-w-7xl flex-col items-start gap-6 px-5 lg:flex-row lg:items-center lg:justify-between lg:px-8"
                >
                    <div class="max-w-xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Life at CorePath
                        </p>
                        <h2
                            class="mt-3 text-2xl leading-tight font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            The part an org chart doesn't show
                        </h2>
                        <p class="mt-3 text-base leading-7 text-[#4b6074]">
                            Team events, celebrations, and everyday moments on
                            the floor — a look at who we actually are.
                        </p>
                    </div>
                    <Link
                        :href="life.index.url()"
                        class="group inline-flex shrink-0 items-center justify-center gap-2 rounded-md border border-[#0b2545] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-[#0b2545] transition hover:bg-[#0b2545] hover:text-white"
                    >
                        Browse the gallery
                        <ArrowRight
                            class="h-4 w-4 transition group-hover:translate-x-0.5"
                        />
                    </Link>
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
                                    Ready to build with us?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Schedule a free consultation and we'll walk
                                    through the team model, roles, and pricing.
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

<style scoped>
.stagger-grid .stagger-item {
    opacity: 0;
    transform: translateY(20px);
    transition:
        opacity 600ms cubic-bezier(0.2, 0.8, 0.2, 1),
        transform 600ms cubic-bezier(0.2, 0.8, 0.2, 1);
    transition-delay: var(--stagger-delay, 0ms);
}

.stagger-grid.is-visible .stagger-item {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    .stagger-grid .stagger-item {
        transition: none !important;
        opacity: 1 !important;
        transform: none !important;
    }
}
</style>

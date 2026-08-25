<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Check,
    ChevronRight,
    ClipboardList,
    Headphones,
    Phone,
    ShieldCheck,
    Users,
    Workflow,
    X,
} from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { processSteps } from '@/lib/marketing';
import { contact, home, security } from '@/routes';

const heroPhoto = '/how-it-works.jpg';

const bpoSteps = [
    {
        icon: ClipboardList,
        title: 'Identify Roles or Functions',
        text: 'Construction support, accounting and finance, or customer support and operations.',
    },
    {
        icon: Users,
        title: 'Partner with a BPO Provider',
        text: 'The provider recruits and supports qualified staff aligned to your needs.',
    },
    {
        icon: Workflow,
        title: 'Team Integration',
        text: 'Offshore staff work directly within your systems, tools, and processes.',
    },
    {
        icon: Headphones,
        title: 'Ongoing Support',
        text: 'The provider handles HR, infrastructure, and backend operations.',
    },
];

const modernComparison = [
    ['Task-based', 'Dedicated team members'],
    ['Limited control', 'Full client control'],
    ['Shared resources', 'Exclusive staff'],
    ['Minimal integration', 'Fully integrated workflows'],
];

const comparisonRows = [
    ['Hourly Cost', '$25 - $45+', '$7 - $15', '$8 - $15'],
    ['Control', 'High', 'High', 'High'],
    ['Office Setup', 'High Cost', 'None', 'Included'],
    ['Infrastructure', 'Variable', 'Unreliable', 'Enterprise-Grade'],
    ['Scalability', 'Limited', 'Limited', 'High'],
    ['Continuity', 'Medium', 'Low', 'High'],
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
        title="How It Works | CorePathBPO"
        description="A structured approach to scaling your team. You manage your team. We handle recruiting support, onboarding, workspace, HR, payroll, and infrastructure."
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
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-28 right-12 h-32 w-32 opacity-25 lg:right-32"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute right-1/3 -bottom-20 h-72 w-72 opacity-15"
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
                        <span class="text-white">How It Works</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        A structured approach to
                        <span class="text-[#7bc043]">scaling</span>
                        your team.
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        You manage your team. We handle recruiting, onboarding,
                        workspace, HR, payroll, and infrastructure — everything
                        behind the scenes.
                    </p>
                </div>
            </section>

            <!-- HOW BPO WORKS -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-8 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="dots"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-12 left-6 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            How BPO Works
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            You stay in control. We handle the overhead.
                        </h2>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <article
                            v-for="(step, index) in bpoSteps"
                            :key="step.title"
                            class="stagger-item rounded-xl border border-[#eceee6] bg-white p-6"
                            :style="{ '--stagger-delay': `${index * 100}ms` }"
                        >
                            <div
                                class="grid h-10 w-10 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component :is="step.icon" class="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-[#0b2545]">
                                {{ step.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ step.text }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- OUR PROCESS — 5 STEP -->
            <section
                class="relative overflow-hidden bg-[#0b2545] py-16 text-white lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -left-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute right-8 bottom-12 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute top-1/2 -right-20 h-72 w-72 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Our Process
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight md:text-3xl"
                        >
                            Simple. Structured. Scalable.
                        </h2>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-5"
                    >
                        <article
                            v-for="(step, index) in processSteps"
                            :key="step.title"
                            class="stagger-item rounded-xl border border-white/10 bg-white/5 p-5"
                            :style="{ '--stagger-delay': `${index * 100}ms` }"
                        >
                            <div
                                class="grid h-9 w-9 place-items-center rounded-md bg-[#7bc043] text-sm font-black text-white"
                            >
                                {{ index + 1 }}
                            </div>
                            <h3 class="mt-3 text-sm leading-snug font-bold">
                                {{ step.title }}
                            </h3>
                            <p class="mt-2 text-xs leading-5 text-white/70">
                                {{ step.text }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- MODERN BPO VS TRADITIONAL -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-16 right-10 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="wave"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute bottom-10 left-10 h-12 w-48 opacity-30"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-2xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Modern BPO vs Traditional Outsourcing
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            You're not outsourcing your business — you're
                            building your team more efficiently.
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                            Many business owners associate BPO with outsourcing
                            tasks. Modern BPO has evolved significantly.
                        </p>
                    </div>
                    <div class="mt-10 grid gap-4 md:grid-cols-2">
                        <div
                            class="rounded-xl border border-[#eceee6] bg-white p-7"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                            >
                                Traditional Outsourcing
                            </p>
                            <ul class="mt-5 space-y-3">
                                <li
                                    v-for="row in modernComparison"
                                    :key="row[0]"
                                    class="flex items-start gap-2.5 text-sm text-[#4b6074]"
                                >
                                    <span
                                        class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#fbe9e8] text-[#c44b44]"
                                    >
                                        <X class="h-3 w-3" />
                                    </span>
                                    {{ row[0] }}
                                </li>
                            </ul>
                        </div>
                        <div class="rounded-xl bg-[#0b2545] p-7 text-white">
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Modern BPO — CorePathBPO Model
                            </p>
                            <ul class="mt-5 space-y-3">
                                <li
                                    v-for="row in modernComparison"
                                    :key="row[1]"
                                    class="flex items-start gap-2.5 text-sm font-bold"
                                >
                                    <span
                                        class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]"
                                    >
                                        <Check class="h-3 w-3" />
                                    </span>
                                    {{ row[1] }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- COMPARATIVE TABLE -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-12 -right-12 h-64 w-64 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float pointer-events-none absolute bottom-12 left-8 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-2xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Comparative Analysis
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            CorePathBPO vs U.S. Hiring vs Direct VA
                        </h2>
                    </div>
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
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            Category
                                        </th>
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            U.S. Hiring
                                        </th>
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            Direct Virtual Assistant
                                        </th>
                                        <th
                                            class="bg-[#7bc043] px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            CorePathBPO.com
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#eceee6]">
                                    <tr
                                        v-for="row in comparisonRows"
                                        :key="row[0]"
                                    >
                                        <td
                                            class="px-5 py-3.5 font-bold text-[#0b2545]"
                                        >
                                            {{ row[0] }}
                                        </td>
                                        <td class="px-5 py-3.5 text-[#4b6074]">
                                            {{ row[1] }}
                                        </td>
                                        <td class="px-5 py-3.5 text-[#4b6074]">
                                            {{ row[2] }}
                                        </td>
                                        <td
                                            class="bg-[#edf7e8] px-5 py-3.5 font-bold text-[#0b2545]"
                                        >
                                            {{ row[3] }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- DUE DILIGENCE -->
            <section class="bg-white py-14 lg:py-16">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="flex flex-col gap-6 rounded-2xl border border-[#eceee6] bg-[#f5f7f9] px-8 py-10 lg:flex-row lg:items-center lg:justify-between lg:px-12"
                    >
                        <div class="flex items-start gap-5">
                            <div
                                class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                            >
                                <ShieldCheck class="h-6 w-6" />
                            </div>
                            <div class="max-w-2xl">
                                <h2
                                    class="text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
                                >
                                    Running due diligence on us?
                                </h2>
                                <p
                                    class="mt-3 text-sm leading-7 text-[#4b6074] md:text-base"
                                >
                                    NDAs, employee screening, managed devices,
                                    multi-factor authentication, access control,
                                    backups, fiber and Starlink redundancy,
                                    generator power, and Philippine employment
                                    compliance — documented in one place.
                                </p>
                            </div>
                        </div>
                        <Link
                            :href="security.url()"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#0b2545] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#16375f] lg:shrink-0"
                        >
                            Security &amp; Compliance
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </Link>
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
                                    Start with a consultation.
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Tell us what you're scaling. We'll map an
                                    offshore team, timeline, and pricing that
                                    fits your operation.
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

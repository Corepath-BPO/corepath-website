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
    Users,
} from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import TypewriterText from '@/components/marketing/TypewriterText.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { roles, servicesList } from '@/lib/marketing';
import { contact, home } from '@/routes';

const heroPhoto = '/services.jpg';

const rotatingRoles = [
    'admin support',
    'accounting',
    'customer service',
    'leasing',
    'operations',
];

const pricingIncludes = [
    'Employee compensation and government mandated benefits',
    'HMO prepaid healthcare plan for employee and insurance coverage',
    'Office and computer equipment',
    'IT infrastructure',
    'HR and admin support',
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
        title="Services | CorePathBPO"
        description="Dedicated offshore staff for admin, property management, accounting, customer service, leasing, and operations — fully supported by CorePathBPO."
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
                        <span class="text-[#7bc043]">
                            <TypewriterText :words="rotatingRoles" />
                        </span>
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        Build reliable support across admin, property
                        management, accounting, customer service, leasing,
                        marketing, and operations.
                    </p>
                </div>
            </section>

            <!-- ROLES WE SUPPORT -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-8 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="wave"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-10 left-8 h-12 w-48 opacity-20"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
                        <div>
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Roles We Support
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                Build the team you need
                            </h2>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                From admin to accounting, leasing to IT —
                                dedicated employees trained on your systems and
                                aligned to your processes.
                            </p>
                        </div>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <div
                                v-for="role in roles"
                                :key="role"
                                class="flex items-center gap-3 rounded-lg border border-[#eceee6] bg-white p-4 text-sm font-bold text-[#0b2545]"
                            >
                                <Users
                                    class="h-4 w-4 shrink-0 text-[#7bc043]"
                                />
                                {{ role }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SERVICES GRID -->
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
                            Service Areas
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            What your offshore team can handle
                        </h2>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2"
                    >
                        <article
                            v-for="(service, index) in servicesList"
                            :key="service.title"
                            class="stagger-item rounded-2xl border border-[#eceee6] bg-white p-7"
                            :style="{ '--stagger-delay': `${index * 70}ms` }"
                        >
                            <h3
                                class="text-lg font-black tracking-tight text-[#0b2545]"
                            >
                                {{ service.title }}
                            </h3>
                            <ul class="mt-5 space-y-2.5">
                                <li
                                    v-for="item in service.items"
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
                                    Don't see your role here?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    We tailor teams to each business. Tell us
                                    what you're scaling and we'll map a setup
                                    that fits.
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

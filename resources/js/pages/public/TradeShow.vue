<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeCheck,
    Building2,
    CalendarDays,
    Check,
    Clock,
    ExternalLink,
    Gift,
    Layers,
    MapPin,
    MessagesSquare,
    Minus,
    PiggyBank,
    PlayCircle,
    Plus,
    ShieldCheck,
    Store,
    UserCheck,
    Wifi,
    Workflow,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import TradeShowForm from '@/components/marketing/TradeShowForm.vue';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { Choice } from '@/lib/forms';
import { home } from '@/routes';

type Card = { title: string; text: string };
type Meeting = 'booth' | 'call';
type NamedLink = { label: string; href: string };

type Show = {
    name: string;
    short_name: string;
    website: string;
    city: string;
    /** Null until confirmed; the page leaves out whatever is not. */
    venue: string | null;
    hall: string | null;
    booth: string | null;
    dates: string;
    /** When the show floor opens (ISO 8601); the countdown runs to it. */
    opens_at: string;
    /** Follow the show's phase: before, during, or after it. */
    eyebrow: string;
    primary_cta: string;
    /** The CoreSched booking page; null falls back to the request form. */
    booking_url: string | null;
    offer: { heading: string; text: string } | null;
    hero: {
        headline: string;
        highlight: string;
        subheading: string;
        heading: string;
        paragraphs: string[];
        secondary_cta: string;
        secondary_href: string;
    };
    stats: { value: string; label: string }[];
    capacity: {
        heading: string;
        paragraphs: string[];
        benefits_heading: string;
        benefits: string[];
    };
    roles: {
        heading: string;
        items: (Card & {
            href: string | null;
            image: string;
            image_alt: string;
        })[];
        other: { image: string; heading: string; text: string; cta: string };
    };
    model: {
        heading: string;
        paragraphs: string[];
        reasons_heading: string;
        reasons: Card[];
    };
    team: {
        heading: string;
        subheading: string;
        paragraphs: string[];
        /** Either link may be null, and the page leaves it out. */
        spotlight: NamedLink | null;
        tour: (NamedLink & { text: string }) | null;
    };
    accountability: {
        heading: string;
        paragraphs: string[];
        items: Card[];
        closing: string;
    };
    savings: {
        heading: string;
        paragraphs: string[];
        request_heading: string;
        request_text: string;
        cta: string;
        disclaimer: string;
    };
    steps: { heading: string; items: Card[] };
    faq: { heading: string; items: { question: string; answer: string }[] };
    closing: {
        heading: string;
        subheading: string;
        text: string;
        pitch: string;
        booth_cta: string;
        virtual_cta: string;
        cant_attend: string;
    };
    form: Record<
        string,
        { tab: string; heading: string; text: string; submit: string }
    >;
    disclaimer: string;
};

const props = defineProps<{
    show: Show;
    /** Where the show stands today, which decides how the page talks. */
    phase: 'upcoming' | 'live' | 'past';
    meetingOptions: Choice[];
    engagementTypes: Choice[];
}>();

const boothOpen = computed(() =>
    props.meetingOptions.some((option) => option.value === 'booth'),
);

/** Where the show is, as one line: "February 2–4, 2027 | West Hall | …". */
const showLine = computed(() =>
    [
        props.show.dates,
        props.show.hall,
        props.show.booth ? `Booth ${props.show.booth}` : null,
        props.show.venue ?? props.show.city,
    ]
        .filter(Boolean)
        .join(' | '),
);

const roleTitles = computed(() =>
    props.show.roles.items.map((role) => role.title),
);

const meeting = ref(props.meetingOptions[0]?.value ?? 'call');

const formOpen = ref(false);

/** Opens the form in its pop-up, on the given tab. */
const openForm = (value: Meeting) => {
    meeting.value = value === 'booth' && !boothOpen.value ? 'call' : value;
    formOpen.value = true;
};

/**
 * What a meeting button renders as: a link straight to the CoreSched booking
 * page when one is set, otherwise a button that opens the request form on the
 * meeting it asks for.
 */
const meetingTrigger = (value: Meeting) => {
    const href = props.show.booking_url;

    return href
        ? { tag: 'a', attrs: { href, target: '_blank', rel: 'noopener' } }
        : {
              tag: 'button',
              attrs: { type: 'button', onClick: () => openForm(value) },
          };
};

const triggers = computed(() => ({
    primary: meetingTrigger(props.phase === 'past' ? 'call' : 'booth'),
    booth: meetingTrigger('booth'),
    call: meetingTrigger('call'),
}));

/** Whether the team section has any links to show beside its text. */
const hasTeamLinks = computed(
    () => props.show.team.spotlight !== null || props.show.team.tour !== null,
);

const reasonIcons = [UserCheck, Building2, Clock, Workflow, Layers, PiggyBank];
const accountabilityIcons = [
    BadgeCheck,
    MessagesSquare,
    Check,
    Wifi,
    ShieldCheck,
];

/** New homes framing up: Unsplash photo AmGQi4pF_lE, free under its licence. */
const heroPhoto = '/ibs-hero.jpg';

const openFaq = ref<number | null>(0);

const toggleFaq = (index: number) => {
    openFaq.value = openFaq.value === index ? null : index;
};

// --- Countdown to the show floor opening ---
// Ticks only in the browser: the time left is the visitor's "now", which the
// server cannot know. Until the first tick the numbers read as dashes.
const now = ref<number | null>(null);
let ticker: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    now.value = Date.now();
    ticker = setInterval(() => (now.value = Date.now()), 1000);
});

onUnmounted(() => clearInterval(ticker));

const countdown = computed(() => {
    const units = ['days', 'hours', 'minutes', 'seconds'] as const;

    if (now.value === null) {
        return units.map((label) => ({ label, value: '--' }));
    }

    const left = Math.max(0, Date.parse(props.show.opens_at) - now.value);
    const values = [
        Math.floor(left / 86_400_000),
        Math.floor(left / 3_600_000) % 24,
        Math.floor(left / 60_000) % 60,
        Math.floor(left / 1000) % 60,
    ];

    return units.map((label, index) => ({
        label,
        value: String(values[index]).padStart(2, '0'),
    }));
});

/** Delay between cards as a grid staggers into view. */
const stagger = (index: number) => ({ '--stagger-delay': `${index * 90}ms` });
</script>

<template>
    <MarketingLayout
        :title="`Meet CorePathBPO at ${show.short_name}${show.booth ? ` — Booth ${show.booth}` : ''}`"
        description="Meet CorePathBPO at IBS 2027 in Las Vegas, Booth W4963. Discover dedicated offshore construction estimators, coordinators, CAD and accounting support."
        transparent-header
        hide-header-cta
    >
        <main class="bg-white">
            <!-- HERO -->
            <section class="relative overflow-hidden bg-[#0b2545]">
                <OptimizedPicture
                    :src="heroPhoto"
                    alt=""
                    fetchpriority="high"
                    class="mk-kenburns absolute inset-0 h-full w-full object-cover"
                />
                <div
                    class="absolute inset-0 bg-gradient-to-b from-[#0b2545]/90 via-[#0b2545]/75 to-[#0b2545]/95"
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
                    class="mk-float pointer-events-none absolute right-12 bottom-12 hidden h-28 w-28 opacity-25 sm:block lg:right-32"
                />

                <div
                    class="relative mx-auto flex w-full max-w-7xl flex-col items-center px-5 pt-36 pb-16 text-center text-white lg:px-8 lg:pt-44 lg:pb-20"
                >
                    <p
                        class="mk-enter text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ show.eyebrow }} · {{ show.short_name }}
                    </p>
                    <h1
                        class="mk-enter mt-4 max-w-4xl text-5xl leading-[1.02] font-black tracking-tight uppercase md:text-6xl lg:text-7xl"
                        style="--enter-delay: 100ms"
                    >
                        {{ show.hero.headline }}
                        <span class="block text-[#7bc043]">
                            {{ show.hero.highlight }}
                        </span>
                    </h1>
                    <p
                        class="mk-enter mt-6 max-w-3xl text-lg font-bold text-white md:text-xl"
                        style="--enter-delay: 220ms"
                    >
                        {{ show.hero.subheading }}
                    </p>

                    <ul
                        class="mk-enter mt-6 flex flex-wrap justify-center gap-2.5 text-sm font-bold text-white/90"
                        style="--enter-delay: 320ms"
                    >
                        <li
                            class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2"
                        >
                            <CalendarDays class="h-4 w-4 text-[#7bc043]" />
                            {{ show.dates }}
                        </li>
                        <li
                            class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2"
                        >
                            <MapPin class="h-4 w-4 text-[#7bc043]" />
                            {{ show.venue ?? show.city }}
                            <template v-if="show.hall">
                                · {{ show.hall }}
                            </template>
                        </li>
                        <li
                            v-if="show.booth && phase !== 'past'"
                            class="mk-glow inline-flex items-center gap-2 rounded-full bg-[#7bc043] px-4 py-2 text-white"
                        >
                            <Store class="h-4 w-4" />
                            Booth {{ show.booth }}
                        </li>
                    </ul>

                    <div
                        class="mk-enter mt-8 flex w-full flex-col items-stretch gap-3 sm:w-auto sm:flex-row sm:items-center"
                        style="--enter-delay: 420ms"
                    >
                        <component
                            :is="triggers.primary.tag"
                            v-bind="triggers.primary.attrs"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                        >
                            {{ show.primary_cta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </component>
                        <Link
                            :href="show.hero.secondary_href"
                            class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 bg-white/5 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/15"
                        >
                            {{ show.hero.secondary_cta }}
                        </Link>
                    </div>
                </div>

                <!-- BELOW THE HERO -->
                <div class="relative border-t border-white/10 bg-white/[0.03]">
                    <dl
                        data-stagger-group
                        class="stagger-grid mx-auto grid max-w-5xl gap-6 px-5 py-8 text-center sm:grid-cols-3 lg:px-8"
                    >
                        <div
                            v-for="(stat, index) in show.stats"
                            :key="stat.label"
                            class="stagger-item"
                            :style="stagger(index)"
                        >
                            <dt
                                class="text-2xl font-black text-white md:text-3xl"
                            >
                                {{ stat.value }}
                            </dt>
                            <dd class="mt-1 text-sm text-white/70">
                                {{ stat.label }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <!-- COUNTDOWN to the show floor opening; gone once it opens -->
            <section
                v-if="phase === 'upcoming'"
                class="relative overflow-hidden bg-gradient-to-r from-[#0b2545] via-[#13365f] to-[#0b2545] text-white"
            >
                <div
                    class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#7bc043]/50 to-transparent"
                    aria-hidden="true"
                ></div>
                <div
                    class="relative mx-auto grid max-w-7xl items-center gap-8 px-5 py-12 lg:grid-cols-[1fr_auto_1.35fr] lg:gap-12 lg:px-8 lg:py-14"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ show.eyebrow }}
                        </p>
                        <h2
                            class="mt-2 text-3xl font-black tracking-tight uppercase md:text-4xl"
                        >
                            Countdown to {{ show.short_name }}
                        </h2>
                        <p class="mt-3 text-base leading-7 text-white/75">
                            {{ showLine }}
                        </p>
                    </div>
                    <div
                        class="hidden h-28 w-px bg-white/20 lg:block"
                        aria-hidden="true"
                    ></div>
                    <dl class="grid grid-cols-4 gap-2 text-center sm:gap-4">
                        <div
                            v-for="unit in countdown"
                            :key="unit.label"
                            class="rounded-xl border border-white/10 bg-white/5 px-2 py-4 sm:py-5"
                        >
                            <dt
                                class="text-4xl font-black tracking-tight tabular-nums sm:text-6xl"
                            >
                                {{ unit.value }}
                            </dt>
                            <dd
                                class="mt-1 text-xs font-bold tracking-wider text-[#7bc043] uppercase sm:text-sm"
                            >
                                {{ unit.label }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <!-- SHOW OFFER, only once there is one -->
            <section
                v-if="show.offer"
                class="border-b border-[#eceee6] bg-[#f7fbf3] py-10"
            >
                <div
                    class="mx-auto flex max-w-7xl flex-col gap-5 px-5 sm:flex-row sm:items-center lg:px-8"
                >
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-[#7bc043] text-white"
                    >
                        <Gift class="h-6 w-6" />
                    </span>
                    <div class="flex-1">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ show.short_name }} offer
                        </p>
                        <h2
                            class="mt-1 text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
                        >
                            {{ show.offer.heading }}
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-[#4b6074]">
                            {{ show.offer.text }}
                        </p>
                    </div>
                    <component
                        :is="triggers.primary.tag"
                        v-bind="triggers.primary.attrs"
                        class="inline-flex items-center justify-center gap-2 rounded-md bg-[#0b2545] px-5 py-3 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#13365f]"
                    >
                        Claim it
                        <ArrowRight class="h-4 w-4" />
                    </component>
                </div>
            </section>

            <!-- INTRO + CAPACITY -->
            <section class="bg-white py-16 lg:py-20">
                <div
                    class="mx-auto grid max-w-7xl gap-12 px-5 lg:grid-cols-2 lg:gap-16 lg:px-8"
                >
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ show.hero.heading }}
                        </h2>
                        <div
                            class="mt-5 space-y-4 text-base leading-7 text-[#4b6074]"
                        >
                            <p
                                v-for="paragraph in show.hero.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ show.capacity.heading }}
                        </h2>
                        <div
                            class="mt-5 space-y-4 text-base leading-7 text-[#4b6074]"
                        >
                            <p
                                v-for="paragraph in show.capacity.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mx-auto mt-12 max-w-7xl px-5 lg:px-8">
                    <div
                        class="rounded-2xl border border-[#eceee6] bg-[#f7fbf3] p-7 lg:p-10"
                    >
                        <h3 class="text-lg font-black text-[#0b2545]">
                            {{ show.capacity.benefits_heading }}
                        </h3>
                        <ul
                            data-stagger-group
                            class="stagger-grid mt-5 grid gap-3 md:grid-cols-2"
                        >
                            <li
                                v-for="(benefit, index) in show.capacity
                                    .benefits"
                                :key="benefit"
                                :style="stagger(index)"
                                class="stagger-item flex items-start gap-2.5 text-sm leading-6 text-[#2b415b]"
                            >
                                <span
                                    class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]/20 text-[#7bc043]"
                                >
                                    <Check class="h-3 w-3" />
                                </span>
                                {{ benefit }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- ROLES -->
            <section
                id="roles"
                class="scroll-mt-24 bg-[#f5f7f9] py-16 lg:py-20"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ show.roles.heading }}
                    </h2>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <component
                            :is="role.href ? Link : 'article'"
                            v-for="(role, index) in show.roles.items"
                            :key="role.title"
                            :href="role.href ?? undefined"
                            :style="stagger(index)"
                            class="stagger-item mk-lift group flex flex-col overflow-hidden rounded-2xl border border-[#eceee6] bg-white hover:border-[#7bc043]/60"
                        >
                            <div
                                class="relative aspect-[16/10] overflow-hidden bg-[#0b2545]"
                            >
                                <OptimizedPicture
                                    :src="role.image"
                                    :alt="role.image_alt"
                                    loading="lazy"
                                    decoding="async"
                                    width="800"
                                    height="500"
                                    class="mk-zoom h-full w-full object-cover"
                                />
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-[#0b2545]/70 via-[#0b2545]/10 to-transparent"
                                    aria-hidden="true"
                                ></div>
                                <span
                                    class="absolute bottom-4 left-5 grid h-9 w-9 place-items-center rounded-lg bg-[#7bc043] text-sm font-black text-white shadow-lg shadow-black/20 transition duration-300 group-hover:scale-110 group-hover:-rotate-6"
                                >
                                    {{ String(index + 1).padStart(2, '0') }}
                                </span>
                            </div>
                            <div class="flex flex-1 flex-col p-7">
                                <h3
                                    class="text-base font-black text-[#0b2545] transition-colors group-hover:text-[#13365f]"
                                >
                                    {{ role.title }}
                                </h3>
                                <p
                                    class="mt-2 flex-1 text-sm leading-6 text-[#4b6074]"
                                >
                                    {{ role.text }}
                                </p>
                                <span
                                    v-if="role.href"
                                    class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7bc043]"
                                >
                                    Learn more
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-1"
                                    />
                                </span>
                            </div>
                        </component>

                        <div
                            class="stagger-item mk-lift group relative flex flex-col justify-end overflow-hidden rounded-2xl bg-[#0b2545] p-7 text-white"
                            :style="stagger(show.roles.items.length)"
                        >
                            <OptimizedPicture
                                :src="show.roles.other.image"
                                alt=""
                                loading="lazy"
                                decoding="async"
                                class="mk-zoom absolute inset-0 h-full w-full object-cover opacity-35"
                            />
                            <div
                                class="absolute inset-0 bg-gradient-to-t from-[#0b2545] via-[#0b2545]/85 to-[#0b2545]/40"
                                aria-hidden="true"
                            ></div>
                            <div class="relative flex flex-1 flex-col pt-24">
                                <h3 class="text-lg font-black">
                                    {{ show.roles.other.heading }}
                                </h3>
                                <p
                                    class="mt-2 flex-1 text-sm leading-6 text-white/80"
                                >
                                    {{ show.roles.other.text }}
                                </p>
                                <component
                                    :is="triggers.call.tag"
                                    v-bind="triggers.call.attrs"
                                    class="group/cta mt-5 inline-flex items-center justify-center gap-2 self-start rounded-md bg-[#7bc043] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#69a935]"
                                >
                                    {{ show.roles.other.cta }}
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover/cta:translate-x-1"
                                    />
                                </component>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- DEDICATED MODEL -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ show.model.heading }}
                        </h2>
                        <div
                            class="mt-5 space-y-4 text-base leading-7 text-[#4b6074]"
                        >
                            <p
                                v-for="paragraph in show.model.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>

                    <h3 class="mt-14 text-lg font-black text-[#0b2545]">
                        {{ show.model.reasons_heading }}
                    </h3>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(reason, index) in show.model.reasons"
                            :key="reason.title"
                            :style="stagger(index)"
                            class="stagger-item mk-lift group rounded-xl border border-[#eceee6] bg-white p-7 hover:border-[#7bc043]/60"
                        >
                            <span
                                class="mk-icon-pop grid h-11 w-11 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component
                                    :is="
                                        reasonIcons[index % reasonIcons.length]
                                    "
                                    class="h-5 w-5"
                                />
                            </span>
                            <h4
                                class="mt-4 text-base font-black text-[#0b2545]"
                            >
                                {{ reason.title }}
                            </h4>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ reason.text }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- REAL EMPLOYEES AND OFFICE -->
            <section
                class="relative overflow-hidden bg-[#0b2545] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -bottom-16 -left-16 h-64 w-64 opacity-10"
                />
                <div
                    :class="[
                        'relative mx-auto grid max-w-7xl gap-10 px-5 text-white lg:items-center lg:px-8',
                        { 'lg:grid-cols-2': hasTeamLinks },
                    ]"
                >
                    <div
                        :class="{
                            'mx-auto max-w-3xl text-center': !hasTeamLinks,
                        }"
                    >
                        <h2
                            class="text-2xl font-black tracking-tight md:text-3xl"
                        >
                            {{ show.team.heading }}
                        </h2>
                        <p class="mt-3 text-lg font-bold text-[#7bc043]">
                            {{ show.team.subheading }}
                        </p>
                        <div
                            class="mt-5 space-y-4 text-base leading-7 text-white/75"
                        >
                            <p
                                v-for="paragraph in show.team.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>
                    <div
                        v-if="hasTeamLinks"
                        data-stagger-group
                        class="stagger-grid grid gap-4"
                    >
                        <Link
                            v-if="show.team.spotlight"
                            :href="show.team.spotlight.href"
                            :style="stagger(0)"
                            class="stagger-item group flex items-center justify-between gap-4 rounded-xl border border-white/15 bg-white/5 p-6 transition hover:border-[#7bc043] hover:bg-white/10"
                        >
                            <span class="flex items-center gap-4">
                                <span
                                    class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#7bc043] text-white"
                                >
                                    <UserCheck class="h-5 w-5" />
                                </span>
                                <span class="text-base font-black">
                                    {{ show.team.spotlight.label }}
                                </span>
                            </span>
                            <ArrowRight
                                class="h-5 w-5 shrink-0 text-[#7bc043] transition group-hover:translate-x-0.5"
                            />
                        </Link>
                        <Link
                            v-if="show.team.tour"
                            :href="show.team.tour.href"
                            :style="stagger(1)"
                            class="stagger-item group flex items-center justify-between gap-4 rounded-xl border border-white/15 bg-white/5 p-6 transition hover:border-[#7bc043] hover:bg-white/10"
                        >
                            <span class="flex items-center gap-4">
                                <span
                                    class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#7bc043] text-white"
                                >
                                    <PlayCircle class="h-5 w-5" />
                                </span>
                                <span>
                                    <span class="block text-base font-black">
                                        {{ show.team.tour.label }}
                                    </span>
                                    <span
                                        class="mt-1 block text-sm text-white/70"
                                    >
                                        {{ show.team.tour.text }}
                                    </span>
                                </span>
                            </span>
                            <ArrowRight
                                class="h-5 w-5 shrink-0 text-[#7bc043] transition group-hover:translate-x-0.5"
                            />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- ACCOUNTABILITY -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ show.accountability.heading }}
                        </h2>
                        <div
                            class="mt-5 space-y-4 text-base leading-7 text-[#4b6074]"
                        >
                            <p
                                v-for="paragraph in show.accountability
                                    .paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(item, index) in show.accountability.items"
                            :key="item.title"
                            :style="stagger(index)"
                            class="stagger-item mk-lift group rounded-xl border border-[#eceee6] bg-white p-7 hover:border-[#7bc043]/60"
                        >
                            <span
                                class="mk-icon-pop grid h-11 w-11 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component
                                    :is="
                                        accountabilityIcons[
                                            index % accountabilityIcons.length
                                        ]
                                    "
                                    class="h-5 w-5"
                                />
                            </span>
                            <h3
                                class="mt-4 text-base font-black text-[#0b2545]"
                            >
                                {{ item.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ item.text }}
                            </p>
                        </article>
                    </div>
                    <p
                        class="mt-10 text-center text-lg font-black text-[#0b2545]"
                    >
                        {{ show.accountability.closing }}
                    </p>
                </div>
            </section>

            <!-- STAFFING COST COMPARISON -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div
                    class="mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-2 lg:items-center lg:px-8"
                >
                    <div>
                        <h2
                            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            {{ show.savings.heading }}
                        </h2>
                        <div
                            class="mt-5 space-y-4 text-base leading-7 text-[#4b6074]"
                        >
                            <p
                                v-for="paragraph in show.savings.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="mk-lift rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-10"
                    >
                        <h3 class="text-xl font-black text-[#0b2545]">
                            {{ show.savings.request_heading }}
                        </h3>
                        <p class="mt-3 text-sm leading-7 text-[#4b6074]">
                            {{ show.savings.request_text }}
                        </p>
                        <component
                            :is="triggers.call.tag"
                            v-bind="triggers.call.attrs"
                            class="group mt-6 inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] sm:w-auto"
                        >
                            {{ show.savings.cta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </component>
                        <p class="mt-5 text-xs leading-6 text-[#7d8a9a]">
                            {{ show.savings.disclaimer }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- STEPS -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ show.steps.heading }}
                    </h2>
                    <ol
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-5"
                    >
                        <li
                            v-for="(step, index) in show.steps.items"
                            :key="step.title"
                            :style="stagger(index)"
                            class="stagger-item mk-lift group relative overflow-hidden rounded-xl border border-[#eceee6] bg-white p-6 hover:border-[#7bc043]/60"
                        >
                            <span
                                class="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-[#7bc043] transition-transform duration-500 group-hover:scale-x-100"
                                aria-hidden="true"
                            ></span>
                            <span
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Step {{ index + 1 }}
                            </span>
                            <h3
                                class="mt-2 text-base font-black text-[#0b2545]"
                            >
                                {{ step.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ step.text }}
                            </p>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- FAQ -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-8 bottom-20 hidden h-24 w-24 opacity-15 lg:block"
                />
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ show.faq.heading }}
                    </h2>
                    <div data-stagger-group class="stagger-grid mt-8 space-y-3">
                        <div
                            v-for="(item, index) in show.faq.items"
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
                                    class="text-base font-bold text-[#0b2545]"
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
                                class="px-6 pb-6 text-sm leading-7 text-[#4b6074]"
                            >
                                {{ item.answer }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CLOSING -->
            <section
                class="relative overflow-hidden bg-[#0b2545] py-16 lg:py-20"
            >
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-10 right-10 hidden h-24 w-24 opacity-20 sm:block"
                />
                <div
                    class="relative mx-auto max-w-4xl px-5 text-center text-white lg:px-8"
                >
                    <h2 class="text-3xl font-black tracking-tight md:text-4xl">
                        {{ show.closing.heading }}
                    </h2>
                    <p class="mt-4 text-lg font-bold text-[#7bc043]">
                        {{ show.closing.subheading }}
                    </p>
                    <p class="mt-5 text-base leading-7 text-white/75">
                        {{ show.closing.text }}
                    </p>

                    <div
                        v-if="phase !== 'past'"
                        class="mx-auto mt-8 inline-flex flex-col items-center gap-1 rounded-xl border border-white/15 bg-white/5 px-8 py-5"
                    >
                        <span v-if="show.booth" class="text-xl font-black">
                            Visit CorePathBPO at Booth {{ show.booth }}
                        </span>
                        <span class="text-sm text-white/80">
                            {{ showLine }}
                        </span>
                    </div>

                    <p class="mt-8 text-base leading-7 text-white/75">
                        {{ show.closing.pitch }}
                    </p>

                    <div
                        class="mt-8 flex flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center"
                    >
                        <component
                            v-if="boothOpen"
                            :is="triggers.booth.tag"
                            v-bind="triggers.booth.attrs"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                        >
                            {{ show.closing.booth_cta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </component>
                        <component
                            :is="triggers.call.tag"
                            v-bind="triggers.call.attrs"
                            :class="[
                                'inline-flex items-center justify-center gap-2 rounded-md px-6 py-3.5 text-sm font-bold text-white transition',
                                boothOpen
                                    ? 'border border-white/30 bg-white/5 hover:bg-white/15'
                                    : 'bg-[#7bc043] hover:bg-[#69a935]',
                            ]"
                        >
                            {{ show.closing.virtual_cta }}
                        </component>
                    </div>

                    <p class="mt-8 text-sm text-white/70">
                        {{ show.closing.cant_attend }}
                        Visit
                        <Link
                            :href="home.url()"
                            class="font-bold text-[#7bc043] hover:text-[#69a935]"
                        >
                            www.corepathbpo.com
                        </Link>
                        to learn more.
                    </p>
                </div>
            </section>

            <!-- DISCLAIMER -->
            <section class="border-t border-[#eceee6] bg-white py-10">
                <div
                    class="mx-auto flex max-w-4xl flex-col items-center gap-3 px-5 text-center lg:px-8"
                >
                    <p class="text-xs leading-6 text-[#7d8a9a]">
                        {{ show.disclaimer }}
                    </p>
                    <a
                        :href="show.website"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7d8a9a] transition hover:text-[#0b2545]"
                    >
                        About {{ show.short_name }}
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>
                </div>
            </section>

            <!-- MEETING REGISTRATION: opened by every call to action -->
            <Dialog v-model:open="formOpen">
                <!-- Pinned to the marketing colours so the dark theme never reaches it. -->
                <DialogContent
                    :show-close-button="false"
                    class="rounded-2xl border-[#eceee6] bg-white text-[#0b2545] sm:max-w-2xl"
                >
                    <DialogTitle class="sr-only">
                        {{ show.form[meeting].heading }}
                    </DialogTitle>
                    <DialogDescription class="sr-only">
                        {{ show.form[meeting].text }}
                    </DialogDescription>

                    <TradeShowForm
                        v-model:meeting="meeting"
                        class="border-0! p-0! pt-6! lg:p-0! lg:pt-6!"
                        :tabs="show.form"
                        :meeting-options="meetingOptions"
                        :roles="roleTitles"
                        :engagement-types="engagementTypes"
                        @sent="formOpen = false"
                    />

                    <DialogClose
                        class="absolute top-3 right-3 grid h-9 w-9 place-items-center rounded-full text-[#4b6074] transition hover:bg-[#f5f7f9] hover:text-[#0b2545]"
                    >
                        <X class="h-5 w-5" />
                        <span class="sr-only">Close</span>
                    </DialogClose>
                </DialogContent>
            </Dialog>
        </main>
    </MarketingLayout>
</template>

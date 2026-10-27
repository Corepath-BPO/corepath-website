<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Quote,
    Sparkles,
    Trophy,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import * as careers from '@/routes/careers';
import * as life from '@/routes/life';

type Award = {
    id: number;
    name: string;
    role: string | null;
    title: string;
    period: string;
    citation: string | null;
    photo: string | null;
};

const props = defineProps<{
    latest: Award | null;
    years: { year: number; awards: Award[] }[];
    total: number;
}>();

/** Initials, for an honoree whose photo we do not have. */
const initials = (name: string): string =>
    name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');

// --- Detail overlay ---
// Cards carry a clamped citation so the grid stays even; the whole one is read
// here. Everything is already on the page, so opening one costs no request.

/** Every honoree in the order they appear, so the arrows can walk them. */
const ordered = computed<Award[]>(() => [
    ...(props.latest ? [props.latest] : []),
    ...props.years.flatMap((group) => group.awards),
]);

const openIndex = ref<number | null>(null);

const current = computed<Award | null>(() =>
    openIndex.value === null ? null : (ordered.value[openIndex.value] ?? null),
);

const open = (award: Award): void => {
    const index = ordered.value.findIndex((item) => item.id === award.id);

    if (index === -1) {
        return;
    }

    openIndex.value = index;
    // The page behind must not scroll under the overlay.
    document.body.style.overflow = 'hidden';
};

const close = (): void => {
    openIndex.value = null;
    document.body.style.overflow = '';
};

const step = (delta: number): void => {
    if (openIndex.value === null) {
        return;
    }

    const count = ordered.value.length;
    openIndex.value = (openIndex.value + delta + count) % count;
};

const onKey = (event: KeyboardEvent): void => {
    if (openIndex.value === null) {
        return;
    }

    if (event.key === 'Escape') {
        close();
    }

    if (event.key === 'ArrowRight') {
        step(1);
    }

    if (event.key === 'ArrowLeft') {
        step(-1);
    }
};

watch(openIndex, (value) => {
    if (value === null) {
        window.removeEventListener('keydown', onKey);
    } else {
        window.addEventListener('keydown', onKey);
    }
});

// A route change with the overlay open would otherwise leave the body locked.
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
});
</script>

<template>
    <MarketingLayout title="Wall of Fame" transparent-header>
        <div>
            <!-- HERO -->
            <section
                class="relative overflow-hidden bg-[#0b2545] pt-32 pb-20 text-white"
            >
                <div
                    class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#7bc043]/40 to-transparent"
                    aria-hidden="true"
                ></div>
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-24 -right-24 h-96 w-96 opacity-20"
                />

                <div class="relative mx-auto max-w-5xl px-4 text-center">
                    <span
                        class="inline-flex items-center gap-2 rounded-full border border-[#7bc043]/40 bg-[#7bc043]/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#7bc043] uppercase"
                    >
                        <Trophy class="h-3.5 w-3.5" />
                        Wall of Fame
                    </span>
                    <h1
                        class="mt-4 text-4xl font-bold tracking-tight md:text-5xl"
                    >
                        The people behind the work
                    </h1>
                    <p class="mx-auto mt-4 max-w-2xl text-white/70">
                        Every month we recognise colleagues whose work stood out
                        — for their clients, for their teams, and for each
                        other. These are theirs.
                    </p>
                </div>
            </section>

            <!-- CURRENT HONOREE -->
            <section v-if="latest" class="bg-background py-16">
                <div class="mx-auto max-w-4xl px-4">
                    <div
                        class="grid gap-8 rounded-2xl border bg-card p-6 shadow-sm md:grid-cols-[300px_1fr] md:p-10"
                    >
                        <div
                            class="mx-auto aspect-[4/5] w-56 overflow-hidden rounded-2xl bg-primary/10 md:w-full"
                        >
                            <img
                                v-if="latest.photo"
                                :src="latest.photo"
                                :alt="latest.name"
                                class="h-full w-full object-cover"
                                loading="eager"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center text-6xl font-bold text-primary/60"
                            >
                                {{ initials(latest.name) }}
                            </div>
                        </div>

                        <div class="flex flex-col justify-center">
                            <span
                                class="inline-flex w-fit items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold tracking-wider text-primary uppercase"
                            >
                                <Sparkles class="h-3.5 w-3.5" />
                                {{ latest.title }} · {{ latest.period }}
                            </span>
                            <h2 class="mt-3 text-3xl font-bold">
                                {{ latest.name }}
                            </h2>
                            <p v-if="latest.role" class="text-muted-foreground">
                                {{ latest.role }}
                            </p>
                            <blockquote
                                v-if="latest.citation"
                                class="mt-4 flex gap-3 text-muted-foreground"
                            >
                                <Quote
                                    class="h-5 w-5 shrink-0 text-primary/40"
                                />
                                <span class="line-clamp-4 whitespace-pre-line">
                                    {{ latest.citation }}
                                </span>
                            </blockquote>
                            <button
                                type="button"
                                class="mt-4 w-fit text-sm font-semibold text-primary hover:underline"
                                @click="open(latest)"
                            >
                                Read the citation →
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PREVIOUS HONOREES -->
            <section
                v-for="group in years"
                :key="group.year"
                class="border-t bg-background py-12"
            >
                <div class="mx-auto max-w-5xl px-4">
                    <h2
                        class="mb-6 text-sm font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ group.year }}
                    </h2>

                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        <button
                            v-for="award in group.awards"
                            :key="award.id"
                            type="button"
                            class="group flex flex-col overflow-hidden rounded-xl border bg-card text-left transition hover:border-primary/40 hover:shadow-lg focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                            :aria-label="`Read about ${award.name}, ${award.title} for ${award.period}`"
                            @click="open(award)"
                        >
                            <!--
                                The face leads the card. A photo is optional,
                                so the initials fill the same frame rather than
                                collapsing it and leaving a ragged grid.
                            -->
                            <div
                                class="relative aspect-[4/5] w-full overflow-hidden bg-primary/10"
                            >
                                <img
                                    v-if="award.photo"
                                    :src="award.photo"
                                    :alt="award.name"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    loading="lazy"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-5xl font-bold text-primary/60"
                                >
                                    {{ initials(award.name) }}
                                </div>

                                <span
                                    class="absolute top-3 left-3 rounded-full bg-[#0b2545]/80 px-2.5 py-1 text-[11px] font-semibold tracking-wider text-white uppercase backdrop-blur-sm"
                                >
                                    {{ award.period }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col p-5">
                                <p class="font-semibold">{{ award.name }}</p>
                                <p
                                    v-if="award.role"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ award.role }}
                                </p>
                                <p
                                    class="mt-3 text-xs font-semibold tracking-wider text-primary uppercase"
                                >
                                    {{ award.title }}
                                </p>
                                <p
                                    v-if="award.citation"
                                    class="mt-2 line-clamp-3 text-sm whitespace-pre-line text-muted-foreground"
                                >
                                    {{ award.citation }}
                                </p>
                                <span
                                    class="mt-3 text-sm font-semibold text-primary"
                                >
                                    Read more →
                                </span>
                            </div>
                        </button>
                    </div>
                </div>
            </section>

            <!-- EMPTY -->
            <section v-if="!latest" class="bg-background py-20">
                <div class="mx-auto max-w-xl px-4 text-center">
                    <Trophy class="mx-auto h-10 w-10 text-muted-foreground" />
                    <h2 class="mt-4 text-xl font-semibold">
                        Our first honoree is on the way
                    </h2>
                    <p class="mt-2 text-muted-foreground">
                        In the meantime, see what a working year looks like
                        here.
                    </p>
                    <Link
                        :href="life.index.url()"
                        class="mt-4 inline-block font-semibold text-primary hover:underline"
                    >
                        Life at CorePath →
                    </Link>
                </div>
            </section>

            <!-- CTA -->
            <section v-else class="border-t bg-muted/40 py-16">
                <div class="mx-auto max-w-2xl px-4 text-center">
                    <h2 class="text-2xl font-bold">Want your name up here?</h2>
                    <p class="mt-2 text-muted-foreground">
                        {{ total }} colleagues recognised and counting. We are
                        usually hiring.
                    </p>
                    <Link
                        :href="careers.index.url()"
                        class="mt-4 inline-block rounded-lg bg-primary px-5 py-2.5 font-semibold text-primary-foreground transition hover:opacity-90"
                    >
                        See open roles
                    </Link>
                </div>
            </section>

            <!-- HONOREE DETAIL -->
            <Teleport to="body">
                <div
                    v-if="current"
                    class="fixed inset-0 z-100 flex items-center-safe justify-center overflow-y-auto bg-[#0b2545]/95 p-4 backdrop-blur-sm"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="`${current.title} — ${current.name}`"
                    @click.self="close"
                >
                    <button
                        type="button"
                        class="absolute top-5 right-5 z-10 rounded-full bg-black/50 p-2.5 text-white ring-1 ring-white/25 transition hover:bg-black/70"
                        aria-label="Close"
                        @click="close"
                    >
                        <X class="h-5 w-5" />
                    </button>

                    <!--
                        The portrait carries this view: full height of the card
                        beside the citation on a desktop, full width above it on
                        a phone. Only the text column scrolls, so the face never
                        scrolls out from under the words about it.
                    -->
                    <div
                        class="grid max-h-[88vh] w-full max-w-4xl overflow-hidden rounded-2xl bg-card shadow-2xl md:max-h-[80vh] md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
                    >
                        <div
                            class="relative aspect-[4/5] w-full overflow-hidden bg-primary/10 md:aspect-auto md:h-full"
                        >
                            <img
                                v-if="current.photo"
                                :src="current.photo"
                                :alt="current.name"
                                class="h-full w-full object-cover"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center text-7xl font-bold text-primary/60"
                            >
                                {{ initials(current.name) }}
                            </div>
                        </div>

                        <div
                            class="flex min-h-0 flex-col overflow-y-auto p-6 sm:p-8"
                        >
                            <span
                                class="inline-flex w-fit items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold tracking-wider text-primary uppercase"
                            >
                                <Sparkles class="h-3.5 w-3.5" />
                                {{ current.title }} · {{ current.period }}
                            </span>

                            <h2 class="mt-3 text-2xl font-bold sm:text-3xl">
                                {{ current.name }}
                            </h2>
                            <p
                                v-if="current.role"
                                class="text-muted-foreground"
                            >
                                {{ current.role }}
                            </p>

                            <blockquote
                                v-if="current.citation"
                                class="mt-5 flex gap-3 text-muted-foreground"
                            >
                                <Quote
                                    class="h-5 w-5 shrink-0 text-primary/40"
                                />
                                <span class="whitespace-pre-line">
                                    {{ current.citation }}
                                </span>
                            </blockquote>

                            <!-- Stepping controls sit in the card on small
                                 screens, where there is no room beside it. -->
                            <div
                                v-if="ordered.length > 1"
                                class="mt-6 flex items-center justify-between gap-3 border-t pt-4 md:hidden"
                            >
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 text-sm font-semibold text-primary"
                                    @click.stop="step(-1)"
                                >
                                    <ChevronLeft class="h-4 w-4" />
                                    Previous
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 text-sm font-semibold text-primary"
                                    @click.stop="step(1)"
                                >
                                    Next
                                    <ChevronRight class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <template v-if="ordered.length > 1">
                        <button
                            type="button"
                            class="absolute top-1/2 left-6 z-10 hidden -translate-y-1/2 rounded-full bg-black/50 p-2.5 text-white ring-1 ring-white/25 transition hover:bg-black/70 md:block"
                            aria-label="Previous honoree"
                            @click.stop="step(-1)"
                        >
                            <ChevronLeft class="h-6 w-6" />
                        </button>
                        <button
                            type="button"
                            class="absolute top-1/2 right-6 z-10 hidden -translate-y-1/2 rounded-full bg-black/50 p-2.5 text-white ring-1 ring-white/25 transition hover:bg-black/70 md:block"
                            aria-label="Next honoree"
                            @click.stop="step(1)"
                        >
                            <ChevronRight class="h-6 w-6" />
                        </button>
                    </template>
                </div>
            </Teleport>
        </div>
    </MarketingLayout>
</template>

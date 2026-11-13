<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Check,
    ChevronLeft,
    ChevronRight,
    Link2,
    Play,
    Share2,
    Sparkles,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { spotlight as spotlightIndex, wallOfFame } from '@/routes';
import * as careers from '@/routes/careers';

type Spotlight = {
    id: number;
    slug: string;
    title: string;
    image: string;
    thumb: string;
    width: number;
    height: number;
    /** A YouTube embed URL; opening the spotlight plays it instead of the graphic. */
    video: string | null;
    /** False for a video-only spotlight, whose thumb is YouTube's 16:9 frame. */
    has_graphic: boolean;
    featured: string;
    /** This spotlight's own address on the site. */
    url: string;
    /** The same address, absolute, for sharing. */
    share_url: string;
};

const props = defineProps<{
    spotlights: Spotlight[];
    /** Set when the page was reached at one spotlight's own address. */
    openSlug: string | null;
}>();

// --- Full-size viewer ---
// The grid loads thumbnails; the full graphic is only fetched when opened,
// which matters because a designed graphic's lettering needs the full size.
//
// Opening one visits its own address (a partial reload of nothing but
// openSlug), so the address bar holds the link to share and the server
// counts the view. Closing goes back to /spotlight client-side, with no
// request, so closing is not counted as a visit to the page.

const openIndex = computed<number | null>(() => {
    const index = props.spotlights.findIndex(
        (spotlight) => spotlight.slug === props.openSlug,
    );

    return index === -1 ? null : index;
});

const current = computed<Spotlight | null>(() =>
    openIndex.value === null
        ? null
        : (props.spotlights[openIndex.value] ?? null),
);

const visit = (spotlight: Spotlight, replace = false): void => {
    router.get(
        spotlight.url,
        {},
        {
            only: ['openSlug'],
            preserveState: true,
            preserveScroll: true,
            replace,
        },
    );
};

const open = (index: number): void => {
    const spotlight = props.spotlights[index];

    if (spotlight) {
        visit(spotlight);
    }
};

const close = (): void => {
    router.push({
        url: spotlightIndex.url(),
        props: (currentProps) => ({ ...currentProps, openSlug: null }),
        preserveState: true,
        preserveScroll: true,
    });
};

const step = (delta: number): void => {
    if (openIndex.value === null) {
        return;
    }

    const count = props.spotlights.length;
    const next = props.spotlights[(openIndex.value + delta + count) % count];

    if (next) {
        // Stepping replaces rather than stacks, so Back leaves the viewer
        // instead of walking through every graphic seen.
        visit(next, true);
    }
};

// --- Sharing ---

const copied = ref(false);
let copiedTimer: ReturnType<typeof setTimeout> | undefined;

const canNativeShare = ref(false);

const copyLink = async (spotlight: Spotlight): Promise<void> => {
    try {
        await navigator.clipboard.writeText(spotlight.share_url);
        copied.value = true;
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => (copied.value = false), 2000);
    } catch {
        // Clipboard refused (insecure context, permissions): the address bar
        // already holds the same link.
    }
};

const nativeShare = async (spotlight: Spotlight): Promise<void> => {
    try {
        await navigator.share({
            title: spotlight.title,
            url: spotlight.share_url,
        });
    } catch {
        // Dismissed by the visitor; nothing to do.
    }
};

const facebookUrl = (spotlight: Spotlight): string =>
    `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(spotlight.share_url)}`;

const linkedInUrl = (spotlight: Spotlight): string =>
    `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(spotlight.share_url)}`;

// --- Overlay housekeeping ---

const onKey = (event: KeyboardEvent): void => {
    if (current.value === null) {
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

const lock = (isOpen: boolean): void => {
    // The page behind must not scroll under the overlay.
    document.body.style.overflow = isOpen ? 'hidden' : '';

    if (isOpen) {
        window.addEventListener('keydown', onKey);
    } else {
        window.removeEventListener('keydown', onKey);
    }
};

watch(
    () => current.value !== null,
    (isOpen) => {
        copied.value = false;
        lock(isOpen);
    },
);

onMounted(() => {
    canNativeShare.value = typeof navigator.share === 'function';
    // Arrived at a spotlight's own address: the viewer starts open.
    lock(current.value !== null);
});

// A route change with the overlay open would otherwise leave the body locked.
onBeforeUnmount(() => {
    clearTimeout(copiedTimer);
    lock(false);
});
</script>

<template>
    <MarketingLayout
        :title="
            current
                ? `${current.title} | Employee Spotlight`
                : 'Employee Spotlight'
        "
        :seo-image="current?.image"
        transparent-header
    >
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
                        <Sparkles class="h-3.5 w-3.5" />
                        Employee Spotlight
                    </span>
                    <h1
                        class="mt-4 text-4xl font-bold tracking-tight md:text-5xl"
                    >
                        Meet the people behind the work
                    </h1>
                    <p class="mx-auto mt-4 max-w-2xl text-white/70">
                        One colleague at a time — who they are, what they do,
                        and what they bring to the clients and teams they work
                        with.
                    </p>
                </div>
            </section>

            <!-- GRID -->
            <section v-if="spotlights.length" class="bg-background py-16">
                <div class="mx-auto max-w-6xl px-4">
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        <!-- A real link, so crawlers and a middle-click reach
                             the spotlight's own address; a plain click opens
                             the viewer in place. -->
                        <a
                            v-for="(spotlight, index) in spotlights"
                            :key="spotlight.id"
                            :href="spotlight.url"
                            class="group flex flex-col overflow-hidden rounded-xl border bg-card text-left transition hover:border-primary/40 hover:shadow-lg focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                            :aria-label="`View ${spotlight.title}`"
                            @click.exact.prevent="open(index)"
                        >
                            <!-- One portrait frame for every card, so a row
                                 lines up whether it holds graphics or videos. -->
                            <div
                                :class="[
                                    'relative aspect-[4/5] overflow-hidden',
                                    spotlight.has_graphic
                                        ? 'bg-muted/40'
                                        : 'bg-[#0b2545]',
                                ]"
                            >
                                <span
                                    v-if="spotlight.video"
                                    class="absolute inset-0 z-10 grid place-items-center"
                                    aria-hidden="true"
                                >
                                    <span
                                        class="grid h-16 w-16 place-items-center rounded-full bg-black/60 text-white ring-2 ring-white/80 transition group-hover:scale-110 group-hover:bg-black/75"
                                    >
                                        <Play
                                            class="ml-1 h-7 w-7 fill-current"
                                        />
                                    </span>
                                </span>
                                <img
                                    v-if="spotlight.has_graphic"
                                    :src="spotlight.thumb"
                                    :alt="spotlight.title"
                                    :width="spotlight.width"
                                    :height="spotlight.height"
                                    class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
                                    :loading="index < 3 ? 'eager' : 'lazy'"
                                />
                                <!-- A video alone: its frame, blurred, fills the
                                     portrait card behind the frame itself. -->
                                <template v-else>
                                    <img
                                        :src="spotlight.thumb"
                                        alt=""
                                        aria-hidden="true"
                                        class="absolute inset-0 h-full w-full scale-125 object-cover opacity-50 blur-2xl"
                                        :loading="index < 3 ? 'eager' : 'lazy'"
                                    />
                                    <img
                                        :src="spotlight.thumb"
                                        :alt="spotlight.title"
                                        class="absolute inset-x-0 top-1/2 aspect-video w-full -translate-y-1/2 object-cover shadow-xl transition duration-300 group-hover:scale-105"
                                        :loading="index < 3 ? 'eager' : 'lazy'"
                                    />
                                </template>
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <p
                                    class="text-xs font-semibold tracking-wider text-primary uppercase"
                                >
                                    {{ spotlight.featured }}
                                </p>
                                <p class="mt-1 font-semibold">
                                    {{ spotlight.title }}
                                </p>
                            </div>
                        </a>
                    </div>
                </div>
            </section>

            <!-- EMPTY -->
            <section v-else class="bg-background py-20">
                <div class="mx-auto max-w-xl px-4 text-center">
                    <Sparkles class="mx-auto h-10 w-10 text-muted-foreground" />
                    <h2 class="mt-4 text-xl font-semibold">
                        Our first spotlight is on the way
                    </h2>
                    <p class="mt-2 text-muted-foreground">
                        In the meantime, meet the colleagues we have recognised.
                    </p>
                    <Link
                        :href="wallOfFame.url()"
                        class="mt-4 inline-block font-semibold text-primary hover:underline"
                    >
                        Wall of Fame →
                    </Link>
                </div>
            </section>

            <!-- CTA -->
            <section
                v-if="spotlights.length"
                class="border-t bg-muted/40 py-16"
            >
                <div class="mx-auto max-w-2xl px-4 text-center">
                    <h2 class="text-2xl font-bold">Want to work with them?</h2>
                    <p class="mt-2 text-muted-foreground">
                        We are usually hiring.
                    </p>
                    <Link
                        :href="careers.index.url()"
                        class="mt-4 inline-block rounded-lg bg-primary px-5 py-2.5 font-semibold text-primary-foreground transition hover:opacity-90"
                    >
                        See open roles
                    </Link>
                </div>
            </section>

            <!-- FULL-SIZE VIEWER -->
            <Teleport to="body">
                <div
                    v-if="current"
                    class="fixed inset-0 z-100 flex flex-col items-center justify-center-safe gap-4 overflow-y-auto bg-[#0b2545]/95 p-4 backdrop-blur-sm"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="current.title"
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

                    <!-- Keyed by spotlight, so stepping or closing tears the
                         player down and its sound stops with it. -->
                    <iframe
                        v-if="current.video"
                        :key="`video-${current.id}`"
                        :src="current.video"
                        :title="current.title"
                        class="aspect-video max-h-[80vh] w-full max-w-5xl rounded-lg shadow-2xl"
                        allow="
                            autoplay;
                            encrypted-media;
                            picture-in-picture;
                            fullscreen;
                        "
                    ></iframe>
                    <img
                        v-else
                        :key="current.id"
                        :src="current.image"
                        :alt="current.title"
                        class="max-h-[80vh] max-w-full rounded-lg object-contain shadow-2xl"
                    />
                    <div class="text-center text-white">
                        <p class="font-semibold">{{ current.title }}</p>
                        <p class="text-sm text-white/60">
                            {{ current.featured }}
                        </p>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-center gap-2"
                    >
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-sm font-medium text-white ring-1 ring-white/25 transition hover:bg-white/20"
                            @click="copyLink(current)"
                        >
                            <Check v-if="copied" class="h-4 w-4" />
                            <Link2 v-else class="h-4 w-4" />
                            {{ copied ? 'Link copied' : 'Copy link' }}
                        </button>
                        <a
                            :href="facebookUrl(current)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-sm font-medium text-white ring-1 ring-white/25 transition hover:bg-white/20"
                        >
                            Facebook
                        </a>
                        <a
                            :href="linkedInUrl(current)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-sm font-medium text-white ring-1 ring-white/25 transition hover:bg-white/20"
                        >
                            LinkedIn
                        </a>
                        <button
                            v-if="canNativeShare"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-sm font-medium text-white ring-1 ring-white/25 transition hover:bg-white/20"
                            @click="nativeShare(current)"
                        >
                            <Share2 class="h-4 w-4" />
                            Share
                        </button>
                    </div>

                    <template v-if="spotlights.length > 1">
                        <button
                            type="button"
                            class="absolute top-1/2 left-3 z-10 -translate-y-1/2 rounded-full bg-black/50 p-2.5 text-white ring-1 ring-white/25 transition hover:bg-black/70 md:left-6"
                            aria-label="Previous spotlight"
                            @click.stop="step(-1)"
                        >
                            <ChevronLeft class="h-6 w-6" />
                        </button>
                        <button
                            type="button"
                            class="absolute top-1/2 right-3 z-10 -translate-y-1/2 rounded-full bg-black/50 p-2.5 text-white ring-1 ring-white/25 transition hover:bg-black/70 md:right-6"
                            aria-label="Next spotlight"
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

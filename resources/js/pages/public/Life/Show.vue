<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Images, Loader2, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { home } from '@/routes';
import * as life from '@/routes/life';

type Photo = {
    id: number;
    src: string;
    full: string;
    caption: string | null;
    ratio: number;
};

type Album = {
    title: string;
    slug: string;
    description: string | null;
    event_date: string | null;
    photos_count: number;
    photos: Photo[];
};

const props = defineProps<{
    album: Album;
    isPreview: boolean;
    more: {
        title: string;
        slug: string;
        event_date: string | null;
        photos_count: number;
        cover: string | null;
    }[];
}>();

const openIndex = ref<number | null>(null);
const fullLoaded = ref(false);

/**
 * The album's own first photo stands behind its title. A draft with nothing in
 * it yet still has to render, so it falls back to the shared hero.
 */
const heroPhoto = computed(() => props.album.photos[0]?.full ?? '/hero-bg.jpg');

const current = computed<Photo | null>(() =>
    openIndex.value === null
        ? null
        : (props.album.photos[openIndex.value] ?? null),
);

const open = (index: number): void => {
    openIndex.value = index;
    // The page behind must not scroll under the lightbox.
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

    const count = props.album.photos.length;
    openIndex.value = (openIndex.value + delta + count) % count;
};

// The spinner belongs to the photo being opened, so it resets whenever the
// lightbox moves to a different one.
watch(openIndex, () => {
    fullLoaded.value = false;
});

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

// A route change with the lightbox open would otherwise leave the body locked.
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
    queries.forEach(({ list, handler }) =>
        list.removeEventListener('change', handler),
    );
});

// --- Masonry ---
// Laid out here rather than with CSS `columns`, which balances by splitting a
// single flow: given tall indivisible blocks it fills the first columns past
// the target height and leaves the last one empty, so a four-column grid
// rendered as three and a gap. Assigning each photo to whichever column is
// currently shortest fills all of them and keeps the heights even.
const columnCount = ref(4);

const queries = [
    { list: window.matchMedia('(min-width: 1024px)'), columns: 4 },
    { list: window.matchMedia('(min-width: 768px)'), columns: 3 },
].map((entry) => ({
    ...entry,
    handler: () => {
        columnCount.value = resolveColumns();
    },
}));

function resolveColumns(): number {
    const match = queries.find(({ list }) => list.matches);

    return match ? match.columns : 2;
}

columnCount.value = resolveColumns();
queries.forEach(({ list, handler }) =>
    list.addEventListener('change', handler),
);

/** Photos bucketed into columns, each going to the shortest column so far. */
const columns = computed<{ photo: Photo; index: number }[][]>(() => {
    const buckets: { photo: Photo; index: number }[][] = Array.from(
        { length: columnCount.value },
        () => [],
    );
    // Height of a column relative to its width: a 3:2 photo is 0.67 tall.
    const heights = new Array(columnCount.value).fill(0);

    props.album.photos.forEach((photo, index) => {
        const shortest = heights.indexOf(Math.min(...heights));
        buckets[shortest].push({ photo, index });
        heights[shortest] += 1 / (photo.ratio || 4 / 3);
    });

    return buckets;
});

/**
 * The first row is visible immediately; everything after it waits until the
 * reader scrolls near it. On an album of sixty photos this is the difference
 * between six requests on arrival and sixty.
 */
const isAboveTheFold = (index: number): boolean => index < 6;
</script>

<template>
    <MarketingLayout :title="album.title" transparent-header>
        <div>
            <!-- HERO -->
            <section
                class="relative flex min-h-[45vh] items-end overflow-hidden bg-[#0b2545] bg-cover bg-no-repeat"
                :style="{
                    backgroundImage: `url(${heroPhoto})`,
                    backgroundPosition: '100% 45%',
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

                <div
                    class="relative mx-auto w-full max-w-7xl px-5 pt-36 pb-14 text-white lg:px-8 lg:pt-44 lg:pb-20"
                >
                    <nav
                        class="flex flex-wrap items-center gap-2 text-xs font-bold tracking-wider text-white/50 uppercase"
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
                            :href="life.index.url()"
                            class="transition hover:text-white"
                        >
                            Life at CorePath
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">{{ album.title }}</span>
                    </nav>

                    <p
                        v-if="isPreview"
                        class="mt-6 inline-block rounded-full bg-amber-400/20 px-4 py-1.5 text-xs font-bold tracking-wider text-amber-200 uppercase"
                    >
                        Draft — not visible to the public
                    </p>

                    <h1
                        class="mt-6 text-3xl leading-[1.1] font-black tracking-tight md:text-4xl lg:text-5xl"
                    >
                        {{ album.title }}
                    </h1>
                    <p
                        v-if="album.description"
                        class="mt-5 max-w-2xl text-base leading-7 text-white/75"
                    >
                        {{ album.description }}
                    </p>
                    <p
                        class="mt-6 flex flex-wrap items-center gap-3 text-xs font-bold tracking-wider text-white/60 uppercase"
                    >
                        <span v-if="album.event_date" class="text-[#7bc043]">
                            {{ album.event_date }}
                        </span>
                        <span v-if="album.event_date">·</span>
                        <span class="inline-flex items-center gap-1.5">
                            <Images class="h-3.5 w-3.5" />
                            {{ album.photos_count }}
                            {{ album.photos_count === 1 ? 'photo' : 'photos' }}
                        </span>
                    </p>
                </div>
            </section>

            <!-- PHOTOS -->
            <section class="bg-white py-14 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <!--
                        A masonry column layout rather than a uniform grid:
                        photos arrive in whatever shape they were taken, and
                        cropping every one to a square throws away the framing.
                    -->
                    <div class="flex items-start gap-4">
                        <div
                            v-for="(column, columnIndex) in columns"
                            :key="columnIndex"
                            class="flex min-w-0 flex-1 flex-col gap-4"
                        >
                            <button
                                v-for="entry in column"
                                :key="entry.photo.id"
                                type="button"
                                class="group relative block w-full cursor-zoom-in overflow-hidden rounded-xl border border-[#eceee6] bg-[#f8faf6] transition hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                                :aria-label="
                                    entry.photo.caption ??
                                    `Open photo ${entry.index + 1}`
                                "
                                @click="open(entry.index)"
                            >
                                <!--
                                    The stored ratio reserves the cell before
                                    the photo lands, so the grid never reflows
                                    under somebody already reading it.
                                -->
                                <img
                                    :src="entry.photo.src"
                                    :alt="entry.photo.caption ?? album.title"
                                    class="w-full object-cover transition duration-500 group-hover:scale-[1.03]"
                                    :style="{
                                        aspectRatio: String(entry.photo.ratio),
                                    }"
                                    :loading="
                                        isAboveTheFold(entry.index)
                                            ? 'eager'
                                            : 'lazy'
                                    "
                                    decoding="async"
                                />
                                <span
                                    v-if="entry.photo.caption"
                                    class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0b2545]/85 to-transparent p-3 text-left text-xs leading-5 font-medium text-white opacity-0 transition group-hover:opacity-100"
                                >
                                    {{ entry.photo.caption }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- MORE ALBUMS -->
            <section
                v-if="more.length > 0"
                class="border-t border-[#eceee6] bg-[#f8faf6] py-14 lg:py-20"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="text-xs font-bold tracking-wider text-[#4b6074] uppercase"
                    >
                        More from CorePath
                    </h2>
                    <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        <Link
                            v-for="item in more"
                            :key="item.slug"
                            :href="life.show(item.slug).url"
                            class="group flex items-center gap-4 rounded-2xl border border-[#eceee6] bg-white p-3 transition hover:-translate-y-0.5 hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                        >
                            <img
                                v-if="item.cover"
                                :src="item.cover"
                                :alt="item.title"
                                class="h-16 w-16 shrink-0 rounded-xl object-cover"
                                loading="lazy"
                                decoding="async"
                            />
                            <span class="min-w-0">
                                <span
                                    class="block truncate font-bold text-[#0b2545]"
                                >
                                    {{ item.title }}
                                </span>
                                <span
                                    class="mt-0.5 block text-xs text-[#7d8a9a]"
                                >
                                    {{ item.event_date ?? '' }}
                                    {{ item.event_date ? '·' : '' }}
                                    {{ item.photos_count }} photos
                                </span>
                            </span>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- LIGHTBOX -->
            <Teleport to="body">
                <div
                    v-if="current"
                    class="fixed inset-0 z-100 flex items-center justify-center bg-[#0b2545]/95 p-4 backdrop-blur-sm"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="current.caption ?? album.title"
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
                        Side arrows are for the pointer. On a phone the photo
                        fills the width, so an arrow floating over it is both
                        hard to see and awkward to reach -- the controls move
                        under the caption there instead.
                    -->
                    <template v-if="album.photos.length > 1">
                        <button
                            type="button"
                            class="absolute top-1/2 left-3 z-10 hidden -translate-y-1/2 rounded-full bg-black/50 p-2.5 text-white ring-1 ring-white/25 transition hover:bg-black/70 md:left-6 md:block"
                            aria-label="Previous photo"
                            @click.stop="step(-1)"
                        >
                            <ChevronLeft class="h-6 w-6" />
                        </button>
                        <button
                            type="button"
                            class="absolute top-1/2 right-3 z-10 hidden -translate-y-1/2 rounded-full bg-black/50 p-2.5 text-white ring-1 ring-white/25 transition hover:bg-black/70 md:right-6 md:block"
                            aria-label="Next photo"
                            @click.stop="step(1)"
                        >
                            <ChevronRight class="h-6 w-6" />
                        </button>
                    </template>

                    <figure
                        class="flex max-h-full w-full max-w-5xl flex-col items-center"
                    >
                        <div class="relative flex min-h-0 items-center">
                            <Loader2
                                v-if="!fullLoaded"
                                class="absolute inset-0 m-auto h-8 w-8 animate-spin text-white/60"
                            />
                            <!--
                                The thumbnail is already cached, so it stands in
                                at full width while the real photo downloads --
                                blurred rather than blank, and the frame never
                                jumps when the sharp one replaces it.
                            -->
                            <!--
                                The stand-in sits behind the real photo rather
                                than the photo being hidden until it loads. A
                                cached image can fire its load event before Vue
                                has attached the handler, and gating opacity on
                                that event leaves the lightbox permanently
                                blank for any photo opened twice.
                            -->
                            <img
                                v-if="!fullLoaded"
                                :src="current.src"
                                alt=""
                                aria-hidden="true"
                                class="absolute inset-0 h-full w-full scale-105 rounded-lg object-contain blur-lg"
                            />
                            <img
                                :key="current.id"
                                :src="current.full"
                                :alt="current.caption ?? album.title"
                                class="relative max-h-[62vh] w-auto rounded-lg object-contain md:max-h-[78vh]"
                                decoding="async"
                                @load="fullLoaded = true"
                            />
                        </div>

                        <figcaption
                            class="mt-4 w-full text-center text-sm text-white/70"
                        >
                            <span v-if="current.caption" class="block">
                                {{ current.caption }}
                            </span>

                            <!-- Phone controls: always visible, thumb-height. -->
                            <span
                                v-if="album.photos.length > 1"
                                class="mt-3 flex items-center justify-between gap-4 md:hidden"
                            >
                                <button
                                    type="button"
                                    class="rounded-full bg-white/10 p-3 text-white ring-1 ring-white/25 transition active:bg-white/25"
                                    aria-label="Previous photo"
                                    @click.stop="step(-1)"
                                >
                                    <ChevronLeft class="h-5 w-5" />
                                </button>
                                <span
                                    class="text-xs font-bold tracking-wider text-white/50 uppercase"
                                >
                                    {{ (openIndex ?? 0) + 1 }} /
                                    {{ album.photos.length }}
                                </span>
                                <button
                                    type="button"
                                    class="rounded-full bg-white/10 p-3 text-white ring-1 ring-white/25 transition active:bg-white/25"
                                    aria-label="Next photo"
                                    @click.stop="step(1)"
                                >
                                    <ChevronRight class="h-5 w-5" />
                                </button>
                            </span>

                            <span
                                :class="[
                                    'mt-1 text-xs font-bold tracking-wider text-white/40 uppercase',
                                    album.photos.length > 1
                                        ? 'hidden md:block'
                                        : 'block',
                                ]"
                            >
                                {{ (openIndex ?? 0) + 1 }} /
                                {{ album.photos.length }}
                            </span>
                        </figcaption>
                    </figure>
                </div>
            </Teleport>
        </div>
    </MarketingLayout>
</template>

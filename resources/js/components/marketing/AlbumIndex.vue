<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Camera, ChevronRight, Images } from 'lucide-vue-next';
import { computed } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import { home } from '@/routes';

export type AlbumCard = {
    title: string;
    slug: string;
    description: string | null;
    event_date: string | null;
    photos_count: number;
    cover: string | null;
    cover_ratio: number | null;
};

/**
 * The album index shared by "Life at CorePath" and "Community Services".
 *
 * Both browse the same albums with the same hero, the same card, and the same
 * counts -- only the copy and the URLs differ. Kept as one component so a fix
 * to the grid does not have to be made twice and land differently.
 */
const props = defineProps<{
    albums: AlbumCard[];
    totalPhotos: number;
    heroPhoto: string | null;
    /** Breadcrumb leaf, which is also the page's own name. */
    pageName: string;
    /** Where an album card points, by slug. */
    showUrl: (slug: string) => string;
    /** Shown in place of the grid before anything is published. */
    emptyMessage?: string;
}>();

/**
 * The page leads with a photo from the gallery itself. Before any album has
 * one there is nothing of its own to show, so it borrows the shared hero the
 * careers pages use rather than opening on flat navy.
 */
const heroPhoto = computed(() => props.heroPhoto ?? '/hero-bg.jpg');

/**
 * The first two cards are what a visitor sees before scrolling, so they are
 * fetched eagerly and everything below them waits until it is near the
 * viewport. Lazy-loading the top of the page only delays it.
 */
const isAboveTheFold = (index: number): boolean => index < 2;
</script>

<template>
    <div>
        <!-- HERO -->
        <section
            class="relative isolate flex min-h-[50vh] items-end overflow-hidden bg-[#0b2545]"
        >
            <OptimizedPicture
                :src="heroPhoto"
                alt=""
                fetchpriority="high"
                class="absolute inset-0 -z-10 h-full w-full object-cover"
                :style="{ objectPosition: '100% 45%' }"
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
                variant="dots"
                color="#7bc043"
                class="mk-float pointer-events-none absolute top-28 right-16 h-32 w-32 opacity-30"
            />
            <DecorShape
                variant="rings"
                color="#7bc043"
                class="mk-spin-slow pointer-events-none absolute -right-12 -bottom-16 h-72 w-72 opacity-20"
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
                    <span class="text-white">{{ pageName }}</span>
                </nav>
                <h1
                    class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                >
                    <slot name="heading">{{ pageName }}</slot>
                </h1>
                <p
                    class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                >
                    <slot name="lead" />
                </p>
                <p
                    v-if="albums.length > 0"
                    class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-xs font-bold tracking-wider text-white/80 uppercase"
                >
                    <Images class="h-3.5 w-3.5 text-[#7bc043]" />
                    {{ albums.length }}
                    {{ albums.length === 1 ? 'album' : 'albums' }} ·
                    {{ totalPhotos }}
                    {{ totalPhotos === 1 ? 'photo' : 'photos' }}
                </p>
            </div>
        </section>

        <!-- Anything the page wants to say before the photos start. -->
        <slot name="before-albums" />

        <!-- ALBUMS -->
        <section class="relative overflow-hidden bg-white py-16 lg:py-24">
            <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                <div
                    v-if="albums.length === 0"
                    class="rounded-xl border border-dashed border-[#eceee6] p-12 text-center text-[#4b6074]"
                >
                    <Camera class="mx-auto h-6 w-6 text-[#7bc043]" />
                    <p class="mt-3 text-sm">
                        {{
                            emptyMessage ??
                            'Nothing here just yet. Check back soon.'
                        }}
                    </p>
                </div>

                <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="(album, index) in albums"
                        :key="album.slug"
                        :href="showUrl(album.slug)"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-[#eceee6] bg-white transition hover:-translate-y-1 hover:border-[#7bc043] hover:shadow-xl hover:shadow-[#0b2545]/5"
                    >
                        <div
                            class="relative overflow-hidden bg-[#0b2545]"
                            style="aspect-ratio: 4 / 3"
                        >
                            <img
                                v-if="album.cover"
                                :src="album.cover"
                                :alt="album.title"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                :loading="
                                    isAboveTheFold(index) ? 'eager' : 'lazy'
                                "
                                :fetchpriority="
                                    isAboveTheFold(index) ? 'high' : 'auto'
                                "
                                decoding="async"
                            />
                            <div
                                v-else
                                class="grid h-full w-full place-items-center text-white/30"
                            >
                                <Camera class="h-8 w-8" />
                            </div>

                            <span
                                class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-[#0b2545]/80 px-3 py-1 text-xs font-bold text-white backdrop-blur-sm"
                            >
                                <Images class="h-3 w-3" />
                                {{ album.photos_count }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                            <p
                                v-if="album.event_date"
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                {{ album.event_date }}
                            </p>
                            <h2
                                class="mt-1 text-lg leading-snug font-bold text-[#0b2545]"
                            >
                                {{ album.title }}
                            </h2>
                            <p
                                v-if="album.description"
                                class="mt-2 line-clamp-2 text-sm leading-6 text-[#4b6074]"
                            >
                                {{ album.description }}
                            </p>
                            <span
                                class="mt-4 inline-flex items-center gap-1 text-xs font-bold tracking-wide text-[#0b2545] uppercase transition group-hover:text-[#7bc043]"
                            >
                                View album
                                <ChevronRight class="h-3.5 w-3.5" />
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- Anything the page wants to close on. -->
        <slot name="after-albums" />
    </div>
</template>

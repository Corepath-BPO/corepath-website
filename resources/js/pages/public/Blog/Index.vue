<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ChevronRight, Newspaper, Search, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import PostCard from '@/components/marketing/PostCard.vue';
import type { PostCardData } from '@/components/marketing/PostCard.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { home } from '@/routes';
import * as blog from '@/routes/blog';

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    posts: Paginated<PostCardData>;
    featured: PostCardData | null;
    categories: { name: string; slug: string; posts_count: number }[];
    filters: { category: string | null; search: string };
}>();

const heroPhoto = '/hero-bg.jpg';

const search = ref(props.filters.search);

/** Where the list starts: a page change returns here, not to the hero. */
const listTop = ref<HTMLElement | null>(null);

/**
 * Turning a page keeps the search box, the chosen category and the reader's
 * place on the page; only the list itself moves back into view.
 */
function showListTop(): void {
    listTop.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/**
 * Filtering runs server-side: the list is paginated, so narrowing only the
 * articles already on screen would hide matches sitting on a later page.
 */
function applyFilters(overrides: Record<string, string> = {}): void {
    const query: Record<string, string> = {
        ...(props.filters.category ? { category: props.filters.category } : {}),
        ...(search.value ? { search: search.value } : {}),
        ...overrides,
    };

    // An empty value means "drop this filter" rather than "match nothing".
    Object.keys(query).forEach((key) => {
        if (!query[key]) {
            delete query[key];
        }
    });

    router.get(blog.index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 350);
});

function clearFilters(): void {
    search.value = '';
    router.get(blog.index.url(), {}, { preserveScroll: true });
}

const pillClass = (active: boolean): string =>
    active
        ? 'rounded-full bg-[#0b2545] px-4 py-2 text-xs font-bold tracking-wide text-white uppercase transition'
        : 'rounded-full border border-[#eceee6] bg-white px-4 py-2 text-xs font-bold tracking-wide text-[#4b6074] uppercase transition hover:border-[#7bc043] hover:text-[#7bc043]';
</script>

<template>
    <MarketingLayout
        title="Blog | CorePathBPO"
        description="Insights on offshore staffing, outsourcing, and building dedicated teams — written by the CorePathBPO team."
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section
                class="relative isolate flex min-h-[50vh] items-end overflow-hidden bg-[#0b2545]"
            >
                <OptimizedPicture
                    :src="heroPhoto"
                    alt=""
                    fetchpriority="high"
                    class="absolute inset-0 -z-10 h-full w-full object-cover"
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
                        <span class="text-white">Blog</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        Notes on
                        <span class="text-[#7bc043]">offshore teams</span>
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        Practical writing on building and running dedicated
                        offshore teams — from the people who do it every day.
                    </p>
                </div>
            </section>

            <!-- ARTICLES -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-24">
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <!-- Empty: nothing published at all -->
                    <div
                        v-if="
                            posts.data.length === 0 &&
                            !filters.search &&
                            !filters.category
                        "
                        class="rounded-xl border border-dashed border-[#eceee6] p-12 text-center text-[#4b6074]"
                    >
                        <Newspaper class="mx-auto h-6 w-6 text-[#7bc043]" />
                        <p class="mt-3 text-sm">
                            No articles published yet. Please check back soon.
                        </p>
                    </div>

                    <template v-else>
                        <!-- FEATURED -->
                        <PostCard
                            v-if="featured"
                            :post="featured"
                            featured
                            class="mb-10"
                        />

                        <!-- FILTER BAR -->
                        <div
                            ref="listTop"
                            class="scroll-mt-28 rounded-2xl border border-[#eceee6] bg-[#f8faf6] p-4 lg:p-5"
                        >
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#a5b0bd]"
                                />
                                <input
                                    v-model="search"
                                    type="search"
                                    placeholder="Search articles…"
                                    aria-label="Search articles"
                                    class="w-full rounded-lg border border-[#eceee6] bg-white py-2.5 pr-4 pl-9 text-sm font-medium text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                />
                            </div>

                            <div
                                v-if="categories.length"
                                class="mt-3 flex flex-wrap gap-2"
                            >
                                <button
                                    type="button"
                                    :class="pillClass(!filters.category)"
                                    @click="applyFilters({ category: '' })"
                                >
                                    All topics
                                </button>
                                <button
                                    v-for="category in categories"
                                    :key="category.slug"
                                    type="button"
                                    :class="
                                        pillClass(
                                            filters.category === category.slug,
                                        )
                                    "
                                    @click="
                                        applyFilters({
                                            category: category.slug,
                                        })
                                    "
                                >
                                    {{ category.name }}
                                    <span class="opacity-60">
                                        {{ category.posts_count }}
                                    </span>
                                </button>
                            </div>

                            <div
                                class="mt-3 flex items-center justify-between gap-4"
                            >
                                <p class="text-xs font-medium text-[#7d8a9a]">
                                    {{ posts.total }}
                                    {{
                                        posts.total === 1
                                            ? 'article'
                                            : 'articles'
                                    }}
                                </p>
                                <button
                                    v-if="filters.search || filters.category"
                                    type="button"
                                    class="inline-flex items-center gap-1 text-xs font-bold tracking-wide text-[#4b6074] uppercase transition hover:text-[#7bc043]"
                                    @click="clearFilters"
                                >
                                    <X class="h-3.5 w-3.5" />
                                    Clear filters
                                </button>
                            </div>
                        </div>

                        <!-- CARD GRID -->
                        <div
                            v-if="posts.data.length > 0"
                            class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <PostCard
                                v-for="post in posts.data"
                                :key="post.slug"
                                :post="post"
                            />
                        </div>

                        <!-- Empty: filters exclude everything -->
                        <div
                            v-else
                            class="mt-8 rounded-xl border border-dashed border-[#eceee6] p-12 text-center text-[#4b6074]"
                        >
                            <Search class="mx-auto h-6 w-6 text-[#7bc043]" />
                            <p class="mt-3 text-sm">
                                No articles match your filters.
                            </p>
                            <button
                                type="button"
                                class="mt-4 inline-flex items-center gap-1 text-xs font-bold tracking-wide text-[#7bc043] uppercase transition hover:text-[#69a935]"
                                @click="clearFilters"
                            >
                                <X class="h-3.5 w-3.5" />
                                Clear filters
                            </button>
                        </div>

                        <!-- PAGINATION -->
                        <div
                            v-if="posts.last_page > 1"
                            class="mt-10 flex items-center justify-between gap-4"
                        >
                            <Link
                                v-if="posts.prev_page_url"
                                :href="posts.prev_page_url"
                                preserve-state
                                preserve-scroll
                                @success="showListTop"
                                class="rounded-full border border-[#eceee6] px-5 py-2.5 text-xs font-bold tracking-wide text-[#0b2545] uppercase transition hover:border-[#7bc043] hover:text-[#7bc043]"
                            >
                                Newer
                            </Link>
                            <span v-else></span>

                            <p class="text-xs font-medium text-[#7d8a9a]">
                                Page {{ posts.current_page }} of
                                {{ posts.last_page }}
                            </p>

                            <Link
                                v-if="posts.next_page_url"
                                :href="posts.next_page_url"
                                preserve-state
                                preserve-scroll
                                @success="showListTop"
                                class="rounded-full border border-[#eceee6] px-5 py-2.5 text-xs font-bold tracking-wide text-[#0b2545] uppercase transition hover:border-[#7bc043] hover:text-[#7bc043]"
                            >
                                Older
                            </Link>
                            <span v-else></span>
                        </div>
                    </template>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

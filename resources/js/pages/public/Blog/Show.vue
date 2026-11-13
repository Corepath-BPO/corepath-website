<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    ChevronRight,
    Clock,
    RefreshCw,
    Tag,
} from 'lucide-vue-next';
import { computed } from 'vue';
import ArticleAuthorCard from '@/components/marketing/ArticleAuthorCard.vue';
import type { ArticleAuthorData } from '@/components/marketing/ArticleAuthorCard.vue';
import ArticleCaseStudy from '@/components/marketing/ArticleCaseStudy.vue';
import type { ArticleCaseStudyData } from '@/components/marketing/ArticleCaseStudy.vue';
import ArticleChecklistOffer from '@/components/marketing/ArticleChecklistOffer.vue';
import type { ArticleChecklistData } from '@/components/marketing/ArticleChecklistOffer.vue';
import ArticleInlineCta from '@/components/marketing/ArticleInlineCta.vue';
import ArticleServiceLinks from '@/components/marketing/ArticleServiceLinks.vue';
import type { ServiceLinkData } from '@/components/marketing/ArticleServiceLinks.vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import OptimizedPicture from '@/components/marketing/OptimizedPicture.vue';
import PostCard from '@/components/marketing/PostCard.vue';
import type { PostCardData } from '@/components/marketing/PostCard.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { contact, home } from '@/routes';
import * as blog from '@/routes/blog';

const props = defineProps<{
    /** True when an editor is viewing an article the public cannot see yet. */
    isPreview: boolean;
    previewStatus: string;
    post: {
        title: string;
        slug: string;
        excerpt: string | null;
        body_before: string;
        body_after: string;
        cover_path: string | null;
        cover_alt: string;
        meta_title: string | null;
        meta_description: string;
        author_name: string | null;
        reading_minutes: number;
        published_at: string | null;
        published_at_iso: string | null;
        updated_at_iso: string | null;
        /** Set only once the article has been revised since publication. */
        updated_at: string | null;
        categories: { name: string; slug: string }[];
        tags: string[];
    };
    author: ArticleAuthorData | null;
    serviceLinks: ServiceLinkData[];
    caseStudy: ArticleCaseStudyData | null;
    checklist: ArticleChecklistData | null;
    related: PostCardData[];
}>();

const SITE_URL = 'https://corepathbpo.com';

const pageTitle = computed(
    () => `${props.post.meta_title ?? props.post.title} | CorePathBPO`,
);

const canonical = computed(
    () => `${SITE_URL}${blog.show.url(props.post.slug)}`,
);

/**
 * Whether there is a second half of the article to render.
 *
 * BlogController splits the body between two top-level blocks; a piece too
 * short to break comes back with an empty second half, and then the offer
 * belongs after the article rather than inside it.
 */
const hasMidBreak = computed(() => props.post.body_after !== '');

// The BlogPosting schema is rendered server-side by BlogController, because SSR
// is off and anything added here would land in the DOM only after hydration --
// too late for a crawler to read.
</script>

<template>
    <MarketingLayout
        :title="pageTitle"
        :description="post.meta_description"
        :seo-image="post.cover_path ?? '/logo.png'"
        :canonical="canonical"
        transparent-header
    >
        <main class="bg-white">
            <!-- PREVIEW NOTICE -->
            <div
                v-if="isPreview"
                class="fixed inset-x-0 bottom-0 z-50 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-[#0b2545] px-5 py-3 text-center text-sm text-white"
            >
                <span class="font-bold text-[#7bc043]">Preview</span>
                <span class="text-white/80">
                    This article is {{ previewStatus.toLowerCase() }} — nobody
                    else can see it yet.
                </span>
            </div>

            <!-- HERO -->
            <section
                class="relative isolate flex min-h-[55vh] items-end overflow-hidden bg-[#0b2545]"
            >
                <OptimizedPicture
                    :src="post.cover_path ?? '/hero-bg.jpg'"
                    alt=""
                    fetchpriority="high"
                    class="absolute inset-0 -z-10 h-full w-full object-cover"
                />
                <div
                    class="absolute inset-0 bg-gradient-to-t from-[#0b2545] via-[#0b2545]/85 to-[#0b2545]/55"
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

                <div
                    class="relative mx-auto w-full max-w-4xl px-5 pt-36 pb-14 text-white lg:px-8 lg:pt-44 lg:pb-20"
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
                            :href="blog.index.url()"
                            class="transition hover:text-white"
                        >
                            Blog
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="line-clamp-1 text-white">
                            {{ post.title }}
                        </span>
                    </nav>

                    <div
                        v-if="post.categories.length"
                        class="mt-6 flex flex-wrap gap-2"
                    >
                        <Link
                            v-for="category in post.categories"
                            :key="category.slug"
                            :href="
                                blog.index.url({
                                    query: { category: category.slug },
                                })
                            "
                            class="rounded-full bg-[#7bc043] px-3 py-1 text-[11px] font-bold tracking-wide text-white uppercase transition hover:bg-[#69a935]"
                        >
                            {{ category.name }}
                        </Link>
                    </div>

                    <h1
                        class="mt-4 text-3xl leading-[1.1] font-black tracking-tight md:text-5xl"
                    >
                        {{ post.title }}
                    </h1>

                    <div
                        class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-white/75"
                    >
                        <span v-if="post.author_name" class="font-semibold">
                            {{ post.author_name }}
                        </span>
                        <span
                            v-if="post.published_at"
                            class="inline-flex items-center gap-1.5"
                        >
                            <CalendarDays class="h-4 w-4 text-[#7bc043]" />
                            {{ post.published_at }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <Clock class="h-4 w-4 text-[#7bc043]" />
                            {{ post.reading_minutes }} min read
                        </span>
                        <span
                            v-if="post.updated_at"
                            class="inline-flex items-center gap-1.5"
                        >
                            <RefreshCw class="h-4 w-4 text-[#7bc043]" />
                            Updated {{ post.updated_at }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- ARTICLE -->
            <section class="relative bg-white py-14 lg:py-20">
                <div class="mx-auto max-w-3xl px-5 lg:px-8">
                    <p
                        v-if="post.excerpt"
                        class="border-l-4 border-[#7bc043] pl-5 text-lg leading-8 font-medium text-[#0b2545] md:text-xl md:leading-9"
                    >
                        {{ post.excerpt }}
                    </p>

                    <!-- eslint-disable-next-line vue/no-v-html -- server-sanitized through the HTMLPurifier "post" profile on save -->
                    <article
                        class="rich-text article-body mt-8"
                        v-html="post.body_before"
                    ></article>

                    <!-- MID-ARTICLE OFFER -->
                    <ArticleChecklistOffer
                        v-if="checklist"
                        :checklist="checklist"
                        :post-slug="post.slug"
                    />
                    <ArticleInlineCta v-else-if="hasMidBreak" />

                    <!-- eslint-disable-next-line vue/no-v-html -- server-sanitized through the HTMLPurifier "post" profile on save -->
                    <article
                        v-if="hasMidBreak"
                        class="rich-text article-body"
                        v-html="post.body_after"
                    ></article>

                    <ArticleServiceLinks
                        v-if="serviceLinks.length"
                        :links="serviceLinks"
                    />

                    <ArticleCaseStudy
                        v-if="caseStudy"
                        :case-study="caseStudy"
                    />

                    <ArticleAuthorCard v-if="author" :author="author" />

                    <div
                        v-if="post.tags.length"
                        class="mt-12 flex flex-wrap items-center gap-2 border-t border-[#eceee6] pt-6"
                    >
                        <Tag class="h-4 w-4 text-[#7bc043]" />
                        <span
                            v-for="tag in post.tags"
                            :key="tag"
                            class="rounded-full border border-[#eceee6] bg-[#f8faf6] px-3 py-1 text-xs font-semibold text-[#4b6074]"
                        >
                            {{ tag }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- CTA -->
            <section class="bg-[#0b2545] py-14 lg:py-20">
                <div
                    class="mx-auto flex max-w-4xl flex-col items-center gap-6 px-5 text-center lg:px-8"
                >
                    <h2
                        class="text-2xl font-black tracking-tight text-white md:text-3xl"
                    >
                        Ready to build your offshore team?
                    </h2>
                    <p class="max-w-2xl text-base leading-7 text-white/70">
                        Talk to us about the roles you need filled. We handle
                        recruiting, workspace, equipment, payroll, and HR.
                    </p>
                    <Link
                        :href="contact.url()"
                        class="inline-flex items-center gap-2 rounded-full bg-[#7bc043] px-7 py-3 text-sm font-bold tracking-wide text-white uppercase transition hover:bg-[#69a935]"
                    >
                        Schedule a consultation
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </section>

            <!-- RELATED -->
            <section v-if="related.length" class="bg-white py-16 lg:py-24">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        Keep reading
                    </h2>
                    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        <PostCard
                            v-for="item in related"
                            :key="item.slug"
                            :post="item"
                        />
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

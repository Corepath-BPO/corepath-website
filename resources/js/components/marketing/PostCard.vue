<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, Clock, Newspaper } from 'lucide-vue-next';
import * as blog from '@/routes/blog';

export type PostCardData = {
    title: string;
    slug: string;
    excerpt: string;
    cover_path: string | null;
    cover_alt: string;
    author_name: string | null;
    reading_minutes: number;
    published_at: string | null;
    categories: { name: string; slug: string }[];
};

withDefaults(
    defineProps<{
        post: PostCardData;
        /** Wider layout for the pinned article at the top of the index. */
        featured?: boolean;
    }>(),
    { featured: false },
);
</script>

<template>
    <Link
        :href="blog.show.url(post.slug)"
        :class="[
            'group flex overflow-hidden rounded-2xl border border-[#eceee6] bg-white transition hover:-translate-y-1 hover:border-[#7bc043] hover:shadow-xl hover:shadow-[#0b2545]/5',
            featured ? 'flex-col md:flex-row' : 'flex-col',
        ]"
    >
        <div
            :class="[
                'relative overflow-hidden bg-[#0b2545]',
                featured ? 'h-56 md:h-auto md:w-1/2' : 'h-44',
            ]"
        >
            <img
                v-if="post.cover_path"
                :src="post.cover_path"
                :alt="post.cover_alt"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                loading="lazy"
            />
            <div
                v-else
                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[#0b2545] to-[#16375f]"
                aria-hidden="true"
            >
                <Newspaper class="h-9 w-9 text-[#7bc043]/70" />
            </div>
            <span
                v-if="featured"
                class="absolute top-3 left-3 rounded-full bg-[#7bc043] px-3 py-1 text-[11px] font-bold tracking-wide text-white uppercase"
            >
                Featured
            </span>
        </div>

        <div
            :class="[
                'flex flex-1 flex-col p-6',
                featured ? 'md:justify-center md:p-8' : '',
            ]"
        >
            <p
                v-if="post.categories.length"
                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
            >
                {{
                    post.categories.map((category) => category.name).join(' · ')
                }}
            </p>
            <!--
                Clamped so a long headline does not push the rest of the card
                down past its neighbours in the grid. The featured card is wider
                and can afford the extra line.
            -->
            <h3
                :class="[
                    'mt-1 font-black tracking-tight break-words text-[#0b2545] group-hover:text-[#7bc043]',
                    featured
                        ? 'line-clamp-3 text-2xl md:text-3xl'
                        : 'line-clamp-2 text-lg',
                ]"
            >
                {{ post.title }}
            </h3>
            <p
                :class="[
                    'mt-2 text-sm leading-6 text-[#4b6074]',
                    featured ? 'line-clamp-4 md:text-base' : 'line-clamp-3',
                ]"
            >
                {{ post.excerpt }}
            </p>

            <div
                class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#7d8a9a]"
            >
                <span
                    v-if="post.published_at"
                    class="inline-flex items-center gap-1"
                >
                    <CalendarDays class="h-3.5 w-3.5" />
                    {{ post.published_at }}
                </span>
                <span class="inline-flex items-center gap-1">
                    <Clock class="h-3.5 w-3.5" />
                    {{ post.reading_minutes }} min read
                </span>
                <span v-if="post.author_name">{{ post.author_name }}</span>
            </div>

            <!--
                Pinned to the foot of the card, so the call to action lines up
                across a row whose titles ran to different lengths. The featured
                card centres its column instead and must keep its own spacing.
            -->
            <div
                :class="[
                    'flex items-center gap-1 text-sm font-bold text-[#0b2545] group-hover:text-[#7bc043]',
                    featured ? 'mt-5' : 'mt-auto pt-5',
                ]"
            >
                Read article
                <ArrowRight
                    class="h-4 w-4 transition group-hover:translate-x-1"
                />
            </div>
        </div>
    </Link>
</template>

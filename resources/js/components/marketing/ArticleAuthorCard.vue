<script setup lang="ts">
import { UserRound } from 'lucide-vue-next';

export type ArticleAuthorData = {
    name: string;
    title: string | null;
    bio: string | null;
    photo: string | null;
};

defineProps<{
    author: ArticleAuthorData;
}>();
</script>

<template>
    <aside
        class="mt-8 flex flex-wrap items-start gap-5 rounded-2xl border border-[#eceee6] bg-white p-6 lg:p-7"
    >
        <div
            class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-full bg-[#0b2545]/5 text-[#0b2545]/40"
        >
            <img
                v-if="author.photo"
                :src="author.photo"
                :alt="author.name"
                class="h-full w-full object-cover"
                loading="lazy"
            />
            <UserRound v-else class="h-7 w-7" aria-hidden="true" />
        </div>
        <div class="min-w-[14rem] flex-1">
            <p
                class="text-[11px] font-bold tracking-wider text-[#7d8a9a] uppercase"
            >
                Written by
            </p>
            <p class="mt-1 text-base font-black tracking-tight text-[#0b2545]">
                {{ author.name }}
            </p>
            <p v-if="author.title" class="text-sm font-semibold text-[#4a7a1f]">
                {{ author.title }}
            </p>
            <p v-if="author.bio" class="mt-3 text-sm leading-7 text-[#4b6074]">
                {{ author.bio }}
            </p>
        </div>
    </aside>
</template>

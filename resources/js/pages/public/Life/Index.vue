<script setup lang="ts">
import AlbumIndex from '@/components/marketing/AlbumIndex.vue';
import type { AlbumCard } from '@/components/marketing/AlbumIndex.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import * as life from '@/routes/life';

defineProps<{
    albums: AlbumCard[];
    totalPhotos: number;
    heroPhoto: string | null;
}>();

const showUrl = (slug: string): string => life.show(slug).url;
</script>

<template>
    <MarketingLayout title="Life at CorePath" transparent-header>
        <AlbumIndex
            :albums="albums"
            :total-photos="totalPhotos"
            :hero-photo="heroPhoto"
            page-name="Life at CorePath"
            :show-url="showUrl"
        >
            <template #heading>
                Life at
                <span class="text-[#7bc043]">CorePath</span>
            </template>
            <template #lead>
                The people, the office, and the moments in between — a look at
                what a working year actually looks like here.
            </template>
        </AlbumIndex>
    </MarketingLayout>
</template>

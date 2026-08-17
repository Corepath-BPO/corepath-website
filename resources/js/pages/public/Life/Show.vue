<script setup lang="ts">
import AlbumShow from '@/components/marketing/AlbumShow.vue';
import type { Album } from '@/components/marketing/AlbumShow.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import * as life from '@/routes/life';

defineProps<{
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

const showUrl = (slug: string): string => life.show(slug).url;
</script>

<template>
    <MarketingLayout :title="album.title" transparent-header>
        <AlbumShow
            :album="album"
            :is-preview="isPreview"
            :more="more"
            :index-url="life.index.url()"
            index-label="Life at CorePath"
            :show-url="showUrl"
            more-heading="More from CorePath"
        />
    </MarketingLayout>
</template>

<script setup lang="ts">
import AlbumShow from '@/components/marketing/AlbumShow.vue';
import type { Album } from '@/components/marketing/AlbumShow.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import * as community from '@/routes/community';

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

const showUrl = (slug: string): string => community.show(slug).url;
</script>

<template>
    <MarketingLayout :title="album.title" transparent-header>
        <AlbumShow
            :album="album"
            :is-preview="isPreview"
            :more="more"
            :index-url="community.index.url()"
            index-label="Community Services"
            :show-url="showUrl"
            more-heading="More community work"
        />
    </MarketingLayout>
</template>

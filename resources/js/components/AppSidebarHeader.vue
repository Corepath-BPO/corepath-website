<script setup lang="ts">
import { Globe } from 'lucide-vue-next';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NotificationsMenu from '@/components/NotificationsMenu.vue';
import TimeClockToggle from '@/components/TimeClockToggle.vue';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { home } from '@/routes';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <Breadcrumbs
                v-if="breadcrumbs && breadcrumbs.length > 0"
                class="min-w-0"
                :breadcrumbs="breadcrumbs"
            />
        </div>

        <div class="ml-auto flex items-center gap-2">
            <TimeClockToggle />

            <!--
                A plain anchor opening a new tab rather than an Inertia link:
                the public site is somewhere you glance at, and following it in
                place would throw away whichever admin screen was open.
            -->
            <Button as-child variant="ghost" size="icon" title="View website">
                <a :href="home.url()" target="_blank" rel="noopener">
                    <Globe class="h-4 w-4" />
                    <span class="sr-only">View website</span>
                </a>
            </Button>

            <NotificationsMenu />
        </div>
    </header>
</template>

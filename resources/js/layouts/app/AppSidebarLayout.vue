<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import BreakTimer from '@/components/BreakTimer.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DisciplineAttentionBanner from '@/components/DisciplineAttentionBanner.vue';
import NavBottom from '@/components/NavBottom.vue';
import { Toaster } from '@/components/ui/sonner';
import { useWorkspace } from '@/composables/useWorkspace';
import * as timeClock from '@/routes/time-clock';
import * as restBreakRoutes from '@/routes/time-clock/rest-break';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.is_admin === true);
const { workspace } = useWorkspace();
/** The break running now, meal or rest, as the floating timer needs it. */
const activeBreak = computed(() => {
    const clock = page.props.timeClock;

    if (clock?.meal_break) {
        return {
            ...clock.meal_break,
            label: 'Meal break',
            endUrl: timeClock.breakEnd().url,
            isMeal: true,
        };
    }

    if (clock?.rest_break) {
        return {
            ...clock.rest_break,
            endUrl: restBreakRoutes.end(clock.rest_break.key).url,
            isMeal: false,
        };
    }

    return null;
});
const showBottomNavigation = computed(
    () => !isAdmin.value || workspace.value === 'personal',
);
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            class="overflow-x-hidden"
            :class="showBottomNavigation ? 'pb-24 md:pb-0' : ''"
        >
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <DisciplineAttentionBanner />
            <slot />
        </AppContent>
        <NavBottom />
        <BreakTimer
            v-if="activeBreak"
            :key="activeBreak.started_at"
            :started-at="activeBreak.started_at"
            :allowed-minutes="activeBreak.allowed_minutes"
            :label="activeBreak.label"
            :end-url="activeBreak.endUrl"
            :is-meal="activeBreak.isMeal"
        />
        <Toaster />
        <ConfirmDialog />
    </AppShell>
</template>

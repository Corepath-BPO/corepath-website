<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import NavBottom from '@/components/NavBottom.vue';
import PendingDeclarationBanner from '@/components/PendingDeclarationBanner.vue';
import { Toaster } from '@/components/ui/sonner';
import { useWorkspace } from '@/composables/useWorkspace';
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
            <!-- Sits above every page: staff who must certify are prompted
                 rather than locked out, so this is the only thing that tells
                 them there is something waiting. -->
            <PendingDeclarationBanner />
            <slot />
        </AppContent>
        <NavBottom />
        <Toaster />
        <ConfirmDialog />
    </AppShell>
</template>

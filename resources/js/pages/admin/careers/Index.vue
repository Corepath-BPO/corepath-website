<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Briefcase } from 'lucide-vue-next';
import { dashboard } from '@/routes';
import * as adminCareers from '@/routes/admin/careers';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
        ],
    },
});
</script>

<template>
    <Head title="Careers" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Careers</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Job postings and career page management.
            </p>
        </div>

        <div
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Briefcase class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">Careers module coming soon</p>
            <p class="max-w-sm text-xs text-muted-foreground">
                Job posting management will be available in a future phase.
            </p>
        </div>
    </div>
</template>

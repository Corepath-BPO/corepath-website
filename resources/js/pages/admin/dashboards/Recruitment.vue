<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Briefcase,
    ChevronRight,
    FileText,
    Sparkles,
    UserCheck,
} from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';
import { dashboard as recruitmentDashboard } from '@/routes/admin/recruitment';

defineProps<{
    recruitment: {
        openPostings: number;
        totalPostings: number;
        totalApplications: number;
        newApplications: number;
        shortlisted: number;
        recentApplications: {
            id: number;
            full_name: string;
            posting_title: string | null;
            status: string;
            status_label: string;
            fit_score: number | null;
            created_at: string | null;
        }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Recruitment', href: recruitmentDashboard() }],
    },
});
</script>

<template>
    <Head title="Recruitment Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Recruitment</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Job postings, applicants, and hiring pipeline.
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Link
                :href="adminCareers.index().url"
                class="group rounded-xl border border-indigo-500/20 bg-gradient-to-br from-indigo-500/15 to-indigo-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-500/20 text-indigo-600 dark:text-indigo-400"
                    >
                        <Briefcase class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-indigo-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ recruitment.openPostings }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Open Postings · {{ recruitment.totalPostings }} total
                </p>
            </Link>

            <Link
                :href="adminApplications.index().url"
                class="group rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500/15 to-sky-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-sky-500/20 text-sky-600 dark:text-sky-400"
                    >
                        <FileText class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-sky-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ recruitment.totalApplications }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Total Applications
                </p>
            </Link>

            <Link
                :href="adminApplications.index().url"
                class="group rounded-xl border border-amber-500/20 bg-gradient-to-br from-amber-500/15 to-amber-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400"
                    >
                        <Sparkles class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-amber-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ recruitment.newApplications }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    New · awaiting review
                </p>
            </Link>

            <Link
                :href="adminApplications.index().url"
                class="group rounded-xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500/15 to-emerald-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-emerald-500/20 text-emerald-600 dark:text-emerald-400"
                    >
                        <UserCheck class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-emerald-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ recruitment.shortlisted }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Shortlisted
                </p>
            </Link>
        </div>

        <!-- RECENT APPLICATIONS -->
        <Card class="gap-0 p-5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <FileText class="h-5 w-5 text-primary" />
                    <h2 class="text-lg font-bold tracking-tight">
                        Recent Applications
                    </h2>
                </div>
                <Link
                    :href="adminApplications.index().url"
                    class="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    View all
                    <ChevronRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div
                v-if="recruitment.recentApplications.length === 0"
                class="mt-6 py-8 text-center text-sm text-muted-foreground"
            >
                No applications received yet.
            </div>
            <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                <li
                    v-for="application in recruitment.recentApplications"
                    :key="application.id"
                >
                    <Link
                        :href="adminApplications.show(application.id).url"
                        class="flex items-center gap-3 py-3 transition hover:opacity-80"
                    >
                        <div
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary/10 text-xs font-bold text-primary"
                        >
                            {{ application.full_name.charAt(0) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">
                                {{ application.full_name }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{
                                    application.posting_title ??
                                    'Unknown posting'
                                }}
                                <template v-if="application.created_at">
                                    · {{ application.created_at }}
                                </template>
                            </p>
                        </div>
                        <Badge
                            v-if="application.fit_score !== null"
                            variant="secondary"
                            class="bg-amber-500/10 text-amber-600 dark:text-amber-400"
                        >
                            Fit {{ application.fit_score }}
                        </Badge>
                        <Badge
                            variant="secondary"
                            class="bg-muted text-muted-foreground"
                        >
                            {{ application.status_label }}
                        </Badge>
                    </Link>
                </li>
            </ul>
        </Card>
    </div>
</template>

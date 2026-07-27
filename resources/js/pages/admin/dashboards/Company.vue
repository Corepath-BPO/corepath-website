<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    Image,
    Mail,
    MessageSquareQuote,
    TrendingUp,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { Card } from '@/components/ui/card';
import { dashboard as companyDashboard } from '@/routes/admin/company';
import * as adminContactRequests from '@/routes/admin/contact-requests';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';
import * as adminTestimonials from '@/routes/admin/testimonials';
import * as adminUsers from '@/routes/admin/users';

const props = defineProps<{
    stats: {
        contactRequests: number;
        newContactRequests: number;
        testimonials: number;
        publishedTestimonials: number;
        partnerLogos: number;
        activePartnerLogos: number;
        users: number;
        admins: number;
    };
    analytics: {
        viewsToday: number;
        views7d: number;
        views30d: number;
        topPages: { path: string; views: number }[];
        topReferrers: { host: string; views: number }[];
        daily: { date: string; views: number }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Company Settings', href: companyDashboard() }],
    },
});

const lineChart = computed(() => {
    const data = props.analytics.daily;
    const width = 700;
    const height = 160;
    const pad = 6;
    const max = Math.max(1, ...data.map((d) => d.views));
    const n = data.length;
    const xAt = (i: number) =>
        n <= 1 ? width / 2 : pad + (i / (n - 1)) * (width - pad * 2);
    const yAt = (v: number) => height - pad - (v / max) * (height - pad * 2);

    const points = data.map(
        (d, i) => `${xAt(i).toFixed(1)},${yAt(d.views).toFixed(1)}`,
    );
    const baseline = (height - pad).toFixed(1);
    const area = data.length
        ? `M ${xAt(0).toFixed(1)},${baseline} L ${points.join(' L ')} L ${xAt(n - 1).toFixed(1)},${baseline} Z`
        : '';

    return { width, height, line: points.join(' '), area };
});

const formatChartDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};
</script>

<template>
    <Head title="Company Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Company Settings</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Marketing site content, leads, and traffic.
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Link
                :href="adminContactRequests.index().url"
                class="group rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500/15 to-sky-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-sky-500/20 text-sky-600 dark:text-sky-400"
                    >
                        <Mail class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-sky-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ stats.contactRequests }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Contact Requests · {{ stats.newContactRequests }} new
                </p>
            </Link>

            <Link
                :href="adminTestimonials.index().url"
                class="group rounded-xl border border-amber-500/20 bg-gradient-to-br from-amber-500/15 to-amber-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400"
                    >
                        <MessageSquareQuote class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-amber-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ stats.testimonials }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Testimonials · {{ stats.publishedTestimonials }} published
                </p>
            </Link>

            <Link
                :href="adminPartnerLogos.index().url"
                class="group rounded-xl border border-violet-500/20 bg-gradient-to-br from-violet-500/15 to-violet-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-violet-500/20 text-violet-600 dark:text-violet-400"
                    >
                        <Image class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-violet-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ stats.partnerLogos }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Partner Logos · {{ stats.activePartnerLogos }} active
                </p>
            </Link>

            <Link
                :href="adminUsers.index().url"
                class="group rounded-xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500/15 to-emerald-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-emerald-500/20 text-emerald-600 dark:text-emerald-400"
                    >
                        <Users class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-emerald-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">{{ stats.users }}</p>
                <p class="text-xs font-medium text-muted-foreground">
                    Users · {{ stats.admins }} admin{{
                        stats.admins === 1 ? '' : 's'
                    }}
                </p>
            </Link>
        </div>

        <!-- ANALYTICS -->
        <div class="mt-2">
            <div class="flex items-center gap-2">
                <BarChart3 class="h-5 w-5 text-primary" />
                <h2 class="text-lg font-bold tracking-tight">
                    Website Traffic
                </h2>
            </div>
            <p class="mt-1 text-sm text-muted-foreground">
                Self-hosted pageview tracking. For deeper insights, open Google
                Analytics.
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <Card class="gap-0 p-5">
                <TrendingUp class="h-5 w-5 text-primary" />
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Views Today
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ analytics.viewsToday.toLocaleString() }}
                </p>
            </Card>
            <Card class="gap-0 p-5">
                <TrendingUp class="h-5 w-5 text-primary" />
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Last 7 Days
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ analytics.views7d.toLocaleString() }}
                </p>
            </Card>
            <Card class="gap-0 p-5">
                <TrendingUp class="h-5 w-5 text-primary" />
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Last 30 Days
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ analytics.views30d.toLocaleString() }}
                </p>
            </Card>
        </div>

        <Card class="gap-0 p-5">
            <p
                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Daily Pageviews — Last 30 Days
            </p>
            <div
                v-if="analytics.views30d === 0"
                class="mt-6 py-8 text-center text-sm text-muted-foreground"
            >
                No pageviews recorded yet.
            </div>
            <div v-else class="mt-4">
                <svg
                    :viewBox="`0 0 ${lineChart.width} ${lineChart.height}`"
                    preserveAspectRatio="none"
                    class="h-44 w-full"
                >
                    <path :d="lineChart.area" class="fill-primary/10" />
                    <polyline
                        :points="lineChart.line"
                        class="fill-none stroke-primary"
                        stroke-width="2"
                        stroke-linejoin="round"
                        stroke-linecap="round"
                        vector-effect="non-scaling-stroke"
                    />
                </svg>
                <div
                    class="mt-2 flex justify-between text-xs text-muted-foreground"
                >
                    <span>{{ formatChartDate(analytics.daily[0].date) }}</span>
                    <span>
                        {{
                            formatChartDate(
                                analytics.daily[analytics.daily.length - 1]
                                    .date,
                            )
                        }}
                    </span>
                </div>
            </div>
        </Card>

        <div class="grid gap-4 md:grid-cols-2">
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Top Pages — Last 30 Days
                </p>
                <div
                    v-if="analytics.topPages.length === 0"
                    class="mt-4 py-6 text-center text-sm text-muted-foreground"
                >
                    No data yet
                </div>
                <ul v-else class="mt-4 space-y-2">
                    <li
                        v-for="pageStat in analytics.topPages"
                        :key="pageStat.path"
                        class="flex items-center justify-between gap-3 text-sm"
                    >
                        <span class="truncate font-mono text-xs">{{
                            pageStat.path
                        }}</span>
                        <span class="font-bold tabular-nums">{{
                            pageStat.views.toLocaleString()
                        }}</span>
                    </li>
                </ul>
            </Card>

            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Top Referrers — Last 30 Days
                </p>
                <div
                    v-if="analytics.topReferrers.length === 0"
                    class="mt-4 py-6 text-center text-sm text-muted-foreground"
                >
                    No external referrers yet
                </div>
                <ul v-else class="mt-4 space-y-2">
                    <li
                        v-for="ref in analytics.topReferrers"
                        :key="ref.host"
                        class="flex items-center justify-between gap-3 text-sm"
                    >
                        <span class="truncate">{{ ref.host }}</span>
                        <span class="font-bold tabular-nums">{{
                            ref.views.toLocaleString()
                        }}</span>
                    </li>
                </ul>
            </Card>
        </div>
    </div>
</template>

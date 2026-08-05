<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    Image,
    Mail,
    MessageSquareQuote,
    Newspaper,
    TrendingUp,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Card } from '@/components/ui/card';
import { dashboard as companyDashboard } from '@/routes/admin/company';
import * as adminConsultations from '@/routes/admin/consultations';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';
import * as adminPosts from '@/routes/admin/posts';
import * as adminTestimonials from '@/routes/admin/testimonials';
import * as adminUsers from '@/routes/admin/users';

const props = defineProps<{
    stats: {
        consultations: number;
        newConsultations: number;
        dueConsultations: number;
        wonConsultations: number;
        testimonials: number;
        publishedTestimonials: number;
        partnerLogos: number;
        activePartnerLogos: number;
        posts: number;
        livePosts: number;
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

/**
 * Plot geometry, shared by the drawn line and by the hover maths so a tooltip
 * can never drift from the point it is naming.
 */
const CHART_WIDTH = 700;
const CHART_HEIGHT = 160;
const CHART_PAD = 6;

const xAt = (i: number, n: number) =>
    n <= 1
        ? CHART_WIDTH / 2
        : CHART_PAD + (i / (n - 1)) * (CHART_WIDTH - CHART_PAD * 2);

const lineChart = computed(() => {
    const data = props.analytics.daily;
    const max = Math.max(1, ...data.map((d) => d.views));
    const n = data.length;
    const yAt = (v: number) =>
        CHART_HEIGHT - CHART_PAD - (v / max) * (CHART_HEIGHT - CHART_PAD * 2);

    const points = data.map(
        (d, i) => `${xAt(i, n).toFixed(1)},${yAt(d.views).toFixed(1)}`,
    );
    const baseline = (CHART_HEIGHT - CHART_PAD).toFixed(1);
    const area = data.length
        ? `M ${xAt(0, n).toFixed(1)},${baseline} L ${points.join(' L ')} L ${xAt(n - 1, n).toFixed(1)},${baseline} Z`
        : '';

    return {
        width: CHART_WIDTH,
        height: CHART_HEIGHT,
        line: points.join(' '),
        area,
        yAt,
    };
});

// --- Hover tooltip ---
const hoverIndex = ref<number | null>(null);

/**
 * Nearest day to the cursor.
 *
 * Measured against the rendered element rather than the viewBox: the svg is
 * preserveAspectRatio="none", so it stretches to the card and its internal
 * coordinates do not match screen pixels.
 */
const onChartMove = (event: MouseEvent) => {
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const n = props.analytics.daily.length;

    if (n === 0 || rect.width === 0) {
        return;
    }

    const svgX = ((event.clientX - rect.left) / rect.width) * CHART_WIDTH;
    const span = CHART_WIDTH - CHART_PAD * 2;
    const ratio = span === 0 ? 0 : (svgX - CHART_PAD) / span;

    hoverIndex.value = Math.min(
        n - 1,
        Math.max(0, Math.round(ratio * (n - 1))),
    );
};

const hoveredDay = computed(() => {
    const i = hoverIndex.value;

    if (i === null) {
        return null;
    }

    const day = props.analytics.daily[i];

    if (!day) {
        return null;
    }

    const n = props.analytics.daily.length;

    return {
        ...day,
        x: xAt(i, n),
        // Percentages, so the marker and tooltip track the stretched svg.
        leftPercent: (xAt(i, n) / CHART_WIDTH) * 100,
        topPercent: (lineChart.value.yAt(day.views) / CHART_HEIGHT) * 100,
    };
});

const formatTooltipDate = (iso: string) =>
    new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });

const formatChartDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};
</script>

<template>
    <Head title="Company Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Company Settings"
            description="Marketing site content, leads, and traffic."
        />

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <Link
                :href="adminPosts.index().url"
                class="group rounded-xl border border-rose-500/20 bg-gradient-to-br from-rose-500/15 to-rose-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-rose-500/20 text-rose-600 dark:text-rose-400"
                    >
                        <Newspaper class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-rose-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">{{ stats.posts }}</p>
                <p class="text-xs font-medium text-muted-foreground">
                    Blog Posts · {{ stats.livePosts }} live
                </p>
            </Link>

            <Link
                :href="adminConsultations.index().url"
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
                    {{ stats.consultations }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Consultations · {{ stats.newConsultations }} new ·
                    {{ stats.wonConsultations }} won
                </p>
                <!-- Follow-ups nobody has answered are the only figure here
                     worth interrupting someone over, so it is the one that
                     gets a colour. -->
                <p
                    v-if="stats.dueConsultations > 0"
                    class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400"
                >
                    {{ stats.dueConsultations }} follow-up{{
                        stats.dueConsultations === 1 ? '' : 's'
                    }}
                    due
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
                <div
                    class="relative"
                    @mousemove="onChartMove"
                    @mouseleave="hoverIndex = null"
                >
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
                        <!--
                            A vertical line survives the stretched aspect ratio;
                            a circle would render as an ellipse, so the marker
                            below is HTML instead.
                        -->
                        <line
                            v-if="hoveredDay"
                            :x1="hoveredDay.x"
                            :x2="hoveredDay.x"
                            :y1="0"
                            :y2="lineChart.height"
                            class="stroke-primary/40"
                            stroke-width="1"
                            stroke-dasharray="3 3"
                            vector-effect="non-scaling-stroke"
                        />
                    </svg>

                    <span
                        v-if="hoveredDay"
                        class="pointer-events-none absolute z-10 size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-background bg-primary"
                        :style="{
                            left: `${hoveredDay.leftPercent}%`,
                            top: `${hoveredDay.topPercent}%`,
                        }"
                    />

                    <!--
                        Nudged to whichever side keeps it inside the card, so a
                        day near either end is not clipped.
                    -->
                    <div
                        v-if="hoveredDay"
                        class="pointer-events-none absolute z-10 -translate-y-2 rounded-lg border border-border/50 bg-background px-2.5 py-1.5 text-xs shadow-xl"
                        :style="{
                            left: `${hoveredDay.leftPercent}%`,
                            top: `${hoveredDay.topPercent}%`,
                            transform:
                                hoveredDay.leftPercent > 70
                                    ? 'translate(-100%, -130%)'
                                    : hoveredDay.leftPercent < 30
                                      ? 'translate(0, -130%)'
                                      : 'translate(-50%, -130%)',
                        }"
                    >
                        <p class="font-medium whitespace-nowrap">
                            {{ formatTooltipDate(hoveredDay.date) }}
                        </p>
                        <p class="whitespace-nowrap text-muted-foreground">
                            <span
                                class="font-mono font-medium text-foreground tabular-nums"
                            >
                                {{ hoveredDay.views }}
                            </span>
                            {{ hoveredDay.views === 1 ? 'view' : 'views' }}
                        </p>
                    </div>
                </div>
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

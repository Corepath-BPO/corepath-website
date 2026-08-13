<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarPlus,
    ChevronLeft,
    ChevronRight,
    Target,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminHr from '@/routes/admin/hr';
import * as adminKpiReviews from '@/routes/admin/kpi-reviews';

const { confirm } = useConfirm();

export type ReviewSummary = {
    id: number;
    status: string;
    status_label: string;
    tone: string;
    is_self_assessed: boolean;
    is_acknowledged: boolean;
    is_fully_scored: boolean;
    overall_score: number | null;
    overall_band: string | null;
    overall_tone: string | null;
};

type Row = {
    employee_id: number;
    name: string | null;
    photo: string | null;
    position_title: string | null;
    review: ReviewSummary | null;
};

const props = defineProps<{
    month: string;
    monthLabel: string;
    prevMonth: string;
    nextMonth: string;
    rows: Row[];
    withoutKpis: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Human Resources', href: adminHr.dashboard() },
        ],
    },
});

type Filter = 'all' | 'not-opened' | 'draft' | 'released' | 'acknowledged';

const filter = ref<Filter>('all');

const counts = computed(() => ({
    all: props.rows.length,
    'not-opened': props.rows.filter((row) => row.review === null).length,
    draft: props.rows.filter((row) => row.review?.status === 'draft').length,
    released: props.rows.filter((row) => row.review?.status === 'released')
        .length,
    acknowledged: props.rows.filter(
        (row) => row.review?.status === 'acknowledged',
    ).length,
}));

const filtered = computed(() =>
    props.rows.filter((row) => {
        if (filter.value === 'all') {
            return true;
        }

        if (filter.value === 'not-opened') {
            return row.review === null;
        }

        return row.review?.status === filter.value;
    }),
);

const filters: { key: Filter; label: string }[] = [
    { key: 'all', label: 'Everyone' },
    { key: 'not-opened', label: 'Not opened' },
    { key: 'draft', label: 'Draft' },
    { key: 'released', label: 'Released' },
    { key: 'acknowledged', label: 'Acknowledged' },
];

const goToMonth = (month: string) => {
    router.get(
        adminKpiReviews.index.url(),
        { month },
        { preserveState: true, replace: true },
    );
};

const openMonth = async () => {
    const ok = await confirm({
        title: `Open reviews for ${props.monthLabel}?`,
        message:
            'Each employee with KPIs gets a draft review, and their position’s KPIs are copied onto it as they stand today. Anyone who already has one is left alone.',
        confirmLabel: 'Open reviews',
        destructive: false,
    });

    if (!ok) {
        return;
    }

    router.post(
        adminKpiReviews.open.url(),
        { month: props.month },
        { preserveScroll: true },
    );
};

const statusTone = (tone: string) => {
    if (tone === 'done') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (tone === 'pending') {
        return 'bg-sky-500/10 text-sky-600';
    }

    return 'bg-amber-500/10 text-amber-600';
};

const scoreTone = (tone: string | null) => {
    if (tone === 'good') {
        return 'text-emerald-600';
    }

    if (tone === 'poor') {
        return 'text-destructive';
    }

    return 'text-amber-600';
};
</script>

<template>
    <Head :title="`KPI Reviews — ${monthLabel}`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="KPI Reviews"
            description="One review per employee per month. The employee rates themselves, HR scores alongside them, and releasing shows them the result."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openMonth">
                    <CalendarPlus class="h-4 w-4" />
                    Open reviews for this month
                </Button>
            </template>
        </PageHeader>

        <Card class="flex-row flex-wrap items-center justify-between gap-3 p-4">
            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    title="Previous month"
                    @click="goToMonth(prevMonth)"
                >
                    <ChevronLeft class="h-4 w-4" />
                </Button>
                <p class="min-w-40 text-center font-semibold">
                    {{ monthLabel }}
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    title="Next month"
                    @click="goToMonth(nextMonth)"
                >
                    <ChevronRight class="h-4 w-4" />
                </Button>
            </div>

            <!-- Stated rather than left as a silent absence: a queue that just
                 omits people reads as though the month were finished. -->
            <p v-if="withoutKpis > 0" class="text-xs text-muted-foreground">
                {{ withoutKpis }}
                {{ withoutKpis === 1 ? 'employee has' : 'employees have' }}
                no KPIs — no position, or a position that defines none.
            </p>
        </Card>

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="option in filters"
                :key="option.key"
                type="button"
                size="sm"
                :variant="filter === option.key ? 'default' : 'outline'"
                @click="filter = option.key"
            >
                {{ option.label }}
                <Badge variant="secondary" class="ml-1.5 tabular-nums">
                    {{ counts[option.key] }}
                </Badge>
            </Button>
        </div>

        <div
            v-if="rows.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Target class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No active employees</p>
        </div>

        <div
            v-else-if="filtered.length === 0"
            class="rounded-xl border border-dashed border-sidebar-border/70 bg-card py-16 text-center text-sm text-muted-foreground dark:border-sidebar-border"
        >
            Nobody matches this filter for {{ monthLabel }}.
        </div>

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">
                            Employee
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Self-assessment
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Status
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Result
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="row in filtered"
                        :key="row.employee_id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <StaffAvatar
                                    :name="row.name"
                                    :photo="row.photo"
                                    size="size-9"
                                />
                                <div class="min-w-0">
                                    <p class="font-medium">
                                        {{ row.name ?? '—' }}
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        {{
                                            row.position_title ?? 'No position'
                                        }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            <template v-if="row.review === null">—</template>
                            <Badge
                                v-else-if="row.review.is_self_assessed"
                                variant="secondary"
                                class="bg-emerald-500/10 text-emerald-600"
                            >
                                Submitted
                            </Badge>
                            <span v-else class="text-xs">Not submitted</span>
                        </td>
                        <td class="px-5 py-3">
                            <span
                                v-if="row.review === null"
                                class="text-xs text-muted-foreground"
                            >
                                Not opened
                            </span>
                            <Badge
                                v-else
                                variant="secondary"
                                :class="statusTone(row.review.tone)"
                            >
                                {{ row.review.status_label }}
                            </Badge>
                        </td>
                        <td class="px-5 py-3">
                            <template
                                v-if="
                                    row.review &&
                                    row.review.overall_score !== null
                                "
                            >
                                <span
                                    class="font-semibold tabular-nums"
                                    :class="scoreTone(row.review.overall_tone)"
                                >
                                    {{ row.review.overall_score.toFixed(2) }}
                                </span>
                                <span
                                    class="ml-1 text-xs text-muted-foreground"
                                >
                                    {{ row.review.overall_band }}
                                </span>
                            </template>
                            <span v-else class="text-xs text-muted-foreground">
                                —
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end">
                                <Button
                                    v-if="row.review"
                                    as-child
                                    variant="outline"
                                    size="sm"
                                >
                                    <Link
                                        :href="
                                            adminKpiReviews.show.url(
                                                row.review.id,
                                            )
                                        "
                                    >
                                        {{
                                            row.review.status === 'draft'
                                                ? 'Score'
                                                : 'View'
                                        }}
                                    </Link>
                                </Button>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    Open the month to score
                                </span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>
    </div>
</template>

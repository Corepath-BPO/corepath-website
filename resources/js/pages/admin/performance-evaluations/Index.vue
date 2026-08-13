<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarPlus,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminCompetencies from '@/routes/admin/competencies';
import * as adminHr from '@/routes/admin/hr';
import * as adminPerformanceEvaluations from '@/routes/admin/performance-evaluations';

const { confirm } = useConfirm();

type EvaluationSummary = {
    id: number;
    status: string;
    status_label: string;
    tone: string;
    is_self_assessed: boolean;
    is_acknowledged: boolean;
    is_fully_rated: boolean;
    overall_score: number | null;
    overall_band: string | null;
    overall_tone: string | null;
    recommendation_short: string | null;
    recommendation_tone: string | null;
};

type Row = {
    employee_id: number;
    name: string | null;
    photo: string | null;
    position_title: string | null;
    evaluation: EvaluationSummary | null;
};

const props = defineProps<{
    period: string;
    periodLabel: string;
    prevPeriod: string;
    nextPeriod: string;
    rows: Row[];
    competencyCount: number;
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
    'not-opened': props.rows.filter((row) => row.evaluation === null).length,
    draft: props.rows.filter((row) => row.evaluation?.status === 'draft')
        .length,
    released: props.rows.filter((row) => row.evaluation?.status === 'released')
        .length,
    acknowledged: props.rows.filter(
        (row) => row.evaluation?.status === 'acknowledged',
    ).length,
}));

const filtered = computed(() =>
    props.rows.filter((row) => {
        if (filter.value === 'all') {
            return true;
        }

        if (filter.value === 'not-opened') {
            return row.evaluation === null;
        }

        return row.evaluation?.status === filter.value;
    }),
);

const filters: { key: Filter; label: string }[] = [
    { key: 'all', label: 'Everyone' },
    { key: 'not-opened', label: 'Not opened' },
    { key: 'draft', label: 'Draft' },
    { key: 'released', label: 'Released' },
    { key: 'acknowledged', label: 'Acknowledged' },
];

const goToPeriod = (period: string) => {
    router.get(
        adminPerformanceEvaluations.index.url(),
        { period },
        { preserveState: true, replace: true },
    );
};

const openPeriod = async () => {
    const ok = await confirm({
        title: `Open appraisals for ${props.periodLabel}?`,
        message:
            'Everyone still employed gets a draft appraisal, and the competency list is copied onto it as it stands today. Anyone who already has one is left alone.',
        confirmLabel: 'Open appraisals',
        destructive: false,
    });

    if (!ok) {
        return;
    }

    router.post(
        adminPerformanceEvaluations.open.url(),
        { period: props.period },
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
    <Head :title="`Performance Evaluations — ${periodLabel}`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Performance Evaluations"
            description="One appraisal per employee per half-year. The half's monthly KPI results are averaged in, the competencies are rated here, and releasing shows the employee the result."
        >
            <template #actions>
                <Button
                    type="button"
                    variant="secondary"
                    :disabled="competencyCount === 0"
                    @click="openPeriod"
                >
                    <CalendarPlus class="h-4 w-4" />
                    Open appraisals for this half
                </Button>
            </template>
        </PageHeader>

        <!-- Stated rather than left to a button that silently does nothing. -->
        <Card
            v-if="competencyCount === 0"
            class="gap-0 border-amber-500/40 p-5"
        >
            <p class="text-sm font-medium">No competencies are defined yet.</p>
            <p class="mt-1 text-xs text-muted-foreground">
                An appraisal rates the company-wide competency list, so nothing
                can be opened until there is one.
            </p>
            <Button as-child variant="outline" size="sm" class="mt-3 w-fit">
                <Link :href="adminCompetencies.index.url()">
                    Define competencies
                </Link>
            </Button>
        </Card>

        <Card class="flex-row flex-wrap items-center justify-between gap-3 p-4">
            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    title="Previous half"
                    @click="goToPeriod(prevPeriod)"
                >
                    <ChevronLeft class="h-4 w-4" />
                </Button>
                <p class="min-w-52 text-center font-semibold">
                    {{ periodLabel }}
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    title="Next half"
                    @click="goToPeriod(nextPeriod)"
                >
                    <ChevronRight class="h-4 w-4" />
                </Button>
            </div>

            <Button as-child variant="ghost" size="sm">
                <Link :href="adminCompetencies.index.url()">
                    {{ competencyCount }} competencies
                </Link>
            </Button>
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
                <ClipboardList class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No active employees</p>
        </div>

        <div
            v-else-if="filtered.length === 0"
            class="rounded-xl border border-dashed border-sidebar-border/70 bg-card py-16 text-center text-sm text-muted-foreground dark:border-sidebar-border"
        >
            Nobody matches this filter for {{ periodLabel }}.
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
                        <th class="px-5 py-3 text-left font-semibold">
                            Recommendation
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
                            <template v-if="row.evaluation === null"
                                >—</template
                            >
                            <Badge
                                v-else-if="row.evaluation.is_self_assessed"
                                variant="secondary"
                                class="bg-emerald-500/10 text-emerald-600"
                            >
                                Submitted
                            </Badge>
                            <span v-else class="text-xs">Not submitted</span>
                        </td>
                        <td class="px-5 py-3">
                            <span
                                v-if="row.evaluation === null"
                                class="text-xs text-muted-foreground"
                            >
                                Not opened
                            </span>
                            <Badge
                                v-else
                                variant="secondary"
                                :class="statusTone(row.evaluation.tone)"
                            >
                                {{ row.evaluation.status_label }}
                            </Badge>
                        </td>
                        <td class="px-5 py-3">
                            <template
                                v-if="
                                    row.evaluation &&
                                    row.evaluation.overall_score !== null
                                "
                            >
                                <span
                                    class="font-semibold tabular-nums"
                                    :class="
                                        scoreTone(row.evaluation.overall_tone)
                                    "
                                >
                                    {{
                                        row.evaluation.overall_score.toFixed(2)
                                    }}
                                </span>
                                <span
                                    class="ml-1 text-xs text-muted-foreground"
                                >
                                    {{ row.evaluation.overall_band }}
                                </span>
                            </template>
                            <span v-else class="text-xs text-muted-foreground">
                                —
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <Badge
                                v-if="row.evaluation?.recommendation_short"
                                variant="secondary"
                                :class="
                                    scoreTone(
                                        row.evaluation.recommendation_tone,
                                    )
                                "
                            >
                                {{ row.evaluation.recommendation_short }}
                            </Badge>
                            <span v-else class="text-xs text-muted-foreground">
                                —
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end">
                                <Button
                                    v-if="row.evaluation"
                                    as-child
                                    variant="outline"
                                    size="sm"
                                >
                                    <Link
                                        :href="
                                            adminPerformanceEvaluations.show.url(
                                                row.evaluation.id,
                                            )
                                        "
                                    >
                                        {{
                                            row.evaluation.status === 'draft'
                                                ? 'Appraise'
                                                : 'View'
                                        }}
                                    </Link>
                                </Button>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    Open the half to appraise
                                </span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>
    </div>
</template>

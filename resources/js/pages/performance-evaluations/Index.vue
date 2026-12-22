<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, ClipboardList } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import KpiRatingSelect from '@/components/kpis/KpiRatingSelect.vue';
import type { RatingOption } from '@/components/kpis/KpiRatingSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    levelLabel,
    levelOptions,
    percent,
    professionalOptions,
    toneText,
} from '@/lib/appraisal';
import type { ProfessionalLevel } from '@/lib/appraisal';
import type { KpiMonth } from '@/lib/appraisal';
import { dashboard } from '@/routes';
import * as performanceEvaluations from '@/routes/performance-evaluations';

/**
 * `rating`, `remarks` and everything under the outcome are HR's, and are
 * absent from the payload entirely until release — see
 * App\Support\EvaluationPayload.
 */
type CompetencyRow = {
    id: number;
    competency_name: string;
    competency_weight: number;
    indicators: string[];
    levels: string[];
    self_rating: number | null;
    self_remarks: string | null;
    development_self_rating: number | null;
    rating?: number | null;
    remarks?: string | null;
    development_rating?: number | null;
};

type Evaluation = {
    id: number;
    period_label: string;
    status: string;
    status_label: string;
    tone: string;
    is_self_assessed: boolean;
    self_assessed_at: string | null;
    self_remarks: string | null;
    is_acknowledged: boolean;
    acknowledged_at: string | null;
    released_at: string | null;
    competencies: CompetencyRow[];
    development: {
        self_average: number | null;
        self_level: string | null;
        supervisor_average?: number | null;
        supervisor_level?: string | null;
    };
    kpi_breakdown?: KpiMonth[];
    kpi_percent?: number | null;
    kpi_weight?: number;
    self_competency_percent?: number | null;
    supervisor_competency_percent?: number | null;
    competency_percent?: number | null;
    competency_weight?: number;
    overall_percent?: number | null;
    overall_band?: string | null;
    overall_description?: string | null;
    overall_tone?: string | null;
    overall_remarks?: string | null;
    development_notes?: string | null;
    training_needs?: string | null;
    recommendation_label?: string | null;
    evaluated_by?: string | null;
};

const props = defineProps<{
    evaluations: Evaluation[];
    awaitingSelfAssessment: number;
    awaitingAcknowledgement: number;
    ratingOptions: RatingOption[];
    professionalLevels: ProfessionalLevel[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const dialogOpen = ref(false);
const reading = ref<Evaluation | null>(null);

const form = useForm<{
    self_remarks: string;
    competencies: {
        id: number;
        self_rating: number | null;
        self_remarks: string;
        development_self_rating: number | null;
    }[];
}>({ self_remarks: '', competencies: [] });

const performanceOptions = computed(() =>
    professionalOptions(props.professionalLevels),
);

const markersFor = (rating: number | null | undefined): string =>
    rating == null
        ? ''
        : (props.professionalLevels
              .find((level) => level.level === rating)
              ?.markers.join(', ') ?? '');

/** A draft nobody has submitted yet is the only editable state. */
const isSelfAssessing = computed(
    () =>
        reading.value !== null &&
        reading.value.status === 'draft' &&
        !reading.value.is_self_assessed,
);

const open = (evaluation: Evaluation) => {
    reading.value = evaluation;
    form.clearErrors();
    form.self_remarks = evaluation.self_remarks ?? '';
    form.competencies = evaluation.competencies.map((row) => ({
        id: row.id,
        self_rating: row.self_rating,
        self_remarks: row.self_remarks ?? '',
        development_self_rating: row.development_self_rating,
    }));
    dialogOpen.value = true;
};

const unrated = computed(
    () =>
        form.competencies.filter(
            (row) =>
                row.self_rating === null ||
                row.development_self_rating === null,
        ).length,
);

const submitSelfAssessment = () => {
    if (reading.value === null) {
        return;
    }

    form.put(performanceEvaluations.selfAssessment.url(reading.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
    });
};

const acknowledge = (evaluation: Evaluation) => {
    router.post(
        performanceEvaluations.acknowledge.url(evaluation.id),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        },
    );
};

const owed = computed(
    () => props.awaitingSelfAssessment + props.awaitingAcknowledgement,
);

const statusTone = (tone: string) => {
    if (tone === 'done') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (tone === 'pending') {
        return 'bg-sky-500/10 text-sky-600';
    }

    return 'bg-amber-500/10 text-amber-600';
};
</script>

<template>
    <Head title="My Performance Evaluations" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="My Performance Evaluations"
            description="Twice a year: your monthly KPI results count for 75%, and your supervisor's rating of nine core competencies for 25%. You also rate yourself, and give each competency a development level that names your professional level; neither counts toward the score. You rate yourself first; your supervisor's ratings and the result appear once the appraisal is released."
        />

        <Card v-if="owed > 0" class="gap-0 border-amber-500/40 p-5">
            <p class="text-sm font-medium">
                {{
                    owed === 1
                        ? 'One appraisal needs'
                        : `${owed} appraisals need`
                }}
                your attention.
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                <template v-if="awaitingSelfAssessment > 0">
                    {{ awaitingSelfAssessment }} awaiting your self-assessment.
                </template>
                <template v-if="awaitingAcknowledgement > 0">
                    {{ awaitingAcknowledgement }} awaiting your acknowledgement.
                </template>
            </p>
        </Card>

        <div
            v-if="evaluations.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <ClipboardList class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No appraisals yet</p>
            <p class="max-w-sm text-sm text-muted-foreground">
                Your half-yearly appraisals appear here once HR opens them.
            </p>
        </div>

        <Card v-else class="gap-0 p-5">
            <ul class="divide-y divide-sidebar-border/60">
                <li v-for="evaluation in evaluations" :key="evaluation.id">
                    <button
                        type="button"
                        class="flex w-full cursor-pointer flex-wrap items-center justify-between gap-3 py-4 text-left"
                        @click="open(evaluation)"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium">
                                    {{ evaluation.period_label }}
                                </p>
                                <Badge
                                    variant="secondary"
                                    :class="statusTone(evaluation.tone)"
                                >
                                    {{ evaluation.status_label }}
                                </Badge>
                                <Badge
                                    v-if="
                                        evaluation.status === 'draft' &&
                                        !evaluation.is_self_assessed
                                    "
                                    variant="secondary"
                                    class="bg-primary/10 text-primary"
                                >
                                    Rate yourself
                                </Badge>
                                <Badge
                                    v-else-if="
                                        evaluation.status === 'released' &&
                                        !evaluation.is_acknowledged
                                    "
                                    variant="secondary"
                                    class="bg-primary/10 text-primary"
                                >
                                    Needs your acknowledgement
                                </Badge>
                            </div>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ evaluation.competencies.length }}
                                {{
                                    evaluation.competencies.length === 1
                                        ? 'competency'
                                        : 'competencies'
                                }}
                            </p>
                        </div>

                        <div class="text-right">
                            <p
                                v-if="evaluation.overall_percent != null"
                                class="text-xl font-bold tabular-nums"
                                :class="toneText(evaluation.overall_tone)"
                            >
                                {{ percent(evaluation.overall_percent) }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    evaluation.overall_band ??
                                    'Not yet released'
                                }}
                            </p>
                        </div>
                    </button>
                </li>
            </ul>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent v-if="reading" class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{ reading.period_label }}</DialogTitle>
                    <DialogDescription>
                        <template v-if="isSelfAssessing">
                            Rate yourself on each competency. This is submitted
                            once and cannot be changed afterwards.
                        </template>
                        <template v-else-if="reading.status === 'draft'">
                            Your self-assessment is in. HR's ratings and the
                            result appear when the appraisal is released.
                        </template>
                        <template v-else>
                            Your appraisal for {{ reading.period_label }}.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-5">
                    <!-- KPI months, once released -->
                    <div
                        v-if="reading.kpi_breakdown?.length"
                        class="rounded-lg bg-muted/50 p-4"
                    >
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Performance · {{ reading.kpi_weight }}%
                        </p>
                        <div class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-6">
                            <div
                                v-for="month in reading.kpi_breakdown"
                                :key="month.period"
                                class="text-center"
                            >
                                <p class="text-xs text-muted-foreground">
                                    {{ month.label }}
                                </p>
                                <p class="font-bold tabular-nums">
                                    {{ percent(month.percent) }}
                                </p>
                                <p class="text-[11px] text-muted-foreground">
                                    {{ month.band }}
                                </p>
                            </div>
                        </div>
                        <p
                            v-if="reading.kpi_percent != null"
                            class="mt-3 text-sm"
                        >
                            KPI average
                            <span class="font-semibold tabular-nums">
                                {{ percent(reading.kpi_percent) }}
                            </span>
                        </p>
                    </div>

                    <div
                        v-for="(row, index) in reading.competencies"
                        :key="row.id"
                        class="grid gap-2 border-b pb-4 last:border-b-0 last:pb-0"
                    >
                        <p class="text-sm font-medium">
                            {{ row.competency_name }}
                        </p>
                        <ul
                            v-if="row.indicators.length"
                            class="list-disc space-y-0.5 pl-4 text-xs text-muted-foreground"
                        >
                            <li
                                v-for="indicator in row.indicators"
                                :key="indicator"
                            >
                                {{ indicator }}
                            </li>
                        </ul>

                        <template v-if="isSelfAssessing">
                            <Label :for="`self-rating-${row.id}`">
                                Your rating
                            </Label>
                            <KpiRatingSelect
                                :id="`self-rating-${row.id}`"
                                v-model="form.competencies[index].self_rating"
                                :options="performanceOptions"
                            />
                            <p
                                v-if="
                                    form.competencies[index].self_rating !==
                                    null
                                "
                                class="text-xs text-muted-foreground"
                            >
                                {{
                                    markersFor(
                                        form.competencies[index].self_rating,
                                    )
                                }}
                            </p>
                            <InputError
                                :message="
                                    form.errors[
                                        `competencies.${index}.self_rating`
                                    ]
                                "
                            />
                            <Label :for="`development-${row.id}`">
                                Your development level
                            </Label>
                            <KpiRatingSelect
                                :id="`development-${row.id}`"
                                v-model="
                                    form.competencies[index]
                                        .development_self_rating
                                "
                                :options="
                                    levelOptions(row.levels, ratingOptions)
                                "
                            />
                            <InputError
                                :message="
                                    form.errors[
                                        `competencies.${index}.development_self_rating`
                                    ]
                                "
                            />
                            <Textarea
                                v-model="form.competencies[index].self_remarks"
                                rows="2"
                                placeholder="Anything you want noted (optional)"
                            />
                        </template>

                        <template v-else>
                            <p class="text-xs text-muted-foreground">
                                Self-assessment:
                                {{
                                    row.self_rating == null
                                        ? '—'
                                        : `${row.self_rating} of 5`
                                }}
                                <template v-if="row.rating != null">
                                    · Supervisor:
                                    <span class="font-semibold text-foreground">
                                        {{ row.rating }} of 5
                                    </span>
                                </template>
                            </p>
                            <p
                                v-if="row.development_self_rating != null"
                                class="text-xs text-muted-foreground"
                            >
                                Development level:
                                {{
                                    levelLabel(
                                        row.levels,
                                        row.development_self_rating,
                                    )
                                }}
                                <template v-if="row.development_rating != null">
                                    · Supervisor:
                                    <span class="font-semibold text-foreground">
                                        {{
                                            levelLabel(
                                                row.levels,
                                                row.development_rating,
                                            )
                                        }}
                                    </span>
                                </template>
                            </p>
                            <p
                                v-if="row.self_remarks"
                                class="text-sm text-muted-foreground"
                            >
                                “{{ row.self_remarks }}”
                            </p>
                            <p v-if="row.remarks" class="text-sm">
                                {{ row.remarks }}
                            </p>
                        </template>
                    </div>

                    <div v-if="isSelfAssessing" class="grid gap-1.5">
                        <Label for="self_remarks">
                            Anything else about the half?
                        </Label>
                        <Textarea
                            id="self_remarks"
                            v-model="form.self_remarks"
                            rows="3"
                        />
                        <InputError :message="form.errors.self_remarks" />
                    </div>

                    <template v-else>
                        <div
                            v-if="reading.overall_remarks"
                            class="rounded-lg bg-muted/50 p-4"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                HR's remarks
                            </p>
                            <p class="mt-2 text-sm whitespace-pre-line">
                                {{ reading.overall_remarks }}
                            </p>
                        </div>

                        <div
                            v-if="reading.development_notes"
                            class="rounded-lg border p-4"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                Development areas
                            </p>
                            <p class="mt-2 text-sm whitespace-pre-line">
                                {{ reading.development_notes }}
                            </p>
                        </div>

                        <div
                            v-if="reading.training_needs"
                            class="rounded-lg border p-4"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                Training needs
                            </p>
                            <p class="mt-2 text-sm whitespace-pre-line">
                                {{ reading.training_needs }}
                            </p>
                        </div>
                    </template>

                    <div
                        v-if="reading.overall_percent != null"
                        class="grid gap-3 rounded-lg border p-4"
                    >
                        <div class="flex items-end justify-between gap-3">
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    {{ reading.period_label }} overall rating
                                </p>
                                <p
                                    class="text-3xl font-black tabular-nums"
                                    :class="toneText(reading.overall_tone)"
                                >
                                    {{ percent(reading.overall_percent) }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-medium">
                                    {{ reading.overall_band }}
                                </p>
                                <p
                                    v-if="reading.recommendation_label"
                                    class="mt-1 text-xs text-muted-foreground"
                                >
                                    {{ reading.recommendation_label }}
                                </p>
                            </div>
                        </div>
                        <dl
                            class="grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-muted-foreground tabular-nums"
                        >
                            <template v-if="reading.kpi_percent != null">
                                <dt>KPI · {{ reading.kpi_weight }}%</dt>
                                <dd class="text-right">
                                    {{ percent(reading.kpi_percent) }}
                                </dd>
                            </template>
                            <template
                                v-if="reading.self_competency_percent != null"
                            >
                                <dt>Your self-assessment (not counted)</dt>
                                <dd class="text-right">
                                    {{
                                        percent(reading.self_competency_percent)
                                    }}
                                </dd>
                            </template>
                            <dt>Supervisor's assessment</dt>
                            <dd class="text-right">
                                {{
                                    percent(
                                        reading.supervisor_competency_percent,
                                    )
                                }}
                            </dd>
                            <dt>
                                Core competencies ·
                                {{ reading.competency_weight }}%
                            </dt>
                            <dd class="text-right">
                                {{ percent(reading.competency_percent) }}
                            </dd>
                            <template v-if="reading.development.self_level">
                                <dt>Your professional level</dt>
                                <dd class="text-right">
                                    {{ reading.development.self_level }}
                                </dd>
                            </template>
                            <template
                                v-if="reading.development.supervisor_level"
                            >
                                <dt>Supervisor's view of your level</dt>
                                <dd class="text-right">
                                    {{ reading.development.supervisor_level }}
                                </dd>
                            </template>
                        </dl>
                        <p
                            v-if="reading.overall_description"
                            class="text-xs text-muted-foreground"
                        >
                            {{ reading.overall_description }}
                        </p>
                    </div>
                </div>

                <DialogFooter class="gap-2 sm:justify-between">
                    <p class="text-xs text-muted-foreground">
                        <template v-if="isSelfAssessing && unrated > 0">
                            {{ unrated }}
                            {{ unrated === 1 ? 'competency' : 'competencies' }}
                            still to rate.
                        </template>
                        <template v-else-if="reading.is_acknowledged">
                            Acknowledged {{ reading.acknowledged_at }}.
                        </template>
                        <template v-else-if="reading.status === 'released'">
                            Acknowledging confirms you have read this appraisal.
                        </template>
                        <template v-else-if="reading.is_self_assessed">
                            Submitted {{ reading.self_assessed_at }}.
                        </template>
                    </p>

                    <Button
                        v-if="isSelfAssessing"
                        type="button"
                        :disabled="form.processing || unrated > 0"
                        @click="submitSelfAssessment"
                    >
                        {{ form.processing ? 'Submitting…' : 'Submit' }}
                    </Button>
                    <Button
                        v-else-if="
                            reading.status === 'released' &&
                            !reading.is_acknowledged
                        "
                        type="button"
                        @click="acknowledge(reading)"
                    >
                        <Check class="h-4 w-4" />
                        I have read this
                    </Button>
                    <Button
                        v-else
                        type="button"
                        variant="ghost"
                        @click="dialogOpen = false"
                    >
                        Close
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>
    </div>
</template>

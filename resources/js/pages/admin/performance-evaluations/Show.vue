<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Send, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import KpiRatingSelect from '@/components/kpis/KpiRatingSelect.vue';
import type { RatingOption } from '@/components/kpis/KpiRatingSelect.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import {
    appraisalResult,
    bandFor,
    competencyPercent,
    levelLabel,
    levelOptions,
    percent,
    toneText,
} from '@/lib/appraisal';
import type { Band, KpiMonth } from '@/lib/appraisal';
import { dashboard } from '@/routes';
import * as adminHr from '@/routes/admin/hr';
import * as adminPerformanceEvaluations from '@/routes/admin/performance-evaluations';

const { confirm } = useConfirm();

type CompetencyRow = {
    id: number;
    competency_name: string;
    competency_weight: number;
    indicators: string[];
    levels: string[];
    rating: number | null;
    remarks: string | null;
    self_rating: number | null;
    self_remarks: string | null;
};

const props = defineProps<{
    evaluation: {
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
        kpi_breakdown: KpiMonth[];
        kpi_percent: number | null;
        self_competency_percent: number | null;
        supervisor_competency_percent: number | null;
        competency_percent: number | null;
        overall_percent: number | null;
        overall_remarks: string | null;
        development_notes: string | null;
        training_needs: string | null;
        recommendation: string | null;
        evaluated_by: string | null;
        competencies: CompetencyRow[];
    };
    employee: {
        id: number;
        name: string | null;
        photo: string | null;
        position_title: string | null;
    };
    ratingOptions: RatingOption[];
    recommendationOptions: { value: string; label: string }[];
    weights: { kpi: number; competency: number };
    bands: Band[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Human Resources', href: adminHr.dashboard() },
        ],
    },
});

const isDraft = computed(() => props.evaluation.status === 'draft');

const form = useForm<{
    overall_remarks: string;
    development_notes: string;
    training_needs: string;
    recommendation: string;
    competencies: { id: number; rating: number | null; remarks: string }[];
}>({
    overall_remarks: props.evaluation.overall_remarks ?? '',
    development_notes: props.evaluation.development_notes ?? '',
    training_needs: props.evaluation.training_needs ?? '',
    recommendation: props.evaluation.recommendation ?? '',
    competencies: props.evaluation.competencies.map((row) => ({
        id: row.id,
        rating: row.rating,
        remarks: row.remarks ?? '',
    })),
});

const unrated = computed(
    () => form.competencies.filter((row) => row.rating === null).length,
);

/**
 * A draft is recomputed as HR rates; a released appraisal shows exactly what
 * it was stamped with. Those released before the percentage form had no self
 * side counted, and recomputing them would restate a signed result.
 */
const selfPercent = computed(() =>
    isDraft.value
        ? competencyPercent(
              props.evaluation.competencies,
              props.evaluation.competencies.map((row) => row.self_rating),
          )
        : props.evaluation.self_competency_percent,
);

const supervisorPercent = computed(() =>
    isDraft.value
        ? competencyPercent(
              props.evaluation.competencies,
              form.competencies.map((row) => row.rating),
          )
        : props.evaluation.supervisor_competency_percent,
);

const result = computed(() =>
    isDraft.value
        ? appraisalResult(
              props.evaluation.kpi_percent,
              selfPercent.value,
              supervisorPercent.value,
              props.weights,
          )
        : {
              competency: props.evaluation.competency_percent,
              overall: props.evaluation.overall_percent,
          },
);

const overall = computed(() => result.value.overall);

const band = computed(() => bandFor(props.bands, overall.value));

const kpiBand = computed(() =>
    bandFor(props.bands, props.evaluation.kpi_percent),
);

const hasKpi = computed(() => props.evaluation.kpi_percent !== null);

const kpiWeight = computed(() => (hasKpi.value ? props.weights.kpi : 0));

const competencyWeight = computed(() =>
    hasKpi.value ? props.weights.competency : 100,
);

const contribution = (value: number | null, weight: number): string =>
    value === null ? '—' : percent((value * weight) / 100);

const optionsFor = (row: CompetencyRow) =>
    levelOptions(row.levels, props.ratingOptions);

const save = () => {
    form.put(adminPerformanceEvaluations.update.url(props.evaluation.id), {
        preserveScroll: true,
    });
};

const release = async () => {
    const ok = await confirm({
        title: 'Release this appraisal?',
        message: `${props.employee.name} will see every rating, the ${percent(overall.value)} result and your recommendation. Nothing can be changed afterwards.`,
        confirmLabel: 'Release',
        destructive: false,
    });

    if (!ok) {
        return;
    }

    router.post(
        adminPerformanceEvaluations.release.url(props.evaluation.id),
        {},
        { preserveScroll: true },
    );
};

const remove = async () => {
    const ok = await confirm({
        title: 'Delete this appraisal?',
        message: `${props.evaluation.period_label} for ${props.employee.name} will be removed, along with every rating on it. This cannot be undone.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(
            adminPerformanceEvaluations.destroy.url(props.evaluation.id),
        );
    }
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
</script>

<template>
    <Head :title="`${employee.name} — ${evaluation.period_label}`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Link
            :href="adminPerformanceEvaluations.index.url()"
            class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to performance evaluations
        </Link>

        <Card
            class="flex-col items-start gap-4 p-6 sm:flex-row sm:items-center"
        >
            <StaffAvatar
                :name="employee.name"
                :photo="employee.photo"
                size="size-16"
            />
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ employee.name }}
                    </h1>
                    <Badge
                        variant="secondary"
                        :class="statusTone(evaluation.tone)"
                    >
                        {{ evaluation.status_label }}
                    </Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ employee.position_title ?? 'No position' }} ·
                    {{ evaluation.period_label }}
                </p>
                <p
                    v-if="evaluation.released_at"
                    class="mt-0.5 text-xs text-muted-foreground"
                >
                    Released {{ evaluation.released_at
                    }}<template v-if="evaluation.evaluated_by">
                        by {{ evaluation.evaluated_by }}</template
                    ><template v-if="evaluation.acknowledged_at">
                        · acknowledged
                        {{ evaluation.acknowledged_at }}</template
                    >
                </p>
            </div>

            <div class="text-right">
                <p
                    class="text-3xl font-black tabular-nums"
                    :class="band ? toneText(band.tone) : ''"
                >
                    {{ percent(overall) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ band?.label ?? `${unrated} still unrated` }}
                </p>
            </div>
        </Card>

        <!-- SELF-ASSESSMENT -->
        <Card
            v-if="!evaluation.is_self_assessed"
            class="gap-0 border-amber-500/40 p-5"
        >
            <p class="text-sm">
                {{ employee.name }} has not submitted a self-assessment.
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                You can appraise and release without it — the behavioural score
                is then your assessment alone.
            </p>
        </Card>

        <!-- BEHAVIORAL AND ADAPTABILITY -->
        <section class="grid gap-3">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Behavioral and adaptability · {{ competencyWeight }}%
                </h2>
                <p class="text-xs text-muted-foreground tabular-nums">
                    Self-assessment
                    <span class="font-semibold text-foreground">
                        {{ percent(selfPercent) }}
                    </span>
                    · Supervisor
                    <span class="font-semibold text-foreground">
                        {{ percent(supervisorPercent) }}
                    </span>
                </p>
            </div>

            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                <Card
                    v-for="(row, index) in evaluation.competencies"
                    :key="row.id"
                    class="gap-0 p-4"
                >
                    <p class="text-sm font-semibold">
                        {{ row.competency_name }}
                    </p>
                    <ul
                        v-if="row.indicators.length"
                        class="mt-2 list-disc space-y-0.5 pl-4 text-xs text-muted-foreground"
                    >
                        <li
                            v-for="indicator in row.indicators"
                            :key="indicator"
                        >
                            {{ indicator }}
                        </li>
                    </ul>

                    <div class="mt-auto grid gap-3 pt-4">
                        <div class="grid gap-1 rounded-md bg-muted/50 p-2.5">
                            <p class="text-xs text-muted-foreground">
                                Self-assessment
                            </p>
                            <p class="text-sm font-medium">
                                {{
                                    row.self_rating === null
                                        ? 'Not submitted'
                                        : levelLabel(
                                              row.levels,
                                              row.self_rating,
                                          )
                                }}
                            </p>
                            <p
                                v-if="row.self_remarks"
                                class="text-xs text-muted-foreground"
                            >
                                “{{ row.self_remarks }}”
                            </p>
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                :for="`rating-${row.id}`"
                                class="text-xs text-muted-foreground"
                            >
                                Supervisor's assessment
                            </Label>
                            <KpiRatingSelect
                                :id="`rating-${row.id}`"
                                v-model="form.competencies[index].rating"
                                :options="optionsFor(row)"
                                :disabled="!isDraft"
                            />
                            <InputError
                                :message="
                                    form.errors[`competencies.${index}.rating`]
                                "
                            />
                            <Textarea
                                v-model="form.competencies[index].remarks"
                                :disabled="!isDraft"
                                rows="2"
                                placeholder="Remarks (optional)"
                            />
                        </div>
                    </div>
                </Card>
            </div>
        </section>

        <Card v-if="evaluation.self_remarks" class="gap-0 p-5">
            <h2
                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Their own summary
            </h2>
            <p class="mt-3 text-sm whitespace-pre-line">
                {{ evaluation.self_remarks }}
            </p>
            <p class="mt-2 text-xs text-muted-foreground">
                Submitted {{ evaluation.self_assessed_at }}
            </p>
        </Card>

        <!-- PERFORMANCE -->
        <Card class="gap-0 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Performance · {{ kpiWeight }}%
                </h2>
                <p v-if="hasKpi" class="text-sm tabular-nums">
                    <span class="font-semibold">
                        {{ percent(evaluation.kpi_percent) }}
                    </span>
                    <span class="text-muted-foreground">
                        KPI average · {{ kpiBand?.label }}
                    </span>
                </p>
            </div>

            <!-- Not an error: a new hire, or a half nobody released. The
                 appraisal falls back to the behavioural score alone. -->
            <p
                v-if="evaluation.kpi_breakdown.length === 0"
                class="mt-4 rounded-lg bg-muted/50 p-4 text-sm text-muted-foreground"
            >
                No released monthly KPI reviews fall in this half, so this
                appraisal is the behavioural score alone, at 100%.
            </p>

            <div
                v-else
                class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6"
            >
                <div
                    v-for="month in evaluation.kpi_breakdown"
                    :key="month.period"
                    class="rounded-lg border px-3 py-2"
                >
                    <p class="text-xs text-muted-foreground">
                        {{ month.label }}
                    </p>
                    <p class="text-lg font-bold tabular-nums">
                        {{ percent(month.percent) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ month.band }}
                    </p>
                </div>
            </div>
        </Card>

        <!-- OVERALL RATING -->
        <Card class="gap-0 p-5">
            <h2
                class="mb-3 text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Overall rating
            </h2>

            <table class="w-full text-sm tabular-nums">
                <thead>
                    <tr
                        class="border-b text-left text-xs text-muted-foreground"
                    >
                        <th class="py-2 font-medium"></th>
                        <th class="py-2 text-right font-medium">Score</th>
                        <th class="py-2 text-right font-medium">Weight</th>
                        <th class="py-2 text-right font-medium">Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="hasKpi">
                        <td class="py-2">Semi-annual KPI</td>
                        <td class="py-2 text-right">
                            {{ percent(evaluation.kpi_percent) }}
                        </td>
                        <td class="py-2 text-right">{{ kpiWeight }}%</td>
                        <td class="py-2 text-right">
                            {{
                                contribution(evaluation.kpi_percent, kpiWeight)
                            }}
                        </td>
                    </tr>
                    <tr>
                        <td class="py-2">
                            Behavioral
                            <span class="text-xs text-muted-foreground">
                                <template v-if="selfPercent !== null">
                                    (average of self
                                    {{ percent(selfPercent) }} and supervisor
                                    {{ percent(supervisorPercent) }})
                                </template>
                                <template v-else> (supervisor only) </template>
                            </span>
                        </td>
                        <td class="py-2 text-right">
                            {{ percent(result.competency) }}
                        </td>
                        <td class="py-2 text-right">{{ competencyWeight }}%</td>
                        <td class="py-2 text-right">
                            {{
                                contribution(
                                    result.competency,
                                    competencyWeight,
                                )
                            }}
                        </td>
                    </tr>
                    <tr class="font-semibold">
                        <td class="py-2">{{ band?.label ?? 'Overall' }}</td>
                        <td></td>
                        <td class="py-2 text-right">100%</td>
                        <td
                            class="py-2 text-right"
                            :class="band ? toneText(band.tone) : ''"
                        >
                            {{ percent(overall) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <p
                v-if="band"
                class="mt-3 rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground"
            >
                {{ band.description }}
            </p>
        </Card>

        <!-- OUTCOME -->
        <Card class="gap-0 p-5">
            <h2
                class="mb-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Outcome
            </h2>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="recommendation">Recommendation</Label>
                    <Select v-model="form.recommendation" :disabled="!isDraft">
                        <SelectTrigger id="recommendation">
                            <SelectValue placeholder="No recommendation yet" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in recommendationOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.recommendation" />
                    <p class="text-xs text-muted-foreground">
                        A written outcome for HR to act on. Recording it here
                        changes nothing about their employment by itself.
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label for="overall_remarks">Overall remarks</Label>
                    <Textarea
                        id="overall_remarks"
                        v-model="form.overall_remarks"
                        :disabled="!isDraft"
                        rows="4"
                        placeholder="How the half went, in your words."
                    />
                    <InputError :message="form.errors.overall_remarks" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="development_notes">Development areas</Label>
                        <Textarea
                            id="development_notes"
                            v-model="form.development_notes"
                            :disabled="!isDraft"
                            rows="3"
                            placeholder="What to work on next half."
                        />
                        <InputError :message="form.errors.development_notes" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="training_needs">Training needs</Label>
                        <Textarea
                            id="training_needs"
                            v-model="form.training_needs"
                            :disabled="!isDraft"
                            rows="3"
                            placeholder="Training that would help them get there."
                        />
                        <InputError :message="form.errors.training_needs" />
                    </div>
                </div>
            </div>
        </Card>

        <div
            v-if="isDraft"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <Button
                type="button"
                variant="ghost"
                class="text-destructive"
                @click="remove"
            >
                <Trash2 class="h-4 w-4" />
                Delete appraisal
            </Button>

            <div class="flex flex-wrap items-center gap-3">
                <!-- The reason is stated rather than the button silently
                     refusing: an average over a half-filled set is a wrong
                     number, not a partial one. -->
                <p v-if="unrated > 0" class="text-xs text-amber-600">
                    {{ unrated }}
                    {{ unrated === 1 ? 'competency is' : 'competencies are' }}
                    still unrated.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="save"
                >
                    {{ form.processing ? 'Saving…' : 'Save appraisal' }}
                </Button>
                <Button
                    type="button"
                    :disabled="unrated > 0 || form.isDirty"
                    :title="
                        form.isDirty
                            ? 'Save your appraisal first'
                            : 'Show the employee this appraisal'
                    "
                    @click="release"
                >
                    <Send class="h-4 w-4" />
                    Release to employee
                </Button>
            </div>
        </div>

        <Card v-else class="gap-0 p-5">
            <p class="text-sm text-muted-foreground">
                This appraisal has been released and can no longer be changed.
                {{
                    evaluation.is_acknowledged
                        ? `${employee.name} acknowledged it on ${evaluation.acknowledged_at}.`
                        : `${employee.name} has not acknowledged it yet.`
                }}
            </p>
        </Card>
    </div>
</template>

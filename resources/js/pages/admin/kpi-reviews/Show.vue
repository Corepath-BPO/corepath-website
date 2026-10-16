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
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminHr from '@/routes/admin/hr';
import * as adminKpiReviews from '@/routes/admin/kpi-reviews';

const { confirm } = useConfirm();

type Score = {
    id: number;
    kpi_name: string;
    kpi_target: string | null;
    kpi_weight: number;
    rating: number | null;
    remarks: string | null;
    self_rating: number | null;
    self_remarks: string | null;
    external_score: number | null;
    external_report_name: string | null;
    external_report_url: string | null;
};

const props = defineProps<{
    review: {
        id: number;
        period_label: string;
        status: string;
        status_label: string;
        tone: string;
        is_self_assessed: boolean;
        self_assessed_at: string | null;
        self_remarks: string | null;
        external_score: number | null;
        external_report_name: string | null;
        external_report_url: string | null;
        is_acknowledged: boolean;
        acknowledged_at: string | null;
        released_at: string | null;
        overall_score: number | null;
        overall_band: string | null;
        overall_remarks: string | null;
        scored_by: string | null;
        scores: Score[];
    };
    employee: {
        id: number;
        name: string | null;
        photo: string | null;
        position_title: string | null;
    };
    ratingOptions: RatingOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Human Resources', href: adminHr.dashboard() },
        ],
    },
});

const isDraft = computed(() => props.review.status === 'draft');

const form = useForm<{
    overall_remarks: string;
    scores: { id: number; rating: number | null; remarks: string }[];
}>({
    overall_remarks: props.review.overall_remarks ?? '',
    scores: props.review.scores.map((score) => ({
        id: score.id,
        rating: score.rating,
        remarks: score.remarks ?? '',
    })),
});

/**
 * The result as it stands, recomputed as HR types.
 *
 * Mirrors App\Support\KpiScoring::weightedScore — divided by the weights
 * actually allocated, not by 100, because a scorecard left at 90% must not
 * read a full grade low.
 */
const liveScore = computed<number | null>(() => {
    if (form.scores.some((score) => score.rating === null)) {
        return null;
    }

    const weights = props.review.scores.reduce(
        (sum, score) => sum + score.kpi_weight,
        0,
    );

    if (weights <= 0) {
        return null;
    }

    const weighted = form.scores.reduce((sum, score, index) => {
        return (
            sum + (score.rating ?? 0) * props.review.scores[index].kpi_weight
        );
    }, 0);

    return Math.round((weighted / weights) * 100) / 100;
});

/** The same bands as App\Support\KpiScoring::band, best first. */
const BANDS: { floor: number; label: string }[] = [
    { floor: 4.5, label: 'Outstanding' },
    { floor: 3.5, label: 'Exceeds Expectations' },
    { floor: 2.5, label: 'Meets Expectations' },
    { floor: 1.5, label: 'Needs Improvement' },
    { floor: 0, label: 'Unsatisfactory' },
];

const band = computed(() => {
    const score = liveScore.value;

    if (score === null) {
        return null;
    }

    return BANDS.find((entry) => score >= entry.floor)?.label ?? null;
});

const unrated = computed(
    () => form.scores.filter((score) => score.rating === null).length,
);

const save = () => {
    form.put(adminKpiReviews.update.url(props.review.id), {
        preserveScroll: true,
    });
};

const release = async () => {
    const ok = await confirm({
        title: 'Release this review?',
        message: `${props.employee.name} will see every rating and the ${liveScore.value?.toFixed(2)} result. Scores cannot be changed afterwards.`,
        confirmLabel: 'Release',
        destructive: false,
    });

    if (!ok) {
        return;
    }

    router.post(
        adminKpiReviews.release.url(props.review.id),
        {},
        { preserveScroll: true },
    );
};

const remove = async () => {
    const ok = await confirm({
        title: 'Delete this review?',
        message: `${props.review.period_label} for ${props.employee.name} will be removed, along with every rating on it. This cannot be undone.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(adminKpiReviews.destroy.url(props.review.id));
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
    <Head :title="`${employee.name} — ${review.period_label}`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Link
            :href="adminKpiReviews.index.url()"
            class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to KPI reviews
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
                    <Badge variant="secondary" :class="statusTone(review.tone)">
                        {{ review.status_label }}
                    </Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ employee.position_title ?? 'No position' }} ·
                    {{ review.period_label }}
                </p>
                <p
                    v-if="review.released_at"
                    class="mt-0.5 text-xs text-muted-foreground"
                >
                    Released {{ review.released_at
                    }}<template v-if="review.scored_by">
                        by {{ review.scored_by }}</template
                    ><template v-if="review.acknowledged_at">
                        · acknowledged {{ review.acknowledged_at }}</template
                    >
                </p>
            </div>

            <div class="text-right">
                <p class="text-3xl font-black tabular-nums">
                    {{ liveScore === null ? '—' : liveScore.toFixed(2) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ band ?? `${unrated} still unrated` }}
                </p>
            </div>
        </Card>

        <Card
            v-if="!review.is_self_assessed"
            class="gap-0 border-amber-500/40 p-5"
        >
            <p class="text-sm">
                {{ employee.name }} has not submitted a self-assessment.
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                You can score and release without it — a review is not held up
                waiting for one.
            </p>
        </Card>

        <Card v-else-if="review.self_remarks" class="gap-0 p-5">
            <h2
                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Their own summary
            </h2>
            <p class="mt-3 text-sm whitespace-pre-line">
                {{ review.self_remarks }}
            </p>
            <p class="mt-2 text-xs text-muted-foreground">
                Submitted {{ review.self_assessed_at }}
            </p>
        </Card>

        <Card
            v-if="review.external_score !== null"
            class="flex-row flex-wrap items-end justify-between gap-3 p-5"
        >
            <div>
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Their final score
                </h2>
                <p class="mt-2 text-2xl font-bold tabular-nums">
                    {{ review.external_score }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Submitted {{ review.self_assessed_at }}
                </p>
            </div>
            <a
                v-if="review.external_report_url"
                :href="review.external_report_url"
                target="_blank"
                rel="noopener"
                class="truncate text-sm underline underline-offset-2"
                >{{ review.external_report_name }}</a
            >
        </Card>

        <Card class="gap-0 p-5">
            <h2
                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Ratings
            </h2>

            <ul class="mt-4 divide-y divide-sidebar-border/60">
                <li
                    v-for="(score, index) in review.scores"
                    :key="score.id"
                    class="py-4 first:pt-0"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-medium">
                                {{ score.kpi_name }}
                            </p>
                            <p
                                v-if="score.kpi_target"
                                class="text-xs text-muted-foreground"
                            >
                                Target: {{ score.kpi_target }}
                            </p>
                        </div>
                        <Badge variant="secondary" class="tabular-nums">
                            {{ score.kpi_weight }}%
                        </Badge>
                    </div>

                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label class="text-xs text-muted-foreground">
                                {{
                                    score.external_score !== null
                                        ? 'External app score'
                                        : 'Their rating'
                                }}
                            </Label>
                            <p
                                v-if="score.external_score !== null"
                                class="text-sm font-medium"
                            >
                                {{ score.external_score }}
                                <a
                                    v-if="score.external_report_url"
                                    :href="score.external_report_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="ml-1 text-xs font-normal text-muted-foreground underline underline-offset-2"
                                    >{{ score.external_report_name }}</a
                                >
                            </p>
                            <p v-else class="text-sm font-medium">
                                {{
                                    score.self_rating === null
                                        ? 'Not submitted'
                                        : `${score.self_rating} of 5`
                                }}
                            </p>
                            <p
                                v-if="score.self_remarks"
                                class="text-sm text-muted-foreground"
                            >
                                {{ score.self_remarks }}
                            </p>
                        </div>

                        <div class="grid gap-1.5">
                            <Label :for="`rating-${score.id}`">
                                Your rating
                            </Label>
                            <KpiRatingSelect
                                :id="`rating-${score.id}`"
                                v-model="form.scores[index].rating"
                                :options="ratingOptions"
                                :disabled="!isDraft"
                            />
                            <InputError
                                :message="form.errors[`scores.${index}.rating`]"
                            />
                            <Textarea
                                v-model="form.scores[index].remarks"
                                :disabled="!isDraft"
                                rows="2"
                                placeholder="Remarks (optional)"
                            />
                        </div>
                    </div>
                </li>
            </ul>
        </Card>

        <Card class="gap-0 p-5">
            <Label for="overall_remarks" class="text-sm font-medium">
                Overall remarks
            </Label>
            <Textarea
                id="overall_remarks"
                v-model="form.overall_remarks"
                :disabled="!isDraft"
                rows="4"
                class="mt-2"
                placeholder="How the month went, in your words."
            />
            <InputError class="mt-2" :message="form.errors.overall_remarks" />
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
                Delete review
            </Button>

            <div class="flex flex-wrap items-center gap-3">
                <!-- The reason is stated rather than the button silently
                     refusing: an average over a half-filled scorecard is a
                     wrong number, not a partial one. -->
                <p v-if="unrated > 0" class="text-xs text-amber-600">
                    {{ unrated }}
                    {{ unrated === 1 ? 'KPI is' : 'KPIs are' }} still unrated.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="save"
                >
                    {{ form.processing ? 'Saving…' : 'Save ratings' }}
                </Button>
                <Button
                    type="button"
                    :disabled="unrated > 0 || form.isDirty"
                    :title="
                        form.isDirty
                            ? 'Save your ratings first'
                            : 'Show the employee this review'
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
                This review has been released and can no longer be changed.
                {{
                    review.is_acknowledged
                        ? `${employee.name} acknowledged it on ${review.acknowledged_at}.`
                        : `${employee.name} has not acknowledged it yet.`
                }}
            </p>
        </Card>
    </div>
</template>

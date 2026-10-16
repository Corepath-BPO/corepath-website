<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Target } from 'lucide-vue-next';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import * as kpiReviews from '@/routes/kpi-reviews';

/**
 * A score row. `rating` and `remarks` are HR's and are absent from the payload
 * entirely until the review is released — see App\Support\KpiReviewPayload.
 */
type Score = {
    id: number;
    kpi_name: string;
    kpi_target: string | null;
    kpi_weight: number;
    self_rating: number | null;
    self_remarks: string | null;
    external_score: number | null;
    external_report_name: string | null;
    external_report_url: string | null;
    rating?: number | null;
    remarks?: string | null;
};

type Review = {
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
    scores: Score[];
    overall_score?: number | null;
    overall_band?: string | null;
    overall_remarks?: string | null;
    scored_by?: string | null;
};

const props = defineProps<{
    reviews: Review[];
    awaitingSelfAssessment: number;
    awaitingAcknowledgement: number;
    ratingOptions: RatingOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const dialogOpen = ref(false);
const reading = ref<Review | null>(null);

const form = useForm<{
    self_remarks: string;
    scores: { id: number; self_rating: number | null; self_remarks: string }[];
    external_score: string;
    external_report: File | null;
}>({ self_remarks: '', scores: [], external_score: '', external_report: null });

/**
 * Two ways to submit the month: rate each KPI assigned to them, or upload an
 * external app's report covering all of them with its final score.
 */
const mode = ref<'rate' | 'report'>('rate');

/** A draft nobody has submitted yet is the only editable state. */
const isSelfAssessing = computed(
    () =>
        reading.value !== null &&
        reading.value.status === 'draft' &&
        !reading.value.is_self_assessed,
);

const open = (review: Review) => {
    reading.value = review;
    form.reset();
    form.clearErrors();
    form.scores = review.scores.map((score) => ({
        id: score.id,
        self_rating: score.self_rating,
        self_remarks: score.self_remarks ?? '',
    }));
    mode.value = 'rate';
    dialogOpen.value = true;
};

const pickReport = (event: Event) => {
    form.external_report =
        (event.target as HTMLInputElement).files?.[0] ?? null;
};

const unrated = computed(
    () => form.scores.filter((score) => score.self_rating === null).length,
);

const isComplete = computed(() =>
    mode.value === 'report'
        ? form.external_report !== null && form.external_score !== ''
        : unrated.value === 0,
);

const submitSelfAssessment = () => {
    if (reading.value === null) {
        return;
    }

    // Only the chosen path is sent. PHP cannot read a multipart PUT, so the
    // report rides a spoofed POST.
    form.transform((data) =>
        mode.value === 'report'
            ? {
                  _method: 'put',
                  self_remarks: data.self_remarks,
                  external_score: data.external_score,
                  external_report: data.external_report,
              }
            : {
                  _method: 'put',
                  self_remarks: data.self_remarks,
                  scores: data.scores,
              },
    ).post(kpiReviews.selfAssessment.url(reading.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
    });
};

const acknowledge = (review: Review) => {
    router.post(
        kpiReviews.acknowledge.url(review.id),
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
    <Head title="My KPI Reviews" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="My KPI Reviews"
            description="How you are measured each month, and how the month went. You rate your KPIs or submit your external report first; HR's ratings appear once the review is released."
        />

        <Card v-if="owed > 0" class="gap-0 border-amber-500/40 p-5">
            <p class="text-sm font-medium">
                {{ owed === 1 ? 'One review needs' : `${owed} reviews need` }}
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
            v-if="reviews.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Target class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No reviews yet</p>
            <p class="max-w-sm text-sm text-muted-foreground">
                Your monthly reviews appear here once HR opens them.
            </p>
        </div>

        <Card v-else class="gap-0 p-5">
            <ul class="divide-y divide-sidebar-border/60">
                <li v-for="review in reviews" :key="review.id">
                    <button
                        type="button"
                        class="flex w-full cursor-pointer flex-wrap items-center justify-between gap-3 py-4 text-left"
                        @click="open(review)"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium">
                                    {{ review.period_label }}
                                </p>
                                <Badge
                                    variant="secondary"
                                    :class="statusTone(review.tone)"
                                >
                                    {{ review.status_label }}
                                </Badge>
                                <Badge
                                    v-if="
                                        review.status === 'draft' &&
                                        !review.is_self_assessed
                                    "
                                    variant="secondary"
                                    class="bg-primary/10 text-primary"
                                >
                                    Rate yourself
                                </Badge>
                                <Badge
                                    v-else-if="
                                        review.status === 'released' &&
                                        !review.is_acknowledged
                                    "
                                    variant="secondary"
                                    class="bg-primary/10 text-primary"
                                >
                                    Needs your acknowledgement
                                </Badge>
                            </div>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ review.scores.length }}
                                {{
                                    review.scores.length === 1 ? 'KPI' : 'KPIs'
                                }}
                            </p>
                        </div>

                        <div class="text-right">
                            <p
                                v-if="
                                    review.overall_score !== null &&
                                    review.overall_score !== undefined
                                "
                                class="text-xl font-bold tabular-nums"
                            >
                                {{ review.overall_score.toFixed(2) }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ review.overall_band ?? 'Not yet released' }}
                            </p>
                        </div>
                    </button>
                </li>
            </ul>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent v-if="reading" class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ reading.period_label }}</DialogTitle>
                    <DialogDescription>
                        <template v-if="isSelfAssessing">
                            Rate each KPI, or upload your external report with
                            its final score. This is submitted once and cannot
                            be changed afterwards.
                        </template>
                        <template v-else-if="reading.status === 'draft'">
                            Your self-assessment is in. HR's ratings appear when
                            the review is released.
                        </template>
                        <template v-else>
                            Your review for {{ reading.period_label }}.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-5">
                    <div v-if="isSelfAssessing" class="flex gap-1">
                        <Button
                            type="button"
                            size="sm"
                            :variant="mode === 'rate' ? 'secondary' : 'ghost'"
                            @click="mode = 'rate'"
                        >
                            Rate my KPIs
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            :variant="mode === 'report' ? 'secondary' : 'ghost'"
                            @click="mode = 'report'"
                        >
                            Upload external report
                        </Button>
                    </div>

                    <div
                        v-if="isSelfAssessing && mode === 'report'"
                        class="grid gap-4 sm:grid-cols-2"
                    >
                        <div class="grid gap-2">
                            <Label for="external-report">Report (PDF)</Label>
                            <Input
                                id="external-report"
                                type="file"
                                accept="application/pdf,.pdf"
                                @change="pickReport"
                            />
                            <InputError
                                :message="form.errors.external_report"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="external-score">Final score</Label>
                            <Input
                                id="external-score"
                                v-model="form.external_score"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="e.g. 96.4"
                            />
                            <InputError :message="form.errors.external_score" />
                        </div>
                    </div>

                    <div
                        v-else-if="
                            !isSelfAssessing && reading.external_score !== null
                        "
                        class="flex items-end justify-between gap-3 rounded-lg border p-4"
                    >
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Your final score
                            </p>
                            <p class="text-2xl font-bold tabular-nums">
                                {{ reading.external_score }}
                            </p>
                        </div>
                        <a
                            v-if="reading.external_report_url"
                            :href="reading.external_report_url"
                            target="_blank"
                            rel="noopener"
                            class="truncate text-sm underline underline-offset-2"
                            >{{ reading.external_report_name }}</a
                        >
                    </div>

                    <div
                        v-for="(score, index) in reading.scores"
                        :key="score.id"
                        class="grid gap-1 border-b pb-4 last:border-b-0 last:pb-0"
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

                        <template v-if="isSelfAssessing && mode === 'rate'">
                            <Label
                                :for="`self-rating-${score.id}`"
                                class="mt-1"
                            >
                                Your rating
                            </Label>
                            <KpiRatingSelect
                                :id="`self-rating-${score.id}`"
                                v-model="form.scores[index].self_rating"
                                :options="ratingOptions"
                            />
                            <InputError
                                :message="
                                    form.errors[`scores.${index}.self_rating`]
                                "
                            />
                            <Textarea
                                v-model="form.scores[index].self_remarks"
                                rows="2"
                                placeholder="Anything you want noted (optional)"
                            />
                        </template>

                        <!-- Submitted per KPI, before reports covered the whole month. -->
                        <p
                            v-if="score.external_score !== null"
                            class="text-xs text-muted-foreground"
                        >
                            External score
                            <span class="font-semibold text-foreground">
                                {{ score.external_score }}
                            </span>
                            <template v-if="score.external_report_url">
                                ·
                                <a
                                    :href="score.external_report_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="underline underline-offset-2"
                                    >{{ score.external_report_name }}</a
                                >
                            </template>
                        </p>
                        <p
                            v-if="
                                score.self_rating !== null ||
                                (score.rating !== null &&
                                    score.rating !== undefined)
                            "
                            class="text-xs text-muted-foreground"
                        >
                            <template v-if="score.self_rating !== null">
                                You rated {{ score.self_rating }}
                            </template>
                            <template
                                v-if="
                                    score.rating !== null &&
                                    score.rating !== undefined
                                "
                            >
                                <template v-if="score.self_rating !== null">
                                    ·
                                </template>
                                HR rated
                                <span class="font-semibold text-foreground">
                                    {{ score.rating }}
                                </span>
                            </template>
                        </p>
                        <p
                            v-if="score.self_remarks"
                            class="text-sm text-muted-foreground"
                        >
                            “{{ score.self_remarks }}”
                        </p>
                        <p v-if="score.remarks" class="text-sm">
                            {{ score.remarks }}
                        </p>
                    </div>

                    <div v-if="isSelfAssessing" class="grid gap-1.5">
                        <Label for="self_remarks">
                            Anything else about the month?
                        </Label>
                        <Textarea
                            id="self_remarks"
                            v-model="form.self_remarks"
                            rows="3"
                        />
                        <InputError :message="form.errors.self_remarks" />
                    </div>

                    <div
                        v-else-if="reading.overall_remarks"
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
                        v-if="
                            reading.overall_score !== null &&
                            reading.overall_score !== undefined
                        "
                        class="flex items-end justify-between gap-3 rounded-lg border p-4"
                    >
                        <div>
                            <p class="text-xs text-muted-foreground">
                                {{ reading.period_label }} result
                            </p>
                            <p class="text-3xl font-black tabular-nums">
                                {{ reading.overall_score.toFixed(2) }}
                            </p>
                        </div>
                        <p class="text-sm font-medium">
                            {{ reading.overall_band }}
                        </p>
                    </div>
                </div>

                <DialogFooter class="gap-2 sm:justify-between">
                    <p class="text-xs text-muted-foreground">
                        <template v-if="isSelfAssessing && !isComplete">
                            <template v-if="mode === 'report'">
                                Add the report and its final score.
                            </template>
                            <template v-else>
                                {{ unrated }}
                                {{ unrated === 1 ? 'KPI' : 'KPIs' }} still to
                                rate.
                            </template>
                        </template>
                        <template v-else-if="reading.is_acknowledged">
                            Acknowledged {{ reading.acknowledged_at }}.
                        </template>
                        <template v-else-if="reading.status === 'released'">
                            Acknowledging confirms you have read this review.
                        </template>
                        <template v-else-if="reading.is_self_assessed">
                            Submitted {{ reading.self_assessed_at }}.
                        </template>
                    </p>

                    <Button
                        v-if="isSelfAssessing"
                        type="button"
                        :disabled="form.processing || !isComplete"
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

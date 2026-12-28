<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarClock, CheckCircle2, XCircle } from 'lucide-vue-next';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import * as adminAttendanceRequests from '@/routes/admin/attendance-requests';

type Punches = {
    morning_break_start: string | null;
    morning_break_end: string | null;
    afternoon_break_start: string | null;
    afternoon_break_end: string | null;
    clock_in: string | null;
    meal_break_start: string | null;
    meal_break_end: string | null;
    clock_out: string | null;
    worked_minutes: number | null;
};

type CorrectionRequest = {
    id: number;
    employeeName: string | null;
    employeeNumber: string | null;
    employeePhoto: string | null;
    workDate: string;
    hasEntry: boolean;
    /** The shift's current date, when approving would move it to workDate. */
    movesShiftFrom: string | null;
    current: Punches;
    requested: Punches;
    /** What the correction replaced. Null until it has been applied. */
    previous: Punches | null;
    createdTheShift: boolean;
    reason: string;
    status: string;
    statusLabel: string;
    reviewedBy: string | null;
    reviewedAt: string | null;
    reviewNote: string | null;
    createdAt: string | null;
};

const props = defineProps<{
    requests: { data: CorrectionRequest[] };
    filters: { status: string };
    statuses: Array<{ value: string; label: string }>;
    pendingCount: number;
}>();

const active = ref<CorrectionRequest | null>(null);
const nextStatus = ref<string>('approved');

const form = useForm({ status: 'approved', review_note: '' });

const openReview = (request: CorrectionRequest, status: string) => {
    active.value = request;
    nextStatus.value = status;
    form.status = status;
    form.review_note = '';
    form.clearErrors();
};

const submitReview = () => {
    if (!active.value) {
        return;
    }

    form.put(adminAttendanceRequests.update.url(active.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            active.value = null;
        },
    });
};

const filterBy = (status: string) => {
    router.get(
        adminAttendanceRequests.index.url(),
        { status },
        { preserveState: true, replace: true },
    );
};

const statusVariant = (status: string) =>
    status === 'approved'
        ? 'default'
        : status === 'declined'
          ? 'destructive'
          : 'secondary';

const formatDay = (iso: string) =>
    new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });

const dur = (minutes: number | null) =>
    minutes === null || minutes === undefined
        ? '—'
        : `${Math.floor(minutes / 60)}h ${minutes % 60}m`;

const punchRows = [
    { key: 'clock_in', label: 'Time In' },
    { key: 'morning_break_start', label: 'Morning Break Start' },
    { key: 'morning_break_end', label: 'Morning Break End' },
    { key: 'meal_break_start', label: 'Meal Break Start' },
    { key: 'meal_break_end', label: 'Meal Break End' },
    { key: 'afternoon_break_start', label: 'Afternoon Break Start' },
    { key: 'afternoon_break_end', label: 'Afternoon Break End' },
    { key: 'clock_out', label: 'Time Out' },
] as const;

/**
 * The column the requested times are read against: the shift as it stands
 * while nobody has ruled yet, and afterwards the punches the approval
 * replaced -- because the live shift by then reads back the approved times
 * and would compare against itself.
 */
const baseline = (request: CorrectionRequest) =>
    request.previous ?? request.current;

const baselineLabel = (request: CorrectionRequest) =>
    request.previous ? 'Was' : 'On record';

/** Only the punches the request would actually move are worth highlighting. */
const changed = (request: CorrectionRequest, key: keyof Punches) =>
    baseline(request)[key] !== request.requested[key];

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Attendance Requests',
                href: adminAttendanceRequests.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Attendance Requests" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Attendance Requests"
            description="Staff cannot edit their own attendance. Corrections are asked for here; approving one writes the times onto the shift."
        />

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="status in props.statuses"
                :key="status.value"
                :variant="
                    props.filters.status === status.value
                        ? 'default'
                        : 'outline'
                "
                size="sm"
                @click="filterBy(status.value)"
            >
                {{ status.label }}
                <Badge
                    v-if="status.value === 'pending' && props.pendingCount > 0"
                    variant="secondary"
                    class="ml-2"
                >
                    {{ props.pendingCount }}
                </Badge>
            </Button>
        </div>

        <EmptyState
            v-if="props.requests.data.length === 0"
            :icon="CalendarClock"
            title="No correction requests"
            description="When someone forgets a punch and asks for it to be fixed, the request lands here."
        />

        <Card
            v-for="request in props.requests.data"
            v-else
            :key="request.id"
            class="gap-0 overflow-hidden py-0 transition-shadow hover:shadow-md"
        >
            <CardHeader
                class="flex flex-row items-center gap-3 space-y-0 border-b bg-muted/30 px-5 py-3"
            >
                <StaffAvatar
                    :name="request.employeeName"
                    :photo="request.employeePhoto"
                />
                <div class="min-w-0 flex-1">
                    <CardTitle class="truncate text-sm font-semibold">
                        {{ request.employeeName ?? 'Unknown employee' }}
                    </CardTitle>
                    <CardDescription class="truncate text-xs">
                        {{ formatDay(request.workDate) }} &middot; requested
                        {{ request.createdAt }}
                    </CardDescription>
                </div>
                <Badge
                    :variant="statusVariant(request.status)"
                    class="shrink-0"
                >
                    {{ request.statusLabel }}
                </Badge>
            </CardHeader>

            <CardContent class="flex flex-col gap-4 px-5 py-4">
                <!--
                    The shift as it stands beside the shift as asked for. A
                    reviewer's whole question is "what would this change", and
                    the times on their own do not answer it.
                -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-md text-sm">
                        <thead>
                            <tr class="text-left text-xs text-muted-foreground">
                                <th class="pb-1 font-medium">Punch</th>
                                <th class="pb-1 font-medium">
                                    {{ baselineLabel(request) }}
                                </th>
                                <th class="pb-1 font-medium">
                                    {{
                                        request.previous
                                            ? 'Applied'
                                            : 'Requested'
                                    }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in punchRows" :key="row.key">
                                <td class="py-1 text-muted-foreground">
                                    {{ row.label }}
                                </td>
                                <td class="py-1 tabular-nums">
                                    {{ baseline(request)[row.key] ?? '—' }}
                                </td>
                                <td
                                    class="py-1 tabular-nums"
                                    :class="
                                        changed(request, row.key)
                                            ? 'font-semibold text-primary'
                                            : ''
                                    "
                                >
                                    {{ request.requested[row.key] ?? '—' }}
                                </td>
                            </tr>
                            <tr class="border-t">
                                <td class="pt-1 text-muted-foreground">
                                    Hours
                                </td>
                                <td class="pt-1 font-medium tabular-nums">
                                    {{ dur(baseline(request).worked_minutes) }}
                                </td>
                                <td class="pt-1 font-bold tabular-nums">
                                    {{ dur(request.requested.worked_minutes) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!--
                    Decided before the punches were kept: the two columns are
                    then the same times twice, and saying so is better than
                    letting them read as a before and after.
                -->
                <p
                    v-if="request.movesShiftFrom"
                    class="rounded-md bg-amber-500/10 px-3 py-2 text-xs text-amber-700 dark:text-amber-400"
                >
                    Approving moves this shift from
                    {{ formatDay(request.movesShiftFrom) }} to
                    {{ formatDay(request.workDate) }}.
                </p>
                <p
                    v-if="request.status === 'approved' && !request.previous"
                    class="text-xs text-muted-foreground"
                >
                    What this shift said before the correction was not kept.
                </p>
                <p
                    v-else-if="request.createdTheShift"
                    class="text-xs text-muted-foreground"
                >
                    No shift had been recorded for this day. This correction
                    created it.
                </p>
                <p
                    v-else-if="!request.hasEntry"
                    class="text-xs text-muted-foreground"
                >
                    No shift was recorded for this day. Approving creates one.
                </p>

                <p class="text-sm whitespace-pre-line">{{ request.reason }}</p>

                <div
                    v-if="request.reviewNote"
                    class="rounded-md border-l-2 border-primary/40 bg-muted/60 px-3 py-2 text-sm"
                >
                    <p class="text-xs text-muted-foreground">
                        <span class="font-medium text-foreground">{{
                            request.reviewedBy
                        }}</span>
                        &middot; {{ request.reviewedAt }}
                    </p>
                    <p class="mt-0.5 whitespace-pre-line">
                        {{ request.reviewNote }}
                    </p>
                </div>

                <div
                    v-if="request.status === 'pending'"
                    class="flex flex-wrap gap-2"
                >
                    <Button size="sm" @click="openReview(request, 'approved')">
                        <CheckCircle2 class="h-4 w-4" />
                        Approve &amp; apply
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        @click="openReview(request, 'declined')"
                    >
                        <XCircle class="h-4 w-4" />
                        Decline
                    </Button>
                </div>
            </CardContent>
        </Card>

        <Dialog
            :open="active !== null"
            @update:open="(open) => !open && (active = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            nextStatus === 'approved'
                                ? 'Approve and apply'
                                : 'Decline request'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            nextStatus === 'approved'
                                ? 'The requested times are written onto the shift and the hours are recalculated.'
                                : 'The shift is left exactly as it stands.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="review_note">Note for the employee</Label>
                    <Textarea
                        id="review_note"
                        v-model="form.review_note"
                        rows="3"
                        placeholder="Optional"
                    />
                    <p
                        v-if="form.errors.review_note"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.review_note }}
                    </p>
                </div>

                <DialogFooter>
                    <Button variant="ghost" @click="active = null">
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" @click="submitReview">
                        Save
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>

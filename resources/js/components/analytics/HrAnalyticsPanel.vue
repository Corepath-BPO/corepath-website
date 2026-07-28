<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import BarList from '@/components/analytics/BarList.vue';
import StatTile from '@/components/analytics/StatTile.vue';
import { Card } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import * as adminHr from '@/routes/admin/hr';

type Row = { label: string; value: number; highlighted?: boolean };

export type Analytics = {
    scope: { departmentId: number | null; departmentName: string | null };
    headline: {
        headcount: number;
        averageTenureMonths: number;
        averageTenureLabel: string;
        withHireDate: number;
    };
    byDepartment: Row[];
    demographics: {
        generation: Row[];
        gender: Row[];
        civilStatus: Row[];
        education: Row[];
    };
    tenure: Row[];
    leave: { rows: Row[]; totalDays: number };
    fileCompleteness: {
        total: number;
        submitted: number;
        withDocuments: number;
        submittedPercent: number;
        withDocumentsPercent: number;
    };
};

const props = defineProps<{
    analytics: Analytics;
    departmentOptions: { value: string; label: string }[];
}>();

/** "all" rather than an empty string: an empty Select value renders blank. */
const selected = computed({
    get: () => props.analytics.scope.departmentId?.toString() ?? 'all',
    set: (value: string) => {
        router.get(
            adminHr.dashboard().url,
            value === 'all' ? {} : { department: value },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    },
});

const scopeLabel = computed(
    () => props.analytics.scope.departmentName ?? 'All departments',
);

/**
 * Stated wherever a tenure figure appears. Averaging only the staff who have a
 * hire date on file is correct, but reads as covering everyone unless said.
 */
const tenureHint = computed(() => {
    const { withHireDate, headcount } = props.analytics.headline;

    return withHireDate === headcount
        ? `across ${headcount} staff`
        : `${withHireDate} of ${headcount} have a hire date`;
});
</script>

<template>
    <div class="flex flex-col gap-6">
        <!-- Filter row, above the charts. -->
        <div class="flex flex-wrap items-end justify-between gap-3">
            <p class="text-sm text-muted-foreground">
                Showing
                <span class="font-medium text-foreground">{{
                    scopeLabel
                }}</span>
            </p>
            <div>
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="department"
                >
                    Department
                </label>
                <Select v-model="selected">
                    <SelectTrigger id="department" class="mt-1 w-56">
                        <SelectValue placeholder="All departments" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All departments</SelectItem>
                        <SelectItem
                            v-for="option in departmentOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatTile label="Headcount" :value="analytics.headline.headcount" />
            <StatTile
                label="Average Tenure"
                :value="analytics.headline.averageTenureLabel"
                :hint="tenureHint"
            />
            <StatTile
                label="201 File Submitted"
                :value="`${analytics.fileCompleteness.submittedPercent}%`"
                :hint="`${analytics.fileCompleteness.submitted} of ${analytics.fileCompleteness.total} staff`"
            />
            <StatTile
                label="Leave Days Taken"
                :value="analytics.leave.totalDays"
                hint="approved, this year"
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Headcount by Department</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    All departments, so the filtered one can be compared against
                    the rest.
                </p>
                <BarList :rows="analytics.byDepartment" unit="staff" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Length of Service</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Staff per tenure band · {{ scopeLabel }}
                </p>
                <BarList :rows="analytics.tenure" unit="staff" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Age by Generation</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    From recorded birthdates · {{ scopeLabel }}
                </p>
                <BarList
                    :rows="analytics.demographics.generation"
                    unit="staff"
                    empty-label="No birthdates recorded yet"
                />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Educational Attainment</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Highest level per employee · {{ scopeLabel }}
                </p>
                <BarList
                    :rows="analytics.demographics.education"
                    unit="staff"
                    empty-label="No education records yet"
                />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Gender</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    {{ scopeLabel }}
                </p>
                <BarList :rows="analytics.demographics.gender" unit="staff" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Civil Status</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    {{ scopeLabel }}
                </p>
                <BarList
                    :rows="analytics.demographics.civilStatus"
                    unit="staff"
                />
            </Card>

            <Card class="gap-0 p-5 lg:col-span-2">
                <h3 class="text-sm font-semibold">Leave Utilisation</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Approved days this year, by type · {{ scopeLabel }}
                </p>
                <BarList
                    :rows="analytics.leave.rows"
                    unit="days"
                    empty-label="No approved leave this year"
                />
            </Card>
        </div>

        <!--
            Stated in the UI rather than left to be discovered: a dashboard that
            silently omits a metric someone asked for reads as broken.
        -->
        <Card class="gap-0 p-5">
            <h3 class="text-sm font-semibold">Not yet available</h3>
            <p class="mt-1 text-xs text-muted-foreground">
                These need records the system does not keep yet — regularization
                rate, promotions and transfers, performance ratings,
                disciplinary cases, resignation reasons, and salary movement.
                They are deliberately absent rather than shown as zero.
            </p>
        </Card>
    </div>
</template>

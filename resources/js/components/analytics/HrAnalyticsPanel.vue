<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarDays, FileCheck2, Timer, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import DonutChart from '@/components/analytics/DonutChart.vue';
import PayGapList from '@/components/analytics/PayGapList.vue';
import StatTile from '@/components/analytics/StatTile.vue';
import TrendAreaChart from '@/components/analytics/TrendAreaChart.vue';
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
    trends: { headcount: Row[]; leaveByMonth: Row[] };
    pay: {
        covered: number;
        total: number;
        median: number;
        byGender: (Row & { count: number })[];
        byDepartmentName: (Row & { count: number })[];
        progression: Row[];
    };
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
            <StatTile
                label="Headcount"
                :value="analytics.headline.headcount"
                :icon="Users"
                tone="sky"
            />
            <StatTile
                label="Average Tenure"
                :value="analytics.headline.averageTenureLabel"
                :hint="tenureHint"
                :icon="Timer"
                tone="emerald"
            />
            <StatTile
                label="201 File Submitted"
                :value="`${analytics.fileCompleteness.submittedPercent}%`"
                :hint="`${analytics.fileCompleteness.submitted} of ${analytics.fileCompleteness.total} staff`"
                :icon="FileCheck2"
                tone="violet"
            />
            <StatTile
                label="Leave Days Taken"
                :value="analytics.leave.totalDays"
                hint="approved, this year"
                :icon="CalendarDays"
                tone="amber"
            />
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Headcount by Department</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    All departments, so the filtered one can be compared against
                    the rest.
                </p>
                <DonutChart :rows="analytics.byDepartment" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Length of Service</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Staff per tenure band · {{ scopeLabel }}
                </p>
                <DonutChart :rows="analytics.tenure" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Age by Generation</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    From recorded birthdates · {{ scopeLabel }}
                </p>
                <DonutChart
                    :rows="analytics.demographics.generation"
                    empty-label="No birthdates recorded yet"
                />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Educational Attainment</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Highest level per employee · {{ scopeLabel }}
                </p>
                <DonutChart
                    :rows="analytics.demographics.education"
                    empty-label="No education records yet"
                />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Gender</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    {{ scopeLabel }}
                </p>
                <DonutChart :rows="analytics.demographics.gender" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Civil Status</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    {{ scopeLabel }}
                </p>
                <DonutChart :rows="analytics.demographics.civilStatus" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Leave Utilisation</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Approved days this year, by type · {{ scopeLabel }}
                </p>
                <DonutChart
                    :rows="analytics.leave.rows"
                    empty-label="No approved leave this year"
                />
            </Card>

            <!--
                Paired with the donut above: the same leave data as a share of
                the year on the left, and its shape over time on the right.
                Two columns, so twelve months still have room to breathe.
            -->
            <Card class="gap-0 p-5 md:col-span-1 xl:col-span-2">
                <h3 class="text-sm font-semibold">Leave Days by Month</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Approved days, last 12 months · {{ scopeLabel }}
                </p>
                <TrendAreaChart
                    :rows="analytics.trends.leaveByMonth"
                    series-label="Days"
                    empty-label="No approved leave in the last 12 months"
                />
            </Card>

            <!-- Wide: twelve months of x-axis are unreadable in a third of a row. -->
            <Card class="gap-0 p-5 md:col-span-2 xl:col-span-3">
                <h3 class="text-sm font-semibold">Headcount Growth</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Cumulative from hire dates, last 12 months ·
                    {{ scopeLabel }}
                </p>
                <TrendAreaChart
                    :rows="analytics.trends.headcount"
                    series-label="Staff"
                    empty-label="No hire dates recorded yet"
                    :height="300"
                />
            </Card>
        </div>

        <!--
            Pay is medians throughout. One executive salary drags an average far
            enough to reverse an apparent gap, and every figure names the group
            size because a difference between two people and three is noise.
        -->
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Median Pay by Gender</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Current salary · {{ analytics.pay.covered }} of
                    {{ analytics.pay.total }} staff on record
                </p>
                <PayGapList :rows="analytics.pay.byGender" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Median Pay by Department</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Current salary · {{ scopeLabel }}
                </p>
                <PayGapList :rows="analytics.pay.byDepartmentName" />
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Salary Progression</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Median monthly pay, last 12 months · {{ scopeLabel }}
                </p>
                <TrendAreaChart
                    :rows="analytics.pay.progression"
                    series-label="Median"
                    empty-label="No salary records yet"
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

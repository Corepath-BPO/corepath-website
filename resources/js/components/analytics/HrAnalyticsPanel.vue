<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardList,
    FileCheck2,
    Timer,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { computed } from 'vue';
import BarChart from '@/components/analytics/BarChart.vue';
import DonutChart from '@/components/analytics/DonutChart.vue';
import GroupedBarChart from '@/components/analytics/GroupedBarChart.vue';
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
        ageBands: Row[];
        gender: Row[];
        civilStatus: Row[];
        education: Row[];
    };
    tenure: Row[];
    leave: { rows: Row[]; totalDays: number };
    leaveBalance: {
        rows: Row[];
        totalBalance: number;
        averageBalance: number;
        accruedThisYear: number;
    };
    leaveStatus: { rows: Row[]; total: number };
    hiringByQuarter: {
        rows: { label: string; hired: number; left: number }[];
        undatedDepartures: number;
    };
    absences: { rows: Row[]; total: number };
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

const props = withDefaults(
    defineProps<{
        analytics: Analytics;
        departmentOptions: { value: string; label: string }[];
        /**
         * Which group of cards to render. The page splits analytics across
         * several inline tabs, and each renders one section of this panel so
         * the department filter and its scope wording stay in one place.
         */
        section?: 'workforce' | 'pay' | 'attendance' | 'leave';
    }>(),
    { section: 'workforce' },
);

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

/** The grouped chart takes neutral a/b keys, so it is not leave-specific. */
const hiringRows = computed(() =>
    props.analytics.hiringByQuarter.rows.map((row) => ({
        label: row.label,
        a: row.hired,
        b: row.left,
    })),
);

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
        <div class="flex flex-wrap items-center gap-2">
            <label
                class="text-xs font-medium text-muted-foreground"
                for="department"
            >
                Department
            </label>
            <Select v-model="selected">
                <SelectTrigger id="department" size="sm" class="w-52">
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

        <div
            v-if="section === 'workforce'"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
        >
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

        <div
            v-if="section === 'workforce'"
            class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
        >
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
                <h3 class="text-sm font-semibold">Age Distribution</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    From recorded birthdates · {{ scopeLabel }}
                </p>
                <DonutChart
                    :rows="analytics.demographics.ageBands"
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

            <Card class="gap-0 p-5 md:col-span-2 xl:col-span-3">
                <h3 class="text-sm font-semibold">
                    Hired vs Resigned by Quarter
                </h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Joiners and departures per quarter, last 8 quarters ·
                    {{ scopeLabel }}
                </p>
                <GroupedBarChart
                    :rows="hiringRows"
                    series-a-label="Hired"
                    series-b-label="Resigned"
                    empty-label="No hires or departures recorded yet"
                    :height="240"
                />
                <!--
                    Said out loud rather than left to look like zero: staff
                    marked inactive before departures were dated have no
                    quarter to sit in.
                -->
                <p
                    v-if="analytics.hiringByQuarter.undatedDepartures > 0"
                    class="mt-4 text-xs text-muted-foreground"
                >
                    {{ analytics.hiringByQuarter.undatedDepartures }} former
                    {{
                        analytics.hiringByQuarter.undatedDepartures === 1
                            ? 'employee has'
                            : 'employees have'
                    }}
                    no recorded leaving date and
                    {{
                        analytics.hiringByQuarter.undatedDepartures === 1
                            ? 'is'
                            : 'are'
                    }}
                    not charted. Departures are dated from the point a staff
                    member's status is changed away from Active.
                </p>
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

        <!-- ATTENDANCE -->
        <div v-if="section === 'attendance'" class="grid gap-4">
            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Absences by Month</h3>
                <p class="mb-4 text-xs text-muted-foreground">
                    Working days with no punch and no approved leave, last 12
                    months · {{ scopeLabel }}
                </p>
                <BarChart
                    :rows="analytics.absences.rows"
                    series-label="Absences"
                    empty-label="No absences recorded in the last 12 months"
                    :height="280"
                />
                <p class="mt-4 text-xs text-muted-foreground">
                    There is no roster in the system, so a working day is taken
                    to be Monday to Friday excluding holidays. Days before an
                    employee's hire date are not counted, and approved leave
                    never counts as an absence.
                </p>
            </Card>

            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">Not yet available</h3>
                <p class="mt-1 text-xs text-muted-foreground">
                    Lateness needs a shift schedule to be measured against, and
                    nothing in the system defines when a shift is meant to start
                    — every shift is unscheduled. Undertime and overtime have
                    the same gap. They are absent rather than shown against a
                    guessed start time.
                </p>
            </Card>
        </div>

        <!-- LEAVE -->
        <div v-if="section === 'leave'" class="flex flex-col gap-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatTile
                    label="Leave Days Taken"
                    :value="analytics.leave.totalDays"
                    hint="approved, this year"
                    :icon="CalendarDays"
                    tone="amber"
                />
                <StatTile
                    label="Requests This Year"
                    :value="analytics.leaveStatus.total"
                    hint="all outcomes"
                    :icon="ClipboardList"
                    tone="violet"
                />
                <StatTile
                    label="Credits Remaining"
                    :value="analytics.leaveBalance.totalBalance"
                    :hint="`${analytics.leaveBalance.averageBalance} days per employee on average`"
                    :icon="Wallet"
                    tone="emerald"
                />
                <StatTile
                    label="Accrued This Year"
                    :value="analytics.leaveBalance.accruedThisYear"
                    hint="days earned across all staff"
                    :icon="Timer"
                    tone="sky"
                />
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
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

                <Card class="gap-0 p-5">
                    <h3 class="text-sm font-semibold">Request Outcomes</h3>
                    <p class="mb-4 text-xs text-muted-foreground">
                        Requests this year, by decision · {{ scopeLabel }}
                    </p>
                    <DonutChart
                        :rows="analytics.leaveStatus.rows"
                        empty-label="No leave requests this year"
                    />
                </Card>

                <Card class="gap-0 p-5">
                    <h3 class="text-sm font-semibold">Leave Balances</h3>
                    <p class="mb-4 text-xs text-muted-foreground">
                        Staff per remaining-credit band · {{ scopeLabel }}
                    </p>
                    <DonutChart
                        :rows="analytics.leaveBalance.rows"
                        empty-label="No staff on record"
                    />
                </Card>

                <Card class="gap-0 p-5 md:col-span-2 xl:col-span-3">
                    <h3 class="text-sm font-semibold">Leave Days by Month</h3>
                    <p class="mb-4 text-xs text-muted-foreground">
                        Approved days, last 12 months · {{ scopeLabel }}
                    </p>
                    <TrendAreaChart
                        :rows="analytics.trends.leaveByMonth"
                        series-label="Days"
                        empty-label="No approved leave in the last 12 months"
                        :height="280"
                    />
                </Card>
            </div>
        </div>

        <!--
            Pay is medians throughout. One executive salary drags an average far
            enough to reverse an apparent gap, and every figure names the group
            size because a difference between two people and three is noise.
        -->
        <div
            v-if="section === 'pay'"
            class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
        >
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
        <Card v-if="section === 'workforce'" class="gap-0 p-5">
            <h3 class="text-sm font-semibold">Not yet available</h3>
            <p class="mt-1 text-xs text-muted-foreground">
                These need records the system does not keep yet — regularization
                rate, promotions and transfers, performance ratings,
                disciplinary cases, and resignation reasons. They are
                deliberately absent rather than shown as zero.
            </p>
        </Card>
    </div>
</template>

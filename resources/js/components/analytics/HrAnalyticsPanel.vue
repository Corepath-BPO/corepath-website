<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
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
import ChartCard from '@/components/analytics/ChartCard.vue';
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
import * as adminAttendance from '@/routes/admin/attendance';
import * as adminHr from '@/routes/admin/hr';
import * as adminShifts from '@/routes/admin/shifts';

/**
 * Every row carries the key its slice is known by, so a chart can link to the
 * exact records behind it without the label having to survive a round trip.
 */
type Row = {
    key: string;
    label: string;
    value: number;
    highlighted?: boolean;
};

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
        rows: { key: string; label: string; hired: number; left: number }[];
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

/**
 * The page listing the records behind one figure.
 *
 * The department filter travels with the link so a slice opens the same
 * population it was drawn from. `scoped: false` is for the department chart
 * alone, which plots every department whatever the dashboard is filtered to —
 * there the department is the slice, not the scope.
 */
const breakdown = (metric: string, bucket?: string, scoped = true): string =>
    adminHr.breakdown(metric, {
        query: {
            ...(bucket === undefined ? {} : { bucket }),
            ...(scoped && props.analytics.scope.departmentId !== null
                ? { department: String(props.analytics.scope.departmentId) }
                : {}),
        },
    }).url;

/** Chart rows with each slice pointing at its own records. */
const linked = <T extends { key: string }>(
    rows: T[],
    metric: string,
    scoped = true,
): (T & { href: string })[] =>
    rows.map((row) => ({ ...row, href: breakdown(metric, row.key, scoped) }));

/** The grouped chart takes neutral a/b keys, so it is not leave-specific. */
const hiringRows = computed(() =>
    props.analytics.hiringByQuarter.rows.map((row) => ({
        label: row.label,
        a: row.hired,
        b: row.left,
        href: breakdown('hiring', row.key),
    })),
);

const open = (row: { href?: string | null }): void => {
    if (row.href) {
        router.visit(row.href);
    }
};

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
            <ChartCard
                title="Headcount by Department"
                hint="All departments, so the filtered one can be compared against the rest."
                :href="breakdown('department', undefined, false)"
            >
                <DonutChart
                    :rows="linked(analytics.byDepartment, 'department', false)"
                />
            </ChartCard>

            <ChartCard
                title="Length of Service"
                :hint="`Staff per tenure band · ${scopeLabel}`"
                :href="breakdown('tenure')"
            >
                <DonutChart :rows="linked(analytics.tenure, 'tenure')" />
            </ChartCard>

            <ChartCard
                title="Age Distribution"
                :hint="`From recorded birthdates · ${scopeLabel}`"
                :href="breakdown('age')"
            >
                <DonutChart
                    :rows="linked(analytics.demographics.ageBands, 'age')"
                    empty-label="No birthdates recorded yet"
                />
            </ChartCard>

            <ChartCard
                title="Educational Attainment"
                :hint="`Highest level per employee · ${scopeLabel}`"
                :href="breakdown('education')"
            >
                <DonutChart
                    :rows="
                        linked(analytics.demographics.education, 'education')
                    "
                    empty-label="No education records yet"
                />
            </ChartCard>

            <ChartCard
                title="Gender"
                :hint="scopeLabel"
                :href="breakdown('gender')"
            >
                <DonutChart
                    :rows="linked(analytics.demographics.gender, 'gender')"
                />
            </ChartCard>

            <ChartCard
                title="Civil Status"
                :hint="scopeLabel"
                :href="breakdown('civil-status')"
            >
                <DonutChart
                    :rows="
                        linked(
                            analytics.demographics.civilStatus,
                            'civil-status',
                        )
                    "
                />
            </ChartCard>

            <ChartCard
                class="md:col-span-2 xl:col-span-3"
                title="Hired vs Departed by Quarter"
                :hint="`Joiners and departures per quarter, last 8 quarters · ${scopeLabel}`"
                :href="breakdown('hiring')"
            >
                <GroupedBarChart
                    :rows="hiringRows"
                    series-a-label="Hired"
                    series-b-label="Departed"
                    empty-label="No hires or departures recorded yet"
                    :height="240"
                    @select="open"
                />

                <template #footnote>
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
                        not charted. Set their last day of employment on the
                        staff record to place
                        {{
                            analytics.hiringByQuarter.undatedDepartures === 1
                                ? 'them'
                                : 'each of them'
                        }}
                        in a quarter.
                    </p>
                </template>
            </ChartCard>

            <!-- Wide: twelve months of x-axis are unreadable in a third of a row. -->
            <ChartCard
                class="md:col-span-2 xl:col-span-3"
                title="Headcount Growth"
                :hint="`Cumulative from hire dates, last 12 months · ${scopeLabel}`"
                :href="breakdown('headcount')"
            >
                <TrendAreaChart
                    :rows="analytics.trends.headcount"
                    series-label="Staff"
                    empty-label="No hire dates recorded yet"
                    :height="300"
                />
            </ChartCard>
        </div>

        <!-- ATTENDANCE -->
        <div v-if="section === 'attendance'" class="grid gap-4">
            <ChartCard
                title="Absences by Month"
                :hint="`Working days with no punch and no approved leave, last 12 months · ${scopeLabel}`"
                :href="breakdown('absences')"
            >
                <BarChart
                    :rows="linked(analytics.absences.rows, 'absences')"
                    series-label="Absences"
                    empty-label="No absences recorded in the last 12 months"
                    :height="280"
                    @select="open"
                />

                <template #footnote>
                    <p class="mt-4 text-xs text-muted-foreground">
                        There is no roster in the system, so a working day is
                        taken to be Monday to Friday excluding holidays. Days
                        before an employee's hire date are not counted, and
                        approved leave never counts as an absence.
                    </p>
                </template>
            </ChartCard>

            <!--
                Lateness, over-break and undertime are now measured, but per
                shift rather than as a chart: the figure HR acts on is one
                person on one day, and a monthly total says nothing about who.
                Pointed at rather than duplicated here.
            -->
            <Card class="gap-0 p-5">
                <h3 class="text-sm font-semibold">
                    Lateness, over-break and undertime
                </h3>
                <p class="mt-1 text-xs text-muted-foreground">
                    Measured against each employee's assigned shift, and
                    reported per person on the
                    <Link
                        :href="adminAttendance.report()"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                        >attendance report</Link
                    >. A day with no shift assigned is reported as unscheduled
                    rather than as worked perfectly — assign shifts under
                    <Link
                        :href="adminShifts.index()"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                        >Shifts</Link
                    >.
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
                <ChartCard
                    title="Leave Utilisation"
                    :hint="`Approved days this year, by type · ${scopeLabel}`"
                    :href="breakdown('leave-type')"
                >
                    <DonutChart
                        :rows="linked(analytics.leave.rows, 'leave-type')"
                        empty-label="No approved leave this year"
                    />
                </ChartCard>

                <ChartCard
                    title="Request Outcomes"
                    :hint="`Requests this year, by decision · ${scopeLabel}`"
                    :href="breakdown('leave-outcome')"
                >
                    <DonutChart
                        :rows="
                            linked(analytics.leaveStatus.rows, 'leave-outcome')
                        "
                        empty-label="No leave requests this year"
                    />
                </ChartCard>

                <ChartCard
                    title="Leave Balances"
                    :hint="`Staff per remaining-credit band · ${scopeLabel}`"
                    :href="breakdown('leave-balance')"
                >
                    <DonutChart
                        :rows="
                            linked(analytics.leaveBalance.rows, 'leave-balance')
                        "
                        empty-label="No staff on record"
                    />
                </ChartCard>

                <ChartCard
                    class="md:col-span-2 xl:col-span-3"
                    title="Leave Days by Month"
                    :hint="`Approved days, last 12 months · ${scopeLabel}`"
                    :href="breakdown('leave-month')"
                >
                    <TrendAreaChart
                        :rows="analytics.trends.leaveByMonth"
                        series-label="Days"
                        empty-label="No approved leave in the last 12 months"
                        :height="280"
                    />
                </ChartCard>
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
            <ChartCard
                title="Median Pay by Gender"
                :hint="`Current salary · ${analytics.pay.covered} of ${analytics.pay.total} staff on record`"
                :href="breakdown('pay-gender')"
            >
                <PayGapList
                    :rows="linked(analytics.pay.byGender, 'pay-gender')"
                />
            </ChartCard>

            <ChartCard
                title="Median Pay by Department"
                :hint="`Current salary · ${scopeLabel}`"
                :href="breakdown('pay-department')"
            >
                <PayGapList
                    :rows="
                        linked(analytics.pay.byDepartmentName, 'pay-department')
                    "
                />
            </ChartCard>

            <ChartCard
                title="Salary Progression"
                :hint="`Median monthly pay, last 12 months · ${scopeLabel}`"
                :href="breakdown('pay-month')"
            >
                <TrendAreaChart
                    :rows="analytics.pay.progression"
                    series-label="Median"
                    empty-label="No salary records yet"
                />
            </ChartCard>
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

<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ChevronDown, FileDown } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import * as adminAttendance from '@/routes/admin/attendance';
import * as attendanceReport from '@/routes/admin/attendance/report';

/** One worked stretch. A shift with a meal break yields two. */
type Punch = {
    punch_in: string;
    punch_out: string;
    type: string;
    duration: string;
    hours: string;
    clock: string;
};

type Row = {
    employee_name: string;
    employee_number: string | null;
    days_present: number;
    total_minutes: number;
    avg_minutes: number;
    punches: Punch[];
    punch_totals: { duration: string; hours: string };
};

const props = defineProps<{
    from: string;
    to: string;
    rows: Row[];
    totals: { employees: number; days_present: number; total_minutes: number };
}>();

const from = ref(props.from);
const to = ref(props.to);

// Which employees have their punch detail open. Keyed by the same string the
// row is keyed by, so it survives a re-render after a date change.
const expanded = ref<Set<string>>(new Set());

const rowKey = (row: Row): string =>
    `${row.employee_name}-${row.employee_number ?? ''}`;

const toggle = (row: Row): void => {
    const next = new Set(expanded.value);
    const key = rowKey(row);

    if (next.has(key)) {
        next.delete(key);
    } else {
        next.add(key);
    }

    expanded.value = next;
};

watch([from, to], ([newFrom, newTo]) => {
    if (newFrom && newTo) {
        router.get(
            adminAttendance.report().url,
            { from: newFrom, to: newTo },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
});

const fmt = (minutes: number) =>
    `${Math.floor(minutes / 60)}h ${minutes % 60}m`;

const pdfUrl = () =>
    attendanceReport.pdf({ query: { from: from.value, to: to.value } }).url;

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Attendance', href: adminAttendance.index() },
            { title: 'Report', href: adminAttendance.report() },
        ],
    },
});
</script>

<template>
    <Head title="Attendance Report" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Attendance Report"
            description="Per-employee summary of days present and hours worked."
        />

        <div class="flex flex-wrap items-end justify-end gap-2">
            <div>
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="from"
                >
                    From
                </label>
                <Input id="from" v-model="from" type="date" class="mt-1" />
            </div>
            <div>
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="to"
                >
                    To
                </label>
                <Input id="to" v-model="to" type="date" class="mt-1" />
            </div>
            <a
                :href="pdfUrl()"
                target="_blank"
                rel="noopener"
                class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground transition hover:bg-primary/90"
            >
                <FileDown class="h-4 w-4" />
                Download PDF
            </a>
        </div>

        <!-- Summary tiles -->
        <div class="grid gap-4 sm:grid-cols-3">
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Employees
                </p>
                <p class="mt-2 text-3xl font-black">{{ totals.employees }}</p>
            </Card>
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Total Days Present
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ totals.days_present }}
                </p>
            </Card>
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Total Hours
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ fmt(totals.total_minutes) }}
                </p>
            </Card>
        </div>

        <Card class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">
                            Employee
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Emp. #
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Days Present
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Total Hours
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Avg / Day
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr v-if="rows.length === 0">
                        <td
                            colspan="5"
                            class="px-5 py-10 text-center text-sm text-muted-foreground"
                        >
                            No attendance records for this period.
                        </td>
                    </tr>
                    <template v-for="row in rows" :key="rowKey(row)">
                        <tr
                            class="cursor-pointer hover:bg-muted/20"
                            @click="toggle(row)"
                        >
                            <td class="px-5 py-3 font-medium">
                                <span class="flex items-center gap-2">
                                    <ChevronDown
                                        class="h-4 w-4 shrink-0 text-muted-foreground transition"
                                        :class="
                                            expanded.has(rowKey(row))
                                                ? 'rotate-180'
                                                : ''
                                        "
                                    />
                                    {{ row.employee_name }}
                                </span>
                            </td>
                            <td
                                class="px-5 py-3 font-mono text-xs text-muted-foreground"
                            >
                                {{ row.employee_number ?? '—' }}
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums">
                                {{ row.days_present }}
                            </td>
                            <td
                                class="px-5 py-3 text-right font-medium tabular-nums"
                            >
                                {{ fmt(row.total_minutes) }}
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums">
                                {{ fmt(row.avg_minutes) }}
                            </td>
                        </tr>

                        <!-- Punch detail: one row per worked stretch. -->
                        <tr v-if="expanded.has(rowKey(row))">
                            <td colspan="5" class="bg-muted/20 px-5 py-4">
                                <p
                                    v-if="row.punches.length === 0"
                                    class="text-sm text-muted-foreground"
                                >
                                    No completed punches in this period.
                                </p>
                                <table v-else class="w-full text-xs">
                                    <thead
                                        class="text-muted-foreground uppercase"
                                    >
                                        <tr>
                                            <th
                                                class="py-2 pr-4 text-left font-semibold"
                                            >
                                                Punch In
                                            </th>
                                            <th
                                                class="py-2 pr-4 text-left font-semibold"
                                            >
                                                Punch Out
                                            </th>
                                            <th
                                                class="py-2 pr-4 text-left font-semibold"
                                            >
                                                Punch Out Type
                                            </th>
                                            <th
                                                class="py-2 pr-4 text-right font-semibold"
                                            >
                                                Punch Duration
                                            </th>
                                            <th
                                                class="py-2 pr-4 text-right font-semibold"
                                            >
                                                Hour Duration
                                            </th>
                                            <th
                                                class="py-2 text-left font-semibold"
                                            >
                                                Punch Clock
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="divide-y divide-sidebar-border/40"
                                    >
                                        <tr
                                            v-for="(punch, i) in row.punches"
                                            :key="i"
                                        >
                                            <td
                                                class="py-2 pr-4 whitespace-nowrap tabular-nums"
                                            >
                                                {{ punch.punch_in }}
                                            </td>
                                            <td
                                                class="py-2 pr-4 whitespace-nowrap tabular-nums"
                                            >
                                                {{ punch.punch_out }}
                                            </td>
                                            <td class="py-2 pr-4">
                                                {{ punch.type }}
                                            </td>
                                            <td
                                                class="py-2 pr-4 text-right tabular-nums"
                                            >
                                                {{ punch.duration }}
                                            </td>
                                            <td
                                                class="py-2 pr-4 text-right tabular-nums"
                                            >
                                                {{ punch.hours }}
                                            </td>
                                            <td
                                                class="py-2 text-muted-foreground"
                                            >
                                                {{ punch.clock }}
                                            </td>
                                        </tr>
                                        <tr class="font-semibold">
                                            <td colspan="3" class="py-2">
                                                Employee Totals
                                            </td>
                                            <td
                                                class="py-2 pr-4 text-right tabular-nums"
                                            >
                                                {{ row.punch_totals.duration }}
                                            </td>
                                            <td
                                                class="py-2 pr-4 text-right tabular-nums"
                                            >
                                                {{ row.punch_totals.hours }}
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </Card>
    </div>
</template>

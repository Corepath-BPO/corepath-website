<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { FileDown } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { dashboard } from '@/routes';
import * as adminAttendance from '@/routes/admin/attendance';
import * as attendanceReport from '@/routes/admin/attendance/report';

type Row = {
    employee_name: string;
    employee_number: string | null;
    days_present: number;
    total_minutes: number;
    avg_minutes: number;
};

const props = defineProps<{
    from: string;
    to: string;
    rows: Row[];
    totals: { employees: number; days_present: number; total_minutes: number };
}>();

const from = ref(props.from);
const to = ref(props.to);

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
                <input
                    id="from"
                    v-model="from"
                    type="date"
                    class="mt-1 flex h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                />
            </div>
            <div>
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="to"
                >
                    To
                </label>
                <input
                    id="to"
                    v-model="to"
                    type="date"
                    class="mt-1 flex h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                />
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
            <div
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Employees
                </p>
                <p class="mt-2 text-3xl font-black">{{ totals.employees }}</p>
            </div>
            <div
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Total Days Present
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ totals.days_present }}
                </p>
            </div>
            <div
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Total Hours
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ fmt(totals.total_minutes) }}
                </p>
            </div>
        </div>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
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
                    <tr
                        v-for="row in rows"
                        :key="row.employee_name + row.employee_number"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3 font-medium">
                            {{ row.employee_name }}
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
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    FileBarChart,
    Pencil,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import AttendanceDayDetail from '@/components/AttendanceDayDetail.vue';
import ScheduleVariance from '@/components/attendance/ScheduleVariance.vue';
import type { Schedule } from '@/components/attendance/ScheduleVariance.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminAttendance from '@/routes/admin/attendance';

const { confirm } = useConfirm();

type Detail = {
    work_date: string;
    worked_seconds: number | null;
    shift_seconds: number | null;
    break_seconds: number;
    meal_breaks: number;
    rest_breaks: number;
    punch_integrity: number;
    geo_integrity: number | null;
    punches: { label: string; date: string; at: string }[];
};

type Entry = {
    /**
     * Null on a day with no shift assigned, and on the extra shifts of a day
     * that already has one -- a call-back-in is not a second late arrival.
     */
    schedule: Schedule | null;
    id: number;
    employee_name: string;
    employee_number: string | null;
    work_date: string;
    clock_in_at: string | null;
    meal_break_start_at: string | null;
    meal_break_end_at: string | null;
    clock_out_at: string | null;
    worked_minutes: number | null;
    status: string;
    clock_in_time: string | null;
    meal_break_start_time: string | null;
    meal_break_end_time: string | null;
    clock_out_time: string | null;
    detail: Detail;
};

const props = defineProps<{
    date: string;
    /** Shifts still running, pinned above the list on every page. */
    open: Entry[];
    entries: Entry[];
    /** Cursor URLs; null when there is nothing further in that direction. */
    cursors: { next: string | null; prev: string | null };
}>();

/** Open shifts first, then the settled ones for this page. */
const rows = computed(() => [...props.open, ...props.entries]);

const selectedDate = ref(props.date);

/** Follow a cursor URL, keeping the date filter that is already in it. */
const go = (url: string | null): void => {
    if (url) {
        router.get(url, {}, { preserveState: true, preserveScroll: true });
    }
};

watch(selectedDate, (value) => {
    if (value === props.date) {
        return;
    }

    router.get(adminAttendance.index().url, value ? { date: value } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
});

const expanded = ref<Set<number>>(new Set());

const toggle = (id: number) => {
    const next = new Set(expanded.value);

    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }

    expanded.value = next;
};

// --- Edit modal ---
const editing = ref<Entry | null>(null);
const editForm = useForm({
    clock_in: '',
    meal_break_start: '',
    meal_break_end: '',
    clock_out: '',
});

const openEdit = (entry: Entry) => {
    editing.value = entry;
    editForm.clock_in = entry.clock_in_time ?? '';
    editForm.meal_break_start = entry.meal_break_start_time ?? '';
    editForm.meal_break_end = entry.meal_break_end_time ?? '';
    editForm.clock_out = entry.clock_out_time ?? '';
};

const closeEdit = () => {
    editing.value = null;
    editForm.reset();
};

const submitEdit = () => {
    if (!editing.value) {
        return;
    }

    editForm.put(adminAttendance.update(editing.value.id).url, {
        preserveScroll: true,
        onSuccess: () => closeEdit(),
    });
};

const resetEntry = async (entry: Entry) => {
    const ok = await confirm({
        title: 'Reset attendance?',
        message: `This permanently deletes ${entry.employee_name}'s record for this day.`,
        confirmLabel: 'Reset',
    });

    if (!ok) {
        return;
    }

    router.delete(adminAttendance.destroy(entry.id).url, {
        preserveScroll: true,
    });
};

const formatHours = (minutes: number | null) => {
    if (!minutes) {
        return '—';
    }

    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    return `${h}h ${m}m`;
};

const statusTone = (status: string) => {
    switch (status) {
        case 'working':
            return 'bg-emerald-500/10 text-emerald-600';
        case 'on_break':
            return 'bg-amber-500/10 text-amber-600';
        case 'completed':
            return 'bg-sky-500/10 text-sky-600';
        default:
            return 'bg-muted text-muted-foreground';
    }
};

const statusLabel = (status: string) =>
    ({
        working: 'Working',
        on_break: 'On break',
        completed: 'Completed',
        not_started: 'Not started',
    })[status] ?? status;

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Attendance', href: adminAttendance.index() },
        ],
    },
});
</script>

<template>
    <Head title="Attendance" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Attendance"
            description="Daily time-clock records across the team. Click a row for the full day detail."
        />

        <div class="flex items-end justify-end gap-2">
            <div>
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="date"
                >
                    Date
                </label>
                <Input
                    id="date"
                    v-model="selectedDate"
                    type="date"
                    class="mt-1 w-auto"
                />
            </div>
            <Button as-child variant="outline">
                <Link :href="adminAttendance.report().url">
                    <FileBarChart class="h-4 w-4" />
                    View Report
                </Link>
            </Button>
        </div>

        <EmptyState
            v-if="rows.length === 0"
            :icon="Clock"
            :title="
                selectedDate
                    ? 'No time records for this date'
                    : 'No time records yet'
            "
        />

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">
                            Employee
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">In</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Break Out
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Break In
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">Out</th>
                        <th class="px-5 py-3 text-left font-semibold">Hours</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Against Schedule
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Status
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <template v-for="entry in rows" :key="entry.id">
                        <tr class="hover:bg-muted/20">
                            <td class="px-5 py-3">
                                <button
                                    type="button"
                                    class="flex items-center gap-2 text-left"
                                    @click="toggle(entry.id)"
                                >
                                    <ChevronDown
                                        class="h-4 w-4 shrink-0 text-muted-foreground transition"
                                        :class="
                                            expanded.has(entry.id)
                                                ? 'rotate-180'
                                                : ''
                                        "
                                    />
                                    <span>
                                        <span class="font-medium">{{
                                            entry.employee_name
                                        }}</span>
                                        <span
                                            v-if="entry.employee_number"
                                            class="block font-mono text-xs text-muted-foreground"
                                        >
                                            {{ entry.employee_number }}
                                        </span>
                                    </span>
                                </button>
                            </td>
                            <td class="px-5 py-3">
                                {{ entry.clock_in_at ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                {{ entry.meal_break_start_at ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                {{ entry.meal_break_end_at ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                {{ entry.clock_out_at ?? '—' }}
                            </td>
                            <td class="px-5 py-3 font-medium tabular-nums">
                                {{ formatHours(entry.worked_minutes) }}
                            </td>
                            <td class="px-5 py-3">
                                <ScheduleVariance :schedule="entry.schedule" />
                            </td>
                            <td class="px-5 py-3">
                                <Badge
                                    variant="secondary"
                                    :class="statusTone(entry.status)"
                                >
                                    {{ statusLabel(entry.status) }}
                                </Badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openEdit(entry)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        @click="resetEntry(entry)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="expanded.has(entry.id)">
                            <td colspan="8" class="bg-muted/10 px-5 py-4">
                                <AttendanceDayDetail :day="entry.detail" />
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </Card>

        <!--
            Cursor paging: no page numbers, because a cursor has no notion of
            how many pages there are and counting them would cost the scan the
            cursor exists to avoid.
        -->
        <div
            v-if="cursors.next || cursors.prev"
            class="flex items-center justify-end gap-2"
        >
            <Button
                variant="outline"
                size="sm"
                :disabled="!cursors.prev"
                @click="go(cursors.prev)"
            >
                <ChevronLeft class="h-4 w-4" />
                Newer
            </Button>
            <Button
                variant="outline"
                size="sm"
                :disabled="!cursors.next"
                @click="go(cursors.next)"
            >
                Older
                <ChevronRight class="h-4 w-4" />
            </Button>
        </div>

        <!-- Edit modal -->
        <Dialog
            :open="editing !== null"
            @update:open="(v) => (v ? null : closeEdit())"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Edit Attendance</DialogTitle>
                    <DialogDescription v-if="editing">
                        {{ editing.employee_name }} · {{ editing.work_date }}.
                        Leave a field blank to clear it.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium" for="clock_in">
                            Clock In
                        </label>
                        <Input
                            id="clock_in"
                            v-model="editForm.clock_in"
                            type="time"
                            class="mt-2"
                        />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="clock_out">
                            Clock Out
                        </label>
                        <Input
                            id="clock_out"
                            v-model="editForm.clock_out"
                            type="time"
                            class="mt-2"
                        />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="break_start">
                            Break Out
                        </label>
                        <Input
                            id="break_start"
                            v-model="editForm.meal_break_start"
                            type="time"
                            class="mt-2"
                        />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="break_end">
                            Break In
                        </label>
                        <Input
                            id="break_end"
                            v-model="editForm.meal_break_end"
                            type="time"
                            class="mt-2"
                        />
                    </div>
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="closeEdit">
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        :disabled="editForm.processing"
                        @click="submitEdit"
                    >
                        {{ editForm.processing ? 'Saving...' : 'Save' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>

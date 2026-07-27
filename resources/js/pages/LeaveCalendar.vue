<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CalendarPlus, ChevronLeft, ChevronRight, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard, leaveCalendar } from '@/routes';
import { store as storeLeave } from '@/routes/leaves';

type LeaveEvent = {
    id: number;
    employee_name: string;
    leave_type_label: string;
    start_date: string;
    end_date: string;
    status: string;
    status_label: string;
    is_own: boolean;
};

type Holiday = { date: string; name: string; country: string };

const props = defineProps<{
    month: string;
    monthLabel: string;
    prevMonth: string;
    nextMonth: string;
    events: LeaveEvent[];
    holidays: Holiday[];
    leaveTypes: { value: string; label: string }[];
    leaveBalance: number | null;
}>();

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const todayIso = new Date().toLocaleDateString('en-CA');

const cells = computed(() => {
    const start = new Date(props.month + 'T00:00:00');
    const year = start.getFullYear();
    const monthIndex = start.getMonth();
    const firstWeekday = start.getDay();
    const daysInMonth = new Date(year, monthIndex + 1, 0).getDate();

    const result: { date: string | null }[] = [];

    for (let i = 0; i < firstWeekday; i++) {
        result.push({ date: null });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const mm = String(monthIndex + 1).padStart(2, '0');
        const dd = String(day).padStart(2, '0');
        result.push({ date: `${year}-${mm}-${dd}` });
    }

    while (result.length % 7 !== 0) {
        result.push({ date: null });
    }

    return result;
});

const eventsForDay = (date: string) =>
    props.events.filter((e) => e.start_date <= date && date <= e.end_date);

const holidaysForDay = (date: string) =>
    props.holidays.filter((h) => h.date === date);

const dayNumber = (date: string) => Number(date.slice(8, 10));

// --- Apply-for-leave dialog (click a day) ---
const applyDialogOpen = ref(false);

const form = useForm({
    leave_type: 'vacation',
    leave_type_other: '',
    start_date: '',
    end_date: '',
    reason: '',
    work_covered_by: '',
});

const prettyDate = (iso: string) =>
    new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });

const isFuture = (date: string) => date >= todayIso;

const totalDays = computed(() => {
    if (!form.start_date || !form.end_date) {
        return 0;
    }

    const start = new Date(form.start_date + 'T00:00:00');
    const end = new Date(form.end_date + 'T00:00:00');

    if (end < start) {
        return 0;
    }

    return Math.round((end.getTime() - start.getTime()) / 86400000) + 1;
});

const availableCredits = computed(() => props.leaveBalance ?? 0);

const creditShortfall = computed(() =>
    Math.max(0, totalDays.value - availableCredits.value),
);

const openApplyDialog = (date: string) => {
    if (!isFuture(date)) {
        return;
    }

    form.reset();
    form.clearErrors();
    form.leave_type = 'vacation';
    form.start_date = date;
    form.end_date = date;
    applyDialogOpen.value = true;
};

const submitLeave = () => {
    form.post(storeLeave().url, {
        preserveScroll: true,
        onSuccess: () => {
            applyDialogOpen.value = false;
        },
    });
};

const chipTone = (event: LeaveEvent) => {
    if (event.status === 'approved') {
        return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400';
    }

    if (event.status === 'rejected') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/15 text-amber-700 dark:text-amber-400';
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Calendar', href: leaveCalendar() },
        ],
    },
});
</script>

<template>
    <Head title="Calendar" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Calendar"
            description="Who's out and when, across the team."
        >
            <template #actions>
                <Link
                    :href="leaveCalendar({ query: { month: prevMonth } }).url"
                    class="grid h-9 w-9 place-items-center rounded-md bg-white/15 text-white transition hover:bg-white/25"
                    preserve-scroll
                >
                    <ChevronLeft class="h-4 w-4" />
                </Link>
                <span class="min-w-40 text-center text-sm font-semibold">
                    {{ monthLabel }}
                </span>
                <Link
                    :href="leaveCalendar({ query: { month: nextMonth } }).url"
                    class="grid h-9 w-9 place-items-center rounded-md bg-white/15 text-white transition hover:bg-white/25"
                    preserve-scroll
                >
                    <ChevronRight class="h-4 w-4" />
                </Link>
            </template>
        </PageHeader>

        <div
            class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <div
                class="grid grid-cols-7 border-b border-sidebar-border/60 bg-muted/30 text-center text-xs font-semibold text-muted-foreground"
            >
                <div v-for="day in weekdays" :key="day" class="py-2">
                    {{ day }}
                </div>
            </div>

            <div class="grid grid-cols-7">
                <div
                    v-for="(cell, index) in cells"
                    :key="index"
                    class="group min-h-28 border-r border-b border-sidebar-border/40 p-1.5 last:border-r-0"
                    :class="
                        cell.date === null
                            ? 'bg-muted/20'
                            : isFuture(cell.date)
                              ? 'cursor-pointer transition hover:bg-muted/30'
                              : ''
                    "
                    @click="
                        cell.date &&
                        isFuture(cell.date) &&
                        openApplyDialog(cell.date)
                    "
                >
                    <template v-if="cell.date">
                        <div class="flex items-center justify-between px-1">
                            <span
                                :class="[
                                    'grid h-6 w-6 place-items-center rounded-full text-xs font-medium',
                                    cell.date === todayIso
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground',
                                ]"
                            >
                                {{ dayNumber(cell.date) }}
                            </span>
                            <Plus
                                v-if="isFuture(cell.date)"
                                class="h-3.5 w-3.5 text-muted-foreground opacity-0 transition group-hover:opacity-100"
                            />
                        </div>
                        <div class="mt-1 space-y-1">
                            <div
                                v-for="(holiday, hi) in holidaysForDay(
                                    cell.date,
                                )"
                                :key="'h' + hi"
                                class="truncate rounded bg-rose-500/15 px-1.5 py-0.5 text-[11px] font-medium text-rose-700 dark:text-rose-400"
                                :title="`${holiday.name} (${holiday.country})`"
                            >
                                🎌 {{ holiday.name }}
                            </div>
                            <div
                                v-for="event in eventsForDay(cell.date)"
                                :key="event.id"
                                :class="[
                                    'truncate rounded px-1.5 py-0.5 text-[11px] font-medium',
                                    chipTone(event),
                                    event.is_own
                                        ? 'ring-1 ring-primary/40'
                                        : '',
                                ]"
                                :title="`${event.employee_name} — ${event.leave_type_label} (${event.status_label})`"
                            >
                                {{ event.is_own ? 'You' : event.employee_name }}
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-4 text-xs text-muted-foreground">
            <span class="flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-emerald-500/40"></span>
                Approved
            </span>
            <span class="flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-amber-500/40"></span>
                Pending
            </span>
            <span class="flex items-center gap-1.5">
                <span class="h-3 w-3 rounded ring-1 ring-primary/40"></span>
                Your leave
            </span>
            <span class="flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-rose-500/40"></span>
                Holiday (PH / US)
            </span>
        </div>

        <Dialog v-model:open="applyDialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Apply for Leave</DialogTitle>
                    <DialogDescription>
                        <template v-if="form.start_date">
                            Starting {{ prettyDate(form.start_date) }}.
                        </template>
                        Set the details below and submit for approval.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitLeave">
                    <div>
                        <label class="text-sm font-medium" for="leave_type">
                            Type of Leave
                        </label>
                        <Select v-model="form.leave_type">
                            <SelectTrigger id="leave_type" class="mt-2 w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="type in leaveTypes"
                                    :key="type.value"
                                    :value="type.value"
                                >
                                    {{ type.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            class="mt-2"
                            :message="form.errors.leave_type"
                        />
                    </div>

                    <div v-if="form.leave_type === 'others'">
                        <label
                            class="text-sm font-medium"
                            for="leave_type_other"
                        >
                            Please specify
                        </label>
                        <Input
                            id="leave_type_other"
                            v-model="form.leave_type_other"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.leave_type_other"
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="start_date">
                                From
                            </label>
                            <Input
                                id="start_date"
                                v-model="form.start_date"
                                type="date"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.start_date"
                            />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="end_date">
                                To
                            </label>
                            <Input
                                id="end_date"
                                v-model="form.end_date"
                                type="date"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.end_date"
                            />
                        </div>
                    </div>

                    <div
                        class="rounded-md border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground"
                                >Leave credits available</span
                            >
                            <span class="font-semibold"
                                >{{ availableCredits }} days</span
                            >
                        </div>
                        <div
                            v-if="totalDays > 0"
                            class="mt-1 flex items-center justify-between"
                        >
                            <span class="text-muted-foreground"
                                >This request</span
                            >
                            <span class="font-semibold"
                                >{{ totalDays }}
                                {{ totalDays === 1 ? 'day' : 'days' }}</span
                            >
                        </div>
                        <p
                            v-if="totalDays > 0 && creditShortfall > 0"
                            class="mt-2 rounded bg-amber-500/10 px-2 py-1.5 text-xs font-medium text-amber-700 dark:text-amber-400"
                        >
                            ⚠️ You only have {{ availableCredits }} credit{{
                                availableCredits === 1 ? '' : 's'
                            }}. {{ creditShortfall }} of these
                            {{ totalDays }} days may be approved as unpaid
                            leave.
                        </p>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="reason">
                            Reason
                        </label>
                        <textarea
                            id="reason"
                            v-model="form.reason"
                            rows="3"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError
                            class="mt-2"
                            :message="form.errors.reason"
                        />
                    </div>

                    <div>
                        <label
                            class="text-sm font-medium"
                            for="work_covered_by"
                        >
                            Work covered by (optional)
                        </label>
                        <Input
                            id="work_covered_by"
                            v-model="form.work_covered_by"
                            class="mt-2"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="applyDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            <CalendarPlus class="h-4 w-4" />
                            Submit Application
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

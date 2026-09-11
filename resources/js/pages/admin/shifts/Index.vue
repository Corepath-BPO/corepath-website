<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Clock, Moon, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/WorkShiftController';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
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
import * as adminShifts from '@/routes/admin/shifts';

const { confirm } = useConfirm();

type Shift = {
    id: number;
    name: string;
    starts_at: string;
    ends_at: string;
    window: string;
    break_minutes: number;
    span_minutes: number;
    is_overnight: boolean;
    is_active: boolean;
    assignments_count: number;
};

defineProps<{ shifts: Shift[] }>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    starts_at: '21:00',
    ends_at: '06:00',
    break_minutes: 60,
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    dialogOpen.value = true;
};

const openEdit = (shift: Shift) => {
    editingId.value = shift.id;
    form.name = shift.name;
    form.starts_at = shift.starts_at;
    form.ends_at = shift.ends_at;
    form.break_minutes = shift.break_minutes;
    form.is_active = shift.is_active;
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
};

const submit = () => {
    const onSuccess = () => closeDialog();

    if (editingId.value !== null) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(store.url(), { preserveScroll: true, onSuccess });
};

const remove = async (shift: Shift) => {
    const ok = await confirm({
        title: 'Delete shift?',
        message:
            shift.assignments_count > 0
                ? `"${shift.name}" is assigned to ${shift.assignments_count} staff record${shift.assignments_count === 1 ? '' : 's'}. It cannot be deleted — retire it instead so the days it already covers keep their schedule.`
                : `Delete "${shift.name}"? It has never been assigned, so nothing loses its schedule.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(shift.id), { preserveScroll: true });
};

const hours = (minutes: number): string => {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    return m === 0 ? `${h}h` : `${h}h ${m}m`;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Shifts', href: adminShifts.index() },
        ],
    },
});
</script>

<template>
    <Head title="Shifts" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Shifts"
            description="When a shift is meant to start and end. Attendance measures lateness, over-break and undertime against these — a day with no shift assigned is reported as unscheduled rather than as perfect."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Shift
                </Button>
            </template>
        </PageHeader>

        <!--
            Said here rather than left to be discovered: the DST change is why
            this page has two graveyard shifts rather than one that gets edited.
        -->
        <Card class="gap-0 p-5">
            <h2 class="text-sm font-semibold">When the clocks change</h2>
            <p class="mt-1 text-xs text-muted-foreground">
                Add the new times as a second shift and assign staff to it from
                the date it starts, on their employee record. Editing an
                existing shift re-judges every day it has already covered, so
                last month's lateness would change — use an edit only to correct
                a time that was typed wrong.
            </p>
        </Card>

        <EmptyState
            v-if="shifts.length === 0"
            :icon="Clock"
            title="No shifts yet"
            description="Until a shift exists there is nothing for a punch to be late against, and attendance can only report hours worked."
        >
            <Button type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Shift
            </Button>
        </EmptyState>

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Name</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Window
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Length
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Break
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Assigned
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
                    <tr
                        v-for="shift in shifts"
                        :key="shift.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3 font-medium">{{ shift.name }}</td>
                        <td class="px-5 py-3">
                            <span class="flex items-center gap-1.5">
                                {{ shift.window }}
                                <!--
                                    Marked rather than inferred from the times:
                                    "9:00 PM – 6:00 AM" reads as a nine-hour
                                    shift only once you notice it crosses
                                    midnight.
                                -->
                                <Moon
                                    v-if="shift.is_overnight"
                                    class="h-3.5 w-3.5 text-muted-foreground"
                                    aria-label="Ends the next morning"
                                />
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right tabular-nums">
                            {{ hours(shift.span_minutes) }}
                        </td>
                        <td class="px-5 py-3 text-right tabular-nums">
                            {{ shift.break_minutes }} min
                        </td>
                        <td class="px-5 py-3 text-right tabular-nums">
                            {{ shift.assignments_count }}
                        </td>
                        <td class="px-5 py-3">
                            <Badge
                                variant="secondary"
                                :class="
                                    shift.is_active
                                        ? 'bg-emerald-500/10 text-emerald-600'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{ shift.is_active ? 'Active' : 'Retired' }}
                            </Badge>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="openEdit(shift)"
                                >
                                    <Pencil class="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    @click="remove(shift)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null ? 'New Shift' : 'Edit Shift'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            A shift that ends earlier than it starts ends the
                            next morning.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="name">
                            Name
                        </label>
                        <Input
                            id="name"
                            v-model="form.name"
                            class="mt-2"
                            placeholder="Graveyard 9PM"
                        />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="starts_at">
                                Starts
                            </label>
                            <Input
                                id="starts_at"
                                v-model="form.starts_at"
                                type="time"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.starts_at"
                            />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="ends_at">
                                Ends
                            </label>
                            <Input
                                id="ends_at"
                                v-model="form.ends_at"
                                type="time"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.ends_at"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="break_minutes">
                            Break, in minutes
                        </label>
                        <Input
                            id="break_minutes"
                            v-model.number="form.break_minutes"
                            type="number"
                            min="0"
                            max="1440"
                            class="mt-2"
                        />
                        <p class="mt-2 text-xs text-muted-foreground">
                            A meal break that runs over this is reported as
                            over-break. A short one earns nothing back.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.break_minutes"
                        />
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Active
                    </label>
                    <p class="-mt-3 text-xs text-muted-foreground">
                        A retired shift stays on the days it already judged; it
                        just cannot be assigned to anyone new.
                    </p>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : editingId === null
                                      ? 'Create'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

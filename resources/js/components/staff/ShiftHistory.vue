<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Clock, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useConfirm } from '@/composables/useConfirm';

/**
 * Which shift this employee has been on, and from when.
 *
 * There is deliberately no edit: a change is a new dated row, because the row
 * before it is what every day already worked was judged against. Editing one
 * in place would rewrite lateness that has already been reported and acted on.
 */
type Assignment = {
    id: number;
    effective_from: string;
    shift_name: string | null;
    shift_window: string | null;
    break_minutes: number | null;
    is_active: boolean;
};

const props = withDefaults(
    defineProps<{
        assignments: Assignment[];
        options?: { value: string; label: string }[];
        storeUrl?: string;
        destroyUrl?: (id: number) => string;
        canEdit?: boolean;
    }>(),
    {
        options: () => [],
        storeUrl: '',
        destroyUrl: undefined,
        canEdit: true,
    },
);

const { confirm } = useConfirm();

const dialogOpen = ref(false);

const form = useForm({
    work_shift_id: '',
    effective_from: '',
});

/** The one in force today: the newest row dated on or before today. */
const current = computed(() => {
    const today = new Date().toISOString().slice(0, 10);

    return props.assignments.find((row) => row.effective_from <= today) ?? null;
});

const openDialog = () => {
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    form.reset();
};

const submit = () => {
    form.post(props.storeUrl, {
        preserveScroll: true,
        onSuccess: () => closeDialog(),
    });
};

const remove = async (assignment: Assignment) => {
    const ok = await confirm({
        title: 'Remove this shift assignment?',
        message: `Days from ${assignment.effective_from} onwards will be judged against the assignment before it, or reported as unscheduled if there is none.`,
        confirmLabel: 'Remove',
    });

    if (!ok || !props.destroyUrl) {
        return;
    }

    router.delete(props.destroyUrl(assignment.id), { preserveScroll: true });
};

const formatDay = (iso: string): string =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
</script>

<template>
    <div>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold">Shift Schedule</h3>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    What attendance measures this person's lateness, over-break
                    and undertime against.
                </p>
            </div>
            <Button
                v-if="canEdit && storeUrl"
                type="button"
                variant="outline"
                size="sm"
                @click="openDialog"
            >
                <Plus class="size-4" />
                Assign shift
            </Button>
        </div>

        <div
            v-if="current"
            class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border bg-muted/30 px-4 py-3 text-sm"
        >
            <Clock class="size-4 text-muted-foreground" />
            <span class="font-medium">{{ current.shift_name }}</span>
            <span class="text-muted-foreground">{{
                current.shift_window
            }}</span>
            <span class="text-xs text-muted-foreground">
                · {{ current.break_minutes }} min break · since
                {{ formatDay(current.effective_from) }}
            </span>
        </div>

        <!--
            Said plainly rather than left blank: with no shift assigned,
            attendance can only report hours worked, and every day reads as
            unscheduled rather than as worked perfectly.
        -->
        <p
            v-if="assignments.length === 0"
            class="py-4 text-center text-sm text-muted-foreground"
        >
            No shift assigned, so this person's punches have no start time to be
            measured against.
        </p>

        <ul v-else class="divide-y divide-sidebar-border/60">
            <li
                v-for="assignment in assignments"
                :key="assignment.id"
                class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0"
            >
                <div class="min-w-0">
                    <p class="text-sm font-medium">
                        {{ assignment.shift_name ?? 'Shift removed' }}
                        <Badge
                            v-if="!assignment.is_active"
                            variant="secondary"
                            class="ml-1 bg-muted text-muted-foreground"
                        >
                            Retired
                        </Badge>
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ assignment.shift_window }} ·
                        {{ assignment.break_minutes }} min break · from
                        {{ formatDay(assignment.effective_from) }}
                    </p>
                </div>
                <Button
                    v-if="canEdit && destroyUrl"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="remove(assignment)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </li>
        </ul>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>Assign a shift</DialogTitle>
                        <DialogDescription>
                            Runs until the next assignment starts. Days before
                            this date keep the shift they were already judged
                            against — which is how a change of clocks is
                            recorded.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <Label for="work_shift_id">Shift</Label>
                        <Select v-model="form.work_shift_id">
                            <SelectTrigger
                                id="work_shift_id"
                                class="mt-2 w-full"
                            >
                                <SelectValue placeholder="Choose a shift" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in options"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            class="mt-2"
                            :message="form.errors.work_shift_id"
                        />
                    </div>

                    <div>
                        <Label for="effective_from">Effective from</Label>
                        <Input
                            id="effective_from"
                            v-model="form.effective_from"
                            type="date"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.effective_from"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving...' : 'Assign' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

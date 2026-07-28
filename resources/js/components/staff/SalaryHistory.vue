<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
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

type Salary = {
    id: number;
    effective_date: string;
    amount: number;
    change_type: string;
    change_type_label: string;
    note: string | null;
    recorded_by: string | null;
};

const props = withDefaults(
    defineProps<{
        salaries: Salary[];
        options?: { value: string; label: string }[];
        storeUrl?: string;
        /**
         * False on an employee's own view: pay is HR-owned, and staff raise
         * corrections through the change-request flow rather than editing it.
         */
        canEdit?: boolean;
    }>(),
    { options: () => [], storeUrl: '', canEdit: true },
);

const { confirm } = useConfirm();

const dialogOpen = ref(false);
const editing = ref<Salary | null>(null);

const form = useForm({
    effective_date: '',
    amount: '',
    change_type: 'increase',
    note: '',
});

/**
 * Today's pay is the newest row not dated ahead — a raise agreed now but
 * effective next quarter must not be shown as current.
 */
const today = new Date().toISOString().slice(0, 10);

const current = computed(
    () => props.salaries.find((s) => s.effective_date <= today) ?? null,
);

const scheduled = computed(() =>
    props.salaries.filter((s) => s.effective_date > today),
);

const peso = (amount: number): string =>
    new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(amount);

const formatDate = (iso: string): string =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });

/** Change against the row beneath it, which is what makes a history readable. */
const delta = (index: number): number | null => {
    const previous = props.salaries[index + 1];

    return previous ? props.salaries[index].amount - previous.amount : null;
};

const openAdd = (): void => {
    editing.value = null;
    form.reset();
    form.effective_date = today;
    form.change_type = props.salaries.length === 0 ? 'initial' : 'increase';
    form.clearErrors();
    dialogOpen.value = true;
};

const openEdit = (salary: Salary): void => {
    editing.value = salary;
    form.effective_date = salary.effective_date;
    form.amount = String(salary.amount);
    form.change_type = salary.change_type;
    form.note = salary.note ?? '';
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = (): void => {
    const onSuccess = () => {
        dialogOpen.value = false;
        form.reset();
    };

    if (editing.value) {
        form.put(`${props.storeUrl}/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(props.storeUrl, { preserveScroll: true, onSuccess });
};

const remove = async (salary: Salary): Promise<void> => {
    const ok = await confirm({
        title: 'Remove salary record?',
        message: `This permanently deletes the ${formatDate(salary.effective_date)} record.`,
        confirmLabel: 'Remove',
    });

    if (ok) {
        router.delete(`${props.storeUrl}/${salary.id}`, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2
                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Salary History
            </h2>
            <Button
                v-if="canEdit"
                type="button"
                variant="outline"
                size="sm"
                @click="openAdd"
            >
                <Plus class="mr-1 size-4" /> Record change
            </Button>
        </div>

        <p
            v-if="salaries.length === 0"
            class="mt-4 text-sm text-muted-foreground"
        >
            No salary recorded yet.
        </p>

        <template v-else>
            <div class="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <span class="text-2xl font-black tabular-nums">
                    {{ current ? peso(current.amount) : '—' }}
                </span>
                <span class="text-xs text-muted-foreground">
                    {{
                        current
                            ? `current, since ${formatDate(current.effective_date)}`
                            : 'no salary in force yet'
                    }}
                </span>
                <!-- Named rather than hidden, so a pending raise is not a surprise. -->
                <Badge v-if="scheduled.length > 0" variant="secondary">
                    {{ scheduled.length }} scheduled
                </Badge>
            </div>

            <table class="mt-4 w-full text-sm">
                <thead class="text-xs text-muted-foreground">
                    <tr class="border-b border-sidebar-border/60">
                        <th class="py-2 pr-3 text-left font-semibold">
                            Effective
                        </th>
                        <th class="py-2 pr-3 text-right font-semibold">
                            Amount
                        </th>
                        <th class="py-2 pr-3 text-right font-semibold">
                            Change
                        </th>
                        <th class="py-2 pr-3 text-left font-semibold">Type</th>
                        <th
                            v-if="canEdit"
                            class="py-2 text-right font-semibold"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="(salary, i) in salaries"
                        :key="salary.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="py-2 pr-3 whitespace-nowrap">
                            {{ formatDate(salary.effective_date) }}
                            <span
                                v-if="salary.effective_date > today"
                                class="text-xs text-muted-foreground"
                            >
                                · scheduled
                            </span>
                        </td>
                        <td
                            class="py-2 pr-3 text-right font-medium tabular-nums"
                        >
                            {{ peso(salary.amount) }}
                        </td>
                        <td class="py-2 pr-3 text-right tabular-nums">
                            <span
                                v-if="delta(i) !== null"
                                :class="
                                    delta(i)! >= 0
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-rose-600 dark:text-rose-400'
                                "
                            >
                                {{ delta(i)! >= 0 ? '+' : ''
                                }}{{ peso(delta(i)!) }}
                            </span>
                            <span v-else class="text-muted-foreground">—</span>
                        </td>
                        <td class="py-2 pr-3">
                            {{ salary.change_type_label }}
                            <p
                                v-if="salary.note"
                                class="text-xs text-muted-foreground"
                            >
                                {{ salary.note }}
                            </p>
                        </td>
                        <td v-if="canEdit" class="py-2">
                            <div class="flex justify-end gap-1">
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    @click="openEdit(salary)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    @click="remove(salary)"
                                >
                                    <Trash2 class="size-4 text-rose-600" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </template>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ editing ? 'Edit' : 'Record' }} salary change
                    </DialogTitle>
                </DialogHeader>
                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-1.5">
                        <Label for="effective_date">Effective date</Label>
                        <Input
                            id="effective_date"
                            v-model="form.effective_date"
                            type="date"
                        />
                        <InputError :message="form.errors.effective_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="amount">Monthly amount (PHP)</Label>
                        <Input
                            id="amount"
                            v-model="form.amount"
                            type="number"
                            step="0.01"
                            min="0"
                        />
                        <InputError :message="form.errors.amount" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="change_type">Reason</Label>
                        <Select v-model="form.change_type">
                            <SelectTrigger id="change_type">
                                <SelectValue />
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
                        <InputError :message="form.errors.change_type" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="note">Note</Label>
                        <Input id="note" v-model="form.note" />
                        <InputError :message="form.errors.note" />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="dialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving…' : 'Save' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

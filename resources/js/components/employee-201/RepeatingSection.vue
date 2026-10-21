<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import BirthdateInput from '@/components/BirthdateInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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

const { confirm } = useConfirm();

type Option = { value: string; label: string };
type Field = {
    key: string;
    label: string;
    type?:
        | 'text'
        | 'number'
        | 'date'
        | 'month'
        | 'birthdate'
        | 'select'
        | 'checkbox';
    options?: Option[];
    span?: boolean;
};
type Row = Record<string, unknown> & { id: number };

const props = defineProps<{
    title: string;
    description?: string;
    rows: Row[];
    fields: Field[];
    canEdit: boolean;
    /** Collection endpoint, e.g. /my/201-file/educations or /admin/staff/5/educations */
    baseUrl: string;
}>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

function blank(): Record<string, unknown> {
    return Object.fromEntries(
        props.fields.map((f) => [f.key, f.type === 'checkbox' ? false : '']),
    );
}

const form = useForm<Record<string, any>>(blank());

function openCreate(): void {
    editingId.value = null;
    form.defaults(blank());
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(row: Row): void {
    editingId.value = row.id;
    const data = Object.fromEntries(
        props.fields.map((f) => [
            f.key,
            f.type === 'checkbox'
                ? Boolean(row[f.key])
                : f.type === 'month'
                  ? toMonthInput(row[f.key])
                  : f.type === 'date' || f.type === 'birthdate'
                    ? toDateInput(row[f.key])
                    : (row[f.key] ?? ''),
        ]),
    );
    form.defaults(data);
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            form.reset();
        },
    };

    if (editingId.value === null) {
        form.post(props.baseUrl, options);
    } else {
        form.put(`${props.baseUrl}/${editingId.value}`, options);
    }
}

async function remove(row: Row): Promise<void> {
    const ok = await confirm({
        title: 'Delete entry?',
        message: 'This cannot be undone.',
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(`${props.baseUrl}/${row.id}`, { preserveScroll: true });
}

function displayValue(row: Row, field: Field): string {
    const value = row[field.key];

    if (field.type === 'checkbox') {
        return value ? 'Yes' : 'No';
    }

    if (field.type === 'select') {
        return field.options?.find((o) => o.value === value)?.label ?? '—';
    }

    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (field.type === 'month') {
        return formatMonth(value);
    }

    if (field.type === 'date' || field.type === 'birthdate') {
        return formatDate(value);
    }

    return String(value);
}

/**
 * "March 2018" from a YYYY-MM value.
 *
 * Read off the string rather than parsed as a Date: "2018-03" parses as UTC
 * midnight, which is still February for anyone west of Greenwich.
 */
function formatMonth(value: unknown): string {
    const parts = String(value).match(/^(\d{4})-(\d{2})/);

    if (!parts) {
        return String(value);
    }

    return new Date(
        Number(parts[1]),
        Number(parts[2]) - 1,
        1,
    ).toLocaleDateString('en-US', { year: 'numeric', month: 'long' });
}

/** YYYY-MM for a native month input. */
function toMonthInput(value: unknown): string {
    const parts = String(value ?? '').match(/^(\d{4})-(\d{2})/);

    return parts ? `${parts[1]}-${parts[2]}` : '';
}

/** "January 24, 2021" from any date/ISO value. */
function formatDate(value: unknown): string {
    const date = new Date(String(value));

    if (Number.isNaN(date.getTime())) {
        return String(value);
    }

    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
}

/** Local YYYY-MM-DD for a native date input. */
function toDateInput(value: unknown): string {
    if (!value) {
        return '';
    }

    const date = new Date(String(value));

    if (Number.isNaN(date.getTime())) {
        return String(value);
    }

    const pad = (n: number) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header class="flex items-center justify-between gap-2 border-b p-4">
            <div>
                <h3 class="font-semibold">{{ title }}</h3>
                <p v-if="description" class="text-sm text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <Button
                v-if="canEdit"
                size="sm"
                variant="outline"
                @click="openCreate"
            >
                <Plus class="mr-1 size-4" /> Add
            </Button>
        </header>

        <p
            v-if="rows.length === 0"
            class="p-6 text-center text-sm text-muted-foreground"
        >
            No entries yet.
        </p>

        <ul v-else class="divide-y">
            <li
                v-for="row in rows"
                :key="row.id"
                class="flex items-start justify-between gap-4 p-4"
            >
                <div class="grid flex-1 gap-3">
                    <dl class="grid gap-x-4 gap-y-2 sm:grid-cols-2">
                        <div
                            v-for="field in fields"
                            :key="field.key"
                            :class="field.span ? 'sm:col-span-2' : ''"
                        >
                            <dt
                                class="text-xs tracking-wide text-muted-foreground uppercase"
                            >
                                {{ field.label }}
                            </dt>
                            <dd class="text-sm">
                                {{ displayValue(row, field) }}
                            </dd>
                        </div>
                    </dl>
                    <!-- Extra content under a row, e.g. a training's certificates. -->
                    <slot name="row" :row="row" />
                </div>
                <div v-if="canEdit" class="flex shrink-0 gap-1">
                    <Button size="icon" variant="ghost" @click="openEdit(row)">
                        <Pencil class="size-4" />
                    </Button>
                    <Button size="icon" variant="ghost" @click="remove(row)">
                        <Trash2 class="size-4 text-rose-600" />
                    </Button>
                </div>
            </li>
        </ul>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {{ editingId === null ? 'Add' : 'Edit' }} — {{ title }}
                    </DialogTitle>
                </DialogHeader>
                <form
                    class="grid gap-4 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div
                        v-for="field in fields"
                        :key="field.key"
                        :class="[
                            'grid gap-1.5',
                            field.span || field.type === 'select'
                                ? 'sm:col-span-2'
                                : '',
                        ]"
                    >
                        <label
                            v-if="field.type === 'checkbox'"
                            class="flex items-center gap-2 text-sm font-medium"
                        >
                            <Checkbox v-model="form[field.key]" />
                            {{ field.label }}
                        </label>

                        <template v-else-if="field.type === 'select'">
                            <Label>{{ field.label }}</Label>
                            <Select v-model="form[field.key]">
                                <SelectTrigger>
                                    <SelectValue placeholder="Select…" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in field.options"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>

                        <template v-else-if="field.type === 'birthdate'">
                            <Label :for="`${title}-${field.key}`">
                                {{ field.label }}
                            </Label>
                            <BirthdateInput
                                :id="`${title}-${field.key}`"
                                v-model="form[field.key]"
                            />
                        </template>

                        <template v-else>
                            <Label :for="`${title}-${field.key}`">
                                {{ field.label }}
                            </Label>
                            <Input
                                :id="`${title}-${field.key}`"
                                v-model="form[field.key]"
                                :type="
                                    field.type === 'number'
                                        ? 'number'
                                        : field.type === 'date'
                                          ? 'date'
                                          : field.type === 'month'
                                            ? 'month'
                                            : 'text'
                                "
                                :step="
                                    field.type === 'number' ? 'any' : undefined
                                "
                            />
                        </template>

                        <InputError :message="form.errors[field.key]" />
                    </div>

                    <DialogFooter class="sm:col-span-2">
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
    </section>
</template>

<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminPositions from '@/routes/admin/positions';
import * as positionJobDescription from '@/routes/admin/positions/job-description';
// Nested route groups are not re-exported on the positions index, so this is
// imported from its own subpath.
import * as positionKpis from '@/routes/admin/positions/kpis';

const { confirm } = useConfirm();

const props = defineProps<{
    position: {
        id: number;
        title: string;
        department_name: string | null;
        employees_count: number;
    };
    kpis: KpiRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Positions', href: adminPositions.index() },
        ],
    },
});

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    description: '',
    target: '',
    weight: '' as string | number,
});

const totalWeight = computed(() =>
    props.kpis.reduce((sum, kpi) => sum + kpi.weight, 0),
);

/** Trailing zeros dropped, matching how the server labels a single weight. */
const formatWeight = (weight: number) =>
    `${Number(weight.toFixed(2)).toString().replace(/\.0+$/, '')}%`;

/**
 * What is left of the scorecard, offered as the default for the next KPI.
 * Defining them one at a time otherwise means doing this arithmetic by hand
 * every time.
 */
const unallocated = computed(() => Math.max(0, 100 - totalWeight.value));

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.weight = unallocated.value > 0 ? String(unallocated.value) : '';
    dialogOpen.value = true;
};

const openEdit = (kpi: KpiRow) => {
    editingId.value = kpi.id;
    form.clearErrors();
    form.name = kpi.name;
    form.description = kpi.description ?? '';
    form.target = kpi.target ?? '';
    form.weight = String(kpi.weight);
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
};

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => closeDialog() };

    if (editingId.value !== null) {
        form.put(
            positionKpis.update([props.position.id, editingId.value]).url,
            options,
        );

        return;
    }

    form.post(positionKpis.store(props.position.id).url, options);
};

const remove = async (kpi: KpiRow) => {
    const ok = await confirm({
        title: 'Remove this KPI?',
        message: `“${kpi.name}” will no longer be part of what anyone in this position is measured on.`,
        confirmLabel: 'Remove',
    });

    if (!ok) {
        return;
    }

    router.delete(positionKpis.destroy([props.position.id, kpi.id]).url, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`${position.title} — KPIs`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Link
            :href="adminPositions.index().url"
            class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to positions
        </Link>

        <PageHeader
            :title="`${position.title} — KPIs`"
            :description="
                position.department_name
                    ? `${position.department_name} · Measured monthly. Everyone in this position is held to this set.`
                    : 'Measured monthly. Everyone in this position is held to this set.'
            "
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Add KPI
                </Button>
            </template>
        </PageHeader>

        <!-- The total is what goes wrong: KPIs are added one at a time, so a
             scorecard that stops at 80% is easy to leave behind. Shown here
             rather than enforced in validation, which would refuse the first
             KPI for not yet being the whole thing. -->
        <Card
            class="flex-row flex-wrap items-center justify-between gap-3 p-5"
            :class="
                kpis.length > 0 && totalWeight !== 100
                    ? 'border-amber-500/40'
                    : ''
            "
        >
            <div>
                <p class="text-sm font-medium">
                    {{ kpis.length }}
                    {{ kpis.length === 1 ? 'KPI' : 'KPIs' }} ·
                    {{ formatWeight(totalWeight) }} allocated
                </p>
                <p
                    v-if="kpis.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    Nobody in this position is measured on anything yet.
                </p>
                <p
                    v-else-if="totalWeight === 100"
                    class="text-xs text-muted-foreground"
                >
                    The scorecard is complete.
                </p>
                <p v-else class="text-xs text-amber-600 dark:text-amber-500">
                    <template v-if="totalWeight < 100">
                        {{ formatWeight(100 - totalWeight) }} of the scorecard
                        is unallocated.
                    </template>
                    <template v-else>
                        {{ formatWeight(totalWeight - 100) }} over a full
                        scorecard.
                    </template>
                </p>
            </div>
            <p class="text-xs text-muted-foreground">
                {{ position.employees_count }}
                {{ position.employees_count === 1 ? 'employee' : 'employees' }}
                in this position
            </p>
        </Card>

        <Card class="gap-0 p-5">
            <h2
                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
                Key Performance Indicators
            </h2>

            <div
                v-if="kpis.length === 0"
                class="mt-4 py-8 text-center text-sm text-muted-foreground"
            >
                No KPIs yet. Add them one at a time — each carries its own
                target and its share of the monthly score.
            </div>

            <ul v-else class="mt-4 divide-y divide-sidebar-border/60">
                <li
                    v-for="kpi in kpis"
                    :key="kpi.id"
                    class="flex flex-wrap items-start justify-between gap-3 py-3"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-medium">{{ kpi.name }}</p>
                            <Badge
                                variant="secondary"
                                class="tabular-nums"
                                :title="`Worth ${kpi.weight_label} of the scorecard`"
                            >
                                {{ kpi.weight_label }}
                            </Badge>
                        </div>
                        <p
                            v-if="kpi.target"
                            class="mt-0.5 text-xs text-muted-foreground"
                        >
                            Target: {{ kpi.target }}
                        </p>
                        <p
                            v-if="kpi.description"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ kpi.description }}
                        </p>
                    </div>

                    <div class="flex shrink-0 gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            title="Edit KPI"
                            @click="openEdit(kpi)"
                        >
                            <Pencil class="h-4 w-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            title="Remove KPI"
                            @click="remove(kpi)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </li>
            </ul>

            <p class="mt-4 border-t pt-4 text-xs text-muted-foreground">
                These appear on the
                <Link
                    :href="positionJobDescription.edit(position.id).url"
                    class="underline underline-offset-4 hover:text-foreground"
                >
                    job description </Link
                >, on every staff record in this position, and on each
                employee's own 201 File.
            </p>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{ editingId === null ? 'Add KPI' : 'Edit KPI' }}
                    </DialogTitle>
                    <DialogDescription>
                        One measure, with the target it is judged against and
                        its share of the monthly score.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-1.5">
                        <Label for="kpi-name">Name</Label>
                        <Input
                            id="kpi-name"
                            v-model="form.name"
                            placeholder="Customer Satisfaction"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="kpi-target">Target</Label>
                        <Input
                            id="kpi-target"
                            v-model="form.target"
                            placeholder="95% or higher"
                        />
                        <InputError :message="form.errors.target" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="kpi-weight">Weight (%)</Label>
                        <Input
                            id="kpi-weight"
                            v-model="form.weight"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                        />
                        <InputError :message="form.errors.weight" />
                        <p
                            v-if="editingId === null && unallocated > 0"
                            class="text-xs text-muted-foreground"
                        >
                            {{ formatWeight(unallocated) }} of the scorecard is
                            still unallocated.
                        </p>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="kpi-description">
                            Description
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Textarea
                            id="kpi-description"
                            v-model="form.description"
                            rows="3"
                            placeholder="How this is measured and what counts."
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="ghost"
                            @click="closeDialog"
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

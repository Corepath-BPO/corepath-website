<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Scale, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogScrollContent,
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
import * as adminCompetencies from '@/routes/admin/competencies';
import * as adminHr from '@/routes/admin/hr';
import * as adminPerformanceEvaluations from '@/routes/admin/performance-evaluations';

const { confirm } = useConfirm();

type Competency = {
    id: number;
    name: string;
    description: string | null;
    indicators: string[];
    levels: string[];
    weight: number;
};

const props = defineProps<{ competencies: Competency[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Human Resources', href: adminHr.dashboard() },
        ],
    },
});

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    description: '',
    weight: '' as string | number,
    /** One indicator per line, as HR types them. */
    indicators: '',
    /** Rating 1 first. */
    levels: ['', '', '', '', ''],
});

/**
 * Lines become the list; a blank level set is sent as none rather than five
 * empty names, which the server would refuse.
 */
const payload = () => ({
    name: form.name,
    description: form.description,
    weight: form.weight,
    indicators: form.indicators
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== ''),
    levels: form.levels.every((level) => level.trim() === '')
        ? null
        : form.levels.map((level) => level.trim()),
});

const totalWeight = computed(() =>
    props.competencies.reduce((sum, row) => sum + row.weight, 0),
);

const formatWeight = (weight: number) =>
    `${Number(weight.toFixed(2)).toString().replace(/\.0+$/, '')}%`;

/**
 * What is left of the set, offered as the default for the next competency.
 * Defining them one at a time otherwise means doing this arithmetic by hand.
 */
const unallocated = computed(() => Math.max(0, 100 - totalWeight.value));

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.weight = unallocated.value > 0 ? String(unallocated.value) : '';
    dialogOpen.value = true;
};

const openEdit = (competency: Competency) => {
    editingId.value = competency.id;
    form.clearErrors();
    form.name = competency.name;
    form.description = competency.description ?? '';
    form.weight = String(competency.weight);
    form.indicators = competency.indicators.join('\n');
    form.levels = [0, 1, 2, 3, 4].map(
        (index) => competency.levels[index] ?? '',
    );
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
};

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => closeDialog() };

    form.transform(payload);

    if (editingId.value !== null) {
        form.put(adminCompetencies.update.url(editingId.value), options);

        return;
    }

    form.post(adminCompetencies.store.url(), options);
};

const remove = async (competency: Competency) => {
    const ok = await confirm({
        title: 'Remove this competency?',
        message: `“${competency.name}” will no longer appear on new appraisals. Appraisals already written keep their own copy and are not changed.`,
        confirmLabel: 'Remove',
    });

    if (!ok) {
        return;
    }

    router.delete(adminCompetencies.destroy.url(competency.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Competencies" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Competencies"
            description="How everyone is appraised on the semi-annual review. One company-wide list, so two people in different roles can be compared."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Add competency
                </Button>
            </template>
        </PageHeader>

        <!-- The total is what goes wrong: competencies are added one at a
             time, so a set that stops at 80% is easy to leave behind. Shown
             here rather than enforced in validation, which would refuse the
             first one for not yet being the whole thing. -->
        <Card
            class="flex-row flex-wrap items-center justify-between gap-3 p-5"
            :class="
                competencies.length > 0 && totalWeight !== 100
                    ? 'border-amber-500/40'
                    : ''
            "
        >
            <div>
                <p class="text-sm font-medium">
                    {{ competencies.length }}
                    {{
                        competencies.length === 1
                            ? 'competency'
                            : 'competencies'
                    }}
                    · {{ formatWeight(totalWeight) }} allocated
                </p>
                <p
                    v-if="competencies.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    Nothing is defined yet, so no appraisal can be opened.
                </p>
                <p
                    v-else-if="totalWeight === 100"
                    class="text-xs text-muted-foreground"
                >
                    The set is complete.
                </p>
                <p v-else class="text-xs text-amber-600 dark:text-amber-500">
                    <template v-if="totalWeight < 100">
                        {{ formatWeight(100 - totalWeight) }} of the set is
                        unallocated.
                    </template>
                    <template v-else>
                        {{ formatWeight(totalWeight - 100) }} over a full set.
                    </template>
                </p>
            </div>
            <Button as-child variant="outline" size="sm">
                <Link :href="adminPerformanceEvaluations.index.url()">
                    Go to appraisals
                </Link>
            </Button>
        </Card>

        <EmptyState
            v-if="competencies.length === 0"
            :icon="Scale"
            title="No competencies yet"
            description="Add them one at a time — each carries its share of the competency half of an appraisal."
        >
            <Button type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                Add competency
            </Button>
        </EmptyState>

        <Card v-else class="gap-0 p-5">
            <ul class="divide-y divide-sidebar-border/60">
                <li
                    v-for="competency in competencies"
                    :key="competency.id"
                    class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-medium">
                                {{ competency.name }}
                            </p>
                            <Badge variant="secondary" class="tabular-nums">
                                {{ formatWeight(competency.weight) }}
                            </Badge>
                        </div>
                        <p
                            v-if="competency.description"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ competency.description }}
                        </p>
                        <ul
                            v-if="competency.indicators.length"
                            class="mt-2 list-disc space-y-0.5 pl-5 text-xs text-muted-foreground"
                        >
                            <li
                                v-for="indicator in competency.indicators"
                                :key="indicator"
                            >
                                {{ indicator }}
                            </li>
                        </ul>
                        <div
                            v-if="competency.levels.length"
                            class="mt-2 flex flex-wrap gap-1.5"
                        >
                            <Badge
                                v-for="(level, index) in competency.levels"
                                :key="index"
                                variant="outline"
                                class="font-normal"
                            >
                                {{ index + 1 }} — {{ level }}
                            </Badge>
                        </div>
                    </div>

                    <div class="flex shrink-0 gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            title="Edit competency"
                            @click="openEdit(competency)"
                        >
                            <Pencil class="h-4 w-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            title="Remove competency"
                            @click="remove(competency)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </li>
            </ul>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingId === null
                                ? 'Add competency'
                                : 'Edit competency'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        One behaviour everyone is appraised on, and its share of
                        the competency half of the score.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-1.5">
                        <Label for="competency-name">Name</Label>
                        <Input
                            id="competency-name"
                            v-model="form.name"
                            placeholder="Ownership"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="competency-weight">Weight (%)</Label>
                        <Input
                            id="competency-weight"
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
                            {{ formatWeight(unallocated) }} of the set is still
                            unallocated.
                        </p>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="competency-description">
                            Description
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Textarea
                            id="competency-description"
                            v-model="form.description"
                            rows="3"
                            placeholder="What this looks like when it is being done well."
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="competency-indicators">
                            Indicators
                            <span class="text-muted-foreground">
                                (one per line)
                            </span>
                        </Label>
                        <Textarea
                            id="competency-indicators"
                            v-model="form.indicators"
                            rows="5"
                            placeholder="Consistently meets agreed deadlines."
                        />
                        <InputError :message="form.errors.indicators" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label>
                            Rating levels
                            <span class="text-muted-foreground">
                                (what each rating is called)
                            </span>
                        </Label>
                        <div
                            v-for="(_, index) in form.levels"
                            :key="index"
                            class="flex items-center gap-2"
                        >
                            <span
                                class="w-4 text-sm font-medium text-muted-foreground tabular-nums"
                            >
                                {{ index + 1 }}
                            </span>
                            <Input
                                v-model="form.levels[index]"
                                :aria-label="`Level ${index + 1}`"
                            />
                        </div>
                        <InputError
                            :message="
                                form.errors.levels ??
                                Object.entries(form.errors).find(([key]) =>
                                    key.startsWith('levels.'),
                                )?.[1]
                            "
                        />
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
            </DialogScrollContent>
        </Dialog>
    </div>
</template>

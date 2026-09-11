<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, TableProperties } from 'lucide-vue-next';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import * as adminHr from '@/routes/admin/hr';

type Column = { key: string; label: string; align?: string };

const props = defineProps<{
    metric: {
        value: string;
        label: string;
        bucketLabel: string;
        description: string;
    };
    bucket: string | null;
    buckets: { key: string; label: string; value: number }[];
    breakdown: {
        columns: Column[];
        rows: {
            id: string;
            href: string | null;
            cells: Record<string, string>;
        }[];
        total: number;
        limit: number;
    };
    scope: { departmentId: number | null; departmentName: string | null };
    departmentOptions: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Human Resources', href: adminHr.dashboard() }],
    },
});

const scopeLabel = computed(
    () => props.scope.departmentName ?? 'All departments',
);

/** Keeps the department filter on every chip link, so a chip never widens the scope. */
const query = (bucket: string | null) => ({
    ...(bucket === null ? {} : { bucket }),
    ...(props.scope.departmentId === null
        ? {}
        : { department: String(props.scope.departmentId) }),
});

const linkTo = (bucket: string | null) =>
    adminHr.breakdown(props.metric.value, { query: query(bucket) });

const selectedBucket = computed(
    () => props.buckets.find((row) => row.key === props.bucket) ?? null,
);

/** "all" rather than an empty string: an empty Select value renders blank. */
const department = computed({
    get: () => props.scope.departmentId?.toString() ?? 'all',
    set: (value: string) => {
        router.get(
            adminHr.breakdown(props.metric.value).url,
            {
                ...(props.bucket === null ? {} : { bucket: props.bucket }),
                ...(value === 'all' ? {} : { department: value }),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    },
});

const heading = computed(() =>
    selectedBucket.value === null
        ? props.metric.label
        : `${props.metric.label} · ${selectedBucket.value.label}`,
);

/**
 * Said out loud whenever the table is shorter than the count above it. A
 * silently truncated list is read as the whole answer.
 */
const truncated = computed(
    () => props.breakdown.total > props.breakdown.rows.length,
);
</script>

<template>
    <Head :title="heading" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader :title="metric.label" :description="metric.description">
            <template #actions>
                <Button variant="secondary" size="sm" as-child>
                    <Link :href="adminHr.dashboard()">
                        <ArrowLeft class="h-4 w-4" />
                        Back to dashboard
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <!-- Filter row: the scope first, then the slice within it. -->
        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="department"
                >
                    Department
                </label>
                <Select v-model="department">
                    <SelectTrigger id="department" size="sm" class="w-52">
                        <SelectValue placeholder="All departments" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All departments</SelectItem>
                        <SelectItem
                            v-for="option in departmentOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <!--
                The chart's own rows, counts and all. Reading them from the
                same figures the chart was drawn from is what keeps this page
                adding up to the slice it was opened from.
            -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-muted-foreground">
                    {{ metric.bucketLabel }}
                </span>
                <Button
                    :variant="bucket === null ? 'default' : 'outline'"
                    size="sm"
                    as-child
                >
                    <Link :href="linkTo(null)">All</Link>
                </Button>
                <Button
                    v-for="option in buckets"
                    :key="option.key"
                    :variant="bucket === option.key ? 'default' : 'outline'"
                    size="sm"
                    as-child
                >
                    <Link :href="linkTo(option.key)">
                        {{ option.label }}
                        <Badge variant="secondary" class="tabular-nums">
                            {{ option.value }}
                        </Badge>
                    </Link>
                </Button>
            </div>
        </div>

        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-sm font-semibold">
                {{ heading }}
                <span class="font-normal text-muted-foreground">
                    · {{ scopeLabel }}
                </span>
            </h2>
            <p class="text-xs text-muted-foreground">
                {{ breakdown.total }}
                {{ breakdown.total === 1 ? 'record' : 'records' }}
                <template v-if="truncated">
                    · showing the first {{ breakdown.limit }}
                </template>
            </p>
        </div>

        <EmptyState
            v-if="breakdown.rows.length === 0"
            :icon="TableProperties"
            title="Nothing in this slice"
            description="The chart counted nobody here. Pick another slice above, or widen the department filter."
        />

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead
                            v-for="column in breakdown.columns"
                            :key="column.key"
                            :class="
                                column.align === 'right' ? 'text-right' : ''
                            "
                        >
                            {{ column.label }}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="row in breakdown.rows" :key="row.id">
                        <TableCell
                            v-for="(column, index) in breakdown.columns"
                            :key="column.key"
                            :class="[
                                column.align === 'right'
                                    ? 'text-right tabular-nums'
                                    : '',
                                index === 0 ? 'font-medium' : '',
                            ]"
                        >
                            <!--
                                The link sits on the first cell only: a whole
                                clickable row cannot be tabbed to, and the
                                reader needs the rest of the row selectable to
                                copy a figure out of it.
                            -->
                            <Link
                                v-if="index === 0 && row.href"
                                :href="row.href"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ row.cells[column.key] }}
                            </Link>
                            <template v-else>
                                {{ row.cells[column.key] }}
                            </template>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>

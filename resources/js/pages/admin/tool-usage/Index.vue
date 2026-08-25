<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Calculator, ClipboardCheck, Gauge } from 'lucide-vue-next';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dashboard } from '@/routes';
import * as adminConsultations from '@/routes/admin/consultations';
import * as adminToolUsage from '@/routes/admin/tool-usage';

type Run = {
    id: number;
    tool: string;
    tool_label: string;
    score: number | null;
    band: string | null;
    estimated_annual_savings: number | null;
    results: Record<string, unknown>;
    lead: { id: number; name: string; company: string | null } | null;
    ran_at: string | null;
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    runs: Paginated<Run>;
    filters: { tool: string | null };
    tools: { value: string; label: string }[];
    summary: {
        readiness_runs: number;
        readiness_average: number;
        savings_runs: number;
        savings_average: number;
        converted: number;
        total: number;
        bands: Record<string, number>;
    };
}>();

const money = (value: number): string =>
    value.toLocaleString('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    });

const conversionRate = computed(() =>
    props.summary.total === 0
        ? 0
        : Math.round((props.summary.converted / props.summary.total) * 100),
);

/** The band split, largest first — the number that says who the page is for. */
const bands = computed(() =>
    Object.entries(props.summary.bands)
        .map(([band, total]) => ({
            band,
            total,
            share:
                props.summary.readiness_runs === 0
                    ? 0
                    : Math.round((total / props.summary.readiness_runs) * 100),
        }))
        .sort((a, b) => b.total - a.total),
);

const stats = computed(() => [
    {
        icon: ClipboardCheck,
        label: 'Readiness runs',
        value: String(props.summary.readiness_runs),
        hint:
            props.summary.readiness_runs > 0
                ? `${props.summary.readiness_average}/20 average score`
                : 'No runs yet',
    },
    {
        icon: Calculator,
        label: 'Calculator runs',
        value: String(props.summary.savings_runs),
        hint:
            props.summary.savings_runs > 0
                ? `${money(props.summary.savings_average)} average modelled saving`
                : 'No runs yet',
    },
    {
        icon: Gauge,
        label: 'Turned into a lead',
        value: `${conversionRate.value}%`,
        hint: `${props.summary.converted} of ${props.summary.total} runs`,
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Tool Usage', href: adminToolUsage.index() },
        ],
    },
});
</script>

<template>
    <Head title="Tool Usage" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Tool Usage"
            description="Every run of the readiness assessment and savings calculator on the contact page. Most are anonymous — the aggregate is the point."
        />

        <div class="grid gap-4 md:grid-cols-3">
            <Card v-for="stat in stats" :key="stat.label">
                <CardContent class="flex items-start gap-4 pt-6">
                    <div
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"
                    >
                        <component :is="stat.icon" class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">
                            {{ stat.label }}
                        </p>
                        <p class="mt-1 text-2xl font-bold tracking-tight">
                            {{ stat.value }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ stat.hint }}
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card v-if="bands.length > 0">
            <CardContent>
                <h2 class="text-sm font-semibold">Where visitors land</h2>
                <p class="mt-1 text-xs text-muted-foreground">
                    The band most of your traffic falls into is the one the
                    sales copy should be written for.
                </p>
                <div class="mt-5 space-y-3">
                    <div
                        v-for="band in bands"
                        :key="band.band"
                        class="flex items-center gap-4"
                    >
                        <p class="w-52 shrink-0 text-sm font-medium">
                            {{ band.band }}
                        </p>
                        <div
                            class="h-2 flex-1 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{ width: `${band.share}%` }"
                            ></div>
                        </div>
                        <p
                            class="w-24 shrink-0 text-right text-xs text-muted-foreground"
                        >
                            {{ band.total }} · {{ band.share }}%
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <div class="flex flex-wrap gap-2">
            <Button
                :variant="filters.tool === null ? 'default' : 'outline'"
                size="sm"
                as-child
            >
                <Link :href="adminToolUsage.index()">All</Link>
            </Button>
            <Button
                v-for="tool in tools"
                :key="tool.value"
                :variant="filters.tool === tool.value ? 'default' : 'outline'"
                size="sm"
                as-child
            >
                <Link
                    :href="
                        adminToolUsage.index({ query: { tool: tool.value } })
                    "
                >
                    {{ tool.label }}
                </Link>
            </Button>
        </div>

        <EmptyState
            v-if="runs.data.length === 0"
            :icon="Gauge"
            title="Nobody has run these tools yet"
            description="Runs of the readiness assessment and savings calculator on the contact page appear here."
        />

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Tool</TableHead>
                        <TableHead>Result</TableHead>
                        <TableHead>Became a lead</TableHead>
                        <TableHead class="text-right">Ran</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="run in runs.data" :key="run.id">
                        <TableCell class="font-medium">
                            {{ run.tool_label }}
                        </TableCell>
                        <TableCell>
                            <template v-if="run.score !== null">
                                {{ run.score }}/20
                                <span class="text-muted-foreground">
                                    · {{ run.band }}
                                </span>
                            </template>
                            <template
                                v-else-if="
                                    run.estimated_annual_savings !== null
                                "
                            >
                                {{ money(run.estimated_annual_savings) }}
                                <span class="text-muted-foreground">
                                    saving modelled
                                </span>
                            </template>
                            <span v-else class="text-muted-foreground">
                                —
                            </span>
                        </TableCell>
                        <TableCell>
                            <Link
                                v-if="run.lead"
                                :href="adminConsultations.show(run.lead.id)"
                                class="font-medium text-primary hover:underline"
                            >
                                {{ run.lead.name
                                }}<template v-if="run.lead.company">
                                    · {{ run.lead.company }}</template
                                >
                            </Link>
                            <span v-else class="text-muted-foreground">
                                Anonymous
                            </span>
                        </TableCell>
                        <TableCell
                            class="text-right whitespace-nowrap text-muted-foreground"
                        >
                            {{ run.ran_at }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <div
            v-if="runs.last_page > 1"
            class="flex items-center justify-between gap-4"
        >
            <p class="text-sm text-muted-foreground">
                Page {{ runs.current_page }} of {{ runs.last_page }} ·
                {{ runs.total }} runs
            </p>
            <div class="flex gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!runs.prev_page_url"
                    as-child
                >
                    <Link
                        v-if="runs.prev_page_url"
                        :href="runs.prev_page_url"
                        preserve-scroll
                    >
                        Previous
                    </Link>
                    <span v-else>Previous</span>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!runs.next_page_url"
                    as-child
                >
                    <Link
                        v-if="runs.next_page_url"
                        :href="runs.next_page_url"
                        preserve-scroll
                    >
                        Next
                    </Link>
                    <span v-else>Next</span>
                </Button>
            </div>
        </div>
    </div>
</template>

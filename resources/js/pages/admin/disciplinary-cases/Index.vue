<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlarmClock,
    CircleCheck,
    FolderOpen,
    Gavel,
    Scale,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import type { BadgeVariants } from '@/components/ui/badge';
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
import * as disciplinaryCases from '@/routes/admin/disciplinary-cases';
import * as adminStaff from '@/routes/admin/staff';

type Status =
    | 'awaiting_explanation'
    | 'overdue'
    | 'for_decision'
    | 'awaiting_acknowledgment'
    | 'closed';

type Case = {
    id: number;
    employee_id: number;
    employee: string;
    control_number: string | null;
    incident_date: string;
    reported_on: string | null;
    issued_on: string;
    offense: string;
    description: string | null;
    policy_violated: string[];
    violation_types: string[];
    action: string;
    stage: string;
    status: Status;
    status_label: string;
    explanation_due: string | null;
    explained_on: string | null;
    hearing_on: string | null;
    decided_on: string | null;
    decision_acknowledged_on: string | null;
    outcome: string | null;
    procedurally_compliant: boolean | null;
    days_open: number;
    closed_on: string | null;
};

const props = defineProps<{
    as_of: string;
    counts: {
        total: number;
        open: number;
        overdue: number;
        for_decision: number;
        closed: number;
    };
    cases: Case[];
}>();

/** A status, "open" for every status but closed, or everything. */
const filter = ref<Status | 'open' | 'all'>('open');

const shown = computed(() =>
    props.cases.filter((row) => {
        if (filter.value === 'all') {
            return true;
        }

        if (filter.value === 'open') {
            return row.status !== 'closed';
        }

        return row.status === filter.value;
    }),
);

const stats = computed(() => [
    {
        key: 'open' as const,
        icon: FolderOpen,
        label: 'Open cases',
        value: props.counts.open,
    },
    {
        key: 'overdue' as const,
        icon: AlarmClock,
        label: 'Explanation overdue',
        value: props.counts.overdue,
    },
    {
        key: 'for_decision' as const,
        icon: Gavel,
        label: 'For decision',
        value: props.counts.for_decision,
    },
    {
        key: 'closed' as const,
        icon: CircleCheck,
        label: 'Closed cases',
        value: props.counts.closed,
    },
    {
        key: 'all' as const,
        icon: Scale,
        label: 'Total cases',
        value: props.counts.total,
    },
]);

const statusVariant = (status: Status): BadgeVariants['variant'] => {
    switch (status) {
        case 'overdue':
            return 'destructive';
        case 'closed':
            return 'secondary';
        case 'for_decision':
            return 'default';
        default:
            return 'outline';
    }
};

const compliance = (value: boolean | null): string =>
    value === null ? '—' : value ? 'Yes' : 'No';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Disciplinary Cases',
                href: disciplinaryCases.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Disciplinary Cases" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Disciplinary Cases"
            :description="`Every disciplinary case and where it stands in due process, as of ${as_of}. Stage, status and deadlines follow the records, so nothing here is kept by hand.`"
        />

        <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
            <button
                v-for="stat in stats"
                :key="stat.key"
                type="button"
                class="text-left"
                :aria-pressed="filter === stat.key"
                @click="filter = stat.key"
            >
                <Card
                    class="h-full transition-colors hover:bg-accent/50"
                    :class="filter === stat.key && 'ring-2 ring-primary'"
                >
                    <CardContent class="flex items-start gap-3">
                        <div
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"
                            :class="
                                stat.key === 'overdue' &&
                                stat.value > 0 &&
                                'bg-destructive/10 text-destructive'
                            "
                        >
                            <component :is="stat.icon" class="h-4 w-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs text-muted-foreground">
                                {{ stat.label }}
                            </p>
                            <p class="text-2xl font-bold tracking-tight">
                                {{ stat.value }}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </button>
        </div>

        <EmptyState
            v-if="shown.length === 0"
            :icon="Scale"
            :title="
                cases.length === 0
                    ? 'No disciplinary cases yet'
                    : 'No cases with this status'
            "
            description="Records filed from an employee's file or by their supervisor appear here."
        />

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Case</TableHead>
                        <TableHead>Dates</TableHead>
                        <TableHead>Offense</TableHead>
                        <TableHead>Action</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Explanation</TableHead>
                        <TableHead>Hearing / Decision</TableHead>
                        <TableHead>Compliant</TableHead>
                        <TableHead class="text-right">Days open</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="row in shown"
                        :key="row.id"
                        class="align-top"
                    >
                        <TableCell class="min-w-48">
                            <Link
                                :href="adminStaff.show(row.employee_id)"
                                class="font-medium text-primary hover:underline"
                            >
                                {{ row.employee }}
                            </Link>
                            <p class="text-xs text-muted-foreground">
                                {{ row.control_number ?? '—' }}
                            </p>
                        </TableCell>
                        <TableCell class="text-xs whitespace-nowrap">
                            <p>Incident: {{ row.incident_date }}</p>
                            <p class="text-muted-foreground">
                                Reported: {{ row.reported_on ?? '—' }}
                            </p>
                            <p class="text-muted-foreground">
                                Issued: {{ row.issued_on }}
                            </p>
                        </TableCell>
                        <TableCell class="max-w-72 min-w-56 whitespace-normal">
                            <p class="font-medium">{{ row.offense }}</p>
                            <p
                                v-if="row.description"
                                class="line-clamp-2 text-xs text-muted-foreground"
                            >
                                {{ row.description }}
                            </p>
                            <p
                                v-if="row.policy_violated.length"
                                class="mt-1 text-xs"
                            >
                                {{ row.policy_violated.join(', ') }}
                            </p>
                            <div
                                v-if="row.violation_types.length"
                                class="mt-1 flex flex-wrap gap-1"
                            >
                                <Badge
                                    v-for="type in row.violation_types"
                                    :key="type"
                                    variant="outline"
                                    class="font-normal"
                                >
                                    {{ type }}
                                </Badge>
                            </div>
                        </TableCell>
                        <TableCell class="whitespace-nowrap">
                            {{ row.action }}
                        </TableCell>
                        <TableCell class="whitespace-nowrap">
                            <Badge :variant="statusVariant(row.status)">
                                {{ row.status_label }}
                            </Badge>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ row.stage }}
                            </p>
                        </TableCell>
                        <TableCell class="text-xs whitespace-nowrap">
                            <template v-if="row.explanation_due">
                                <p>Due: {{ row.explanation_due }}</p>
                                <p class="text-muted-foreground">
                                    Received: {{ row.explained_on ?? '—' }}
                                </p>
                            </template>
                            <span v-else class="text-muted-foreground">
                                Not asked
                            </span>
                        </TableCell>
                        <TableCell class="text-xs whitespace-nowrap">
                            <p>Hearing: {{ row.hearing_on ?? '—' }}</p>
                            <p class="text-muted-foreground">
                                Decided: {{ row.decided_on ?? '—' }}
                            </p>
                            <p v-if="row.outcome" class="text-muted-foreground">
                                {{ row.outcome }}
                            </p>
                            <p
                                v-if="row.decided_on"
                                class="text-muted-foreground"
                            >
                                Acknowledged:
                                {{ row.decision_acknowledged_on ?? '—' }}
                            </p>
                        </TableCell>
                        <TableCell>
                            {{ compliance(row.procedurally_compliant) }}
                        </TableCell>
                        <TableCell class="text-right whitespace-nowrap">
                            <p class="font-medium tabular-nums">
                                {{ row.days_open }}
                            </p>
                            <p
                                v-if="row.closed_on"
                                class="text-xs text-muted-foreground"
                            >
                                Closed {{ row.closed_on }}
                            </p>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarClock, History, Search, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AdjustCreditsDialog from '@/components/leaves/AdjustCreditsDialog.vue';
import LeaveCreditHistory from '@/components/leaves/LeaveCreditHistory.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatCredits, formatLedgerDate } from '@/lib/leave-credits';
import { dashboard } from '@/routes';
import * as adminLeaveCredits from '@/routes/admin/leave-credits';
import * as adminStaff from '@/routes/admin/staff';
import type { LeaveCredit } from '@/types/leave-credits';

type CreditRow = {
    id: number;
    name: string | null;
    photo: string | null;
    employee_number: string | null;
    department_name: string | null;
    employment_status: string;
    leave_balance: number;
    accrued_ytd: number;
    accrual_year: number | null;
    last_movement_at: string | null;
};

const props = defineProps<{
    staff: CreditRow[];
    recentActivity: LeaveCredit[];
    adjustmentTypes: { value: string; label: string }[];
    policy: {
        annual_entitlement: number;
        accrual_months: number;
        monthly_rate: number;
        target_ytd: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Leave Credits', href: adminLeaveCredits.index() },
        ],
    },
});

const search = ref('');
const adjusting = ref<CreditRow | null>(null);

const active = computed(() =>
    props.staff.filter((row) => row.employment_status === 'active'),
);

const visible = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (term === '') {
        return props.staff;
    }

    return props.staff.filter((row) =>
        [row.name, row.employee_number, row.department_name]
            .filter(Boolean)
            .some((field) => String(field).toLowerCase().includes(term)),
    );
});

const totalOutstanding = computed(() =>
    props.staff.reduce((sum, row) => sum + row.leave_balance, 0),
);

const accruedThisYear = computed(() =>
    props.staff.reduce((sum, row) => sum + row.accrued_ytd, 0),
);

/**
 * Someone whose accrual is behind the prorated target has stopped earning --
 * usually because they went inactive part-way through the year. Worth naming
 * on the row rather than leaving HR to compare two numbers by eye.
 */
const isBehindAccrual = (row: CreditRow): boolean =>
    row.employment_status === 'active' &&
    row.accrued_ytd + 0.001 < props.policy.target_ytd;
</script>

<template>
    <Head title="Leave Credits" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Leave Credits"
            :description="`Balances, accrual, and the full history of every credit. Staff earn ${formatCredits(policy.monthly_rate)} days a month toward ${formatCredits(policy.annual_entitlement)} days a year.`"
        />

        <div class="grid gap-4 sm:grid-cols-3">
            <Card class="flex-row items-center gap-3 p-5">
                <div
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"
                >
                    <Wallet class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">
                        Credits outstanding
                    </p>
                    <p class="text-2xl font-bold tabular-nums">
                        {{ formatCredits(totalOutstanding) }}
                    </p>
                </div>
            </Card>
            <Card class="flex-row items-center gap-3 p-5">
                <div
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-emerald-500/10 text-emerald-600"
                >
                    <CalendarClock class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">
                        Accrued year-to-date
                    </p>
                    <p class="text-2xl font-bold tabular-nums">
                        {{ formatCredits(accruedThisYear) }}
                    </p>
                </div>
            </Card>
            <Card class="flex-row items-center gap-3 p-5">
                <div
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-amber-500/10 text-amber-600"
                >
                    <History class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">
                        Target per head, to date
                    </p>
                    <p class="text-2xl font-bold tabular-nums">
                        {{ formatCredits(policy.target_ytd) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ active.length }} active staff
                    </p>
                </div>
            </Card>
        </div>

        <Tabs default-value="balances">
            <TabsList>
                <TabsTrigger value="balances">Balances</TabsTrigger>
                <TabsTrigger value="activity">Recent Activity</TabsTrigger>
            </TabsList>

            <TabsContent value="balances" class="mt-4">
                <Card class="gap-0 p-5">
                    <div class="relative mb-4 max-w-sm">
                        <Search
                            class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            class="pl-9"
                            placeholder="Search staff, number, or department"
                        />
                    </div>

                    <p
                        v-if="visible.length === 0"
                        class="py-10 text-center text-sm text-muted-foreground"
                    >
                        No staff match that search.
                    </p>

                    <div v-else class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Employee</TableHead>
                                    <TableHead>Department</TableHead>
                                    <TableHead class="text-right"
                                        >Balance</TableHead
                                    >
                                    <TableHead class="text-right"
                                        >Accrued YTD</TableHead
                                    >
                                    <TableHead>Last movement</TableHead>
                                    <TableHead class="text-right"
                                        >Actions</TableHead
                                    >
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="row in visible" :key="row.id">
                                    <TableCell>
                                        <Link
                                            :href="adminStaff.show(row.id).url"
                                            class="font-medium hover:underline"
                                        >
                                            {{ row.name }}
                                        </Link>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{
                                                row.employee_number ??
                                                'No employee #'
                                            }}
                                        </p>
                                    </TableCell>
                                    <TableCell class="text-sm">
                                        {{ row.department_name ?? '—' }}
                                        <Badge
                                            v-if="
                                                row.employment_status !==
                                                'active'
                                            "
                                            variant="outline"
                                            class="ml-1"
                                        >
                                            Inactive
                                        </Badge>
                                    </TableCell>
                                    <TableCell
                                        class="text-right font-semibold tabular-nums"
                                    >
                                        {{ formatCredits(row.leave_balance) }}
                                    </TableCell>
                                    <TableCell
                                        class="text-right whitespace-nowrap tabular-nums"
                                    >
                                        {{ formatCredits(row.accrued_ytd) }}
                                        <Badge
                                            v-if="isBehindAccrual(row)"
                                            variant="outline"
                                            class="ml-1"
                                        >
                                            behind
                                        </Badge>
                                    </TableCell>
                                    <TableCell
                                        class="text-sm whitespace-nowrap text-muted-foreground"
                                    >
                                        {{
                                            row.last_movement_at
                                                ? formatLedgerDate(
                                                      row.last_movement_at,
                                                  )
                                                : 'Never'
                                        }}
                                    </TableCell>
                                    <TableCell class="text-right">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            @click="adjusting = row"
                                        >
                                            Adjust
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </Card>
            </TabsContent>

            <TabsContent value="activity" class="mt-4">
                <Card class="gap-0 p-5">
                    <h2
                        class="mb-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Last 50 credit movements
                    </h2>
                    <LeaveCreditHistory
                        :credits="recentActivity"
                        show-employee
                        empty-label="No credit movements recorded yet. They appear here as leave is approved, credits accrue, or HR adjusts a balance."
                    />
                </Card>
            </TabsContent>
        </Tabs>

        <AdjustCreditsDialog
            :employee="adjusting"
            :types="adjustmentTypes"
            @close="adjusting = null"
        />
    </div>
</template>

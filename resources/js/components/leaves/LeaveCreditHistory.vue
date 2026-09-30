<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import {
    creditDays,
    formatCredits,
    formatLedgerDate,
} from '@/lib/leave-credits';
import type { LeaveCredit } from '@/types/leave-credits';

const props = withDefaults(
    defineProps<{
        credits: LeaveCredit[];
        /** On the company-wide feed, where rows belong to different people. */
        showEmployee?: boolean;
        emptyLabel?: string;
    }>(),
    {
        showEmployee: false,
        emptyLabel: 'No credit movements recorded yet.',
    },
);

/**
 * Earning credits reads green, spending them red. The type alone is not
 * enough -- a correction can go either way.
 */
const toneFor = (credit: LeaveCredit): string =>
    credit.days >= 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400';

const variantFor = (
    credit: LeaveCredit,
): 'default' | 'secondary' | 'outline' | 'destructive' =>
    credit.days >= 0 ? 'secondary' : 'outline';

const hasNotes = computed(() =>
    props.credits.some((credit) => credit.note || credit.recorded_by),
);
</script>

<template>
    <div>
        <p v-if="credits.length === 0" class="text-sm text-muted-foreground">
            {{ emptyLabel }}
        </p>

        <div v-else class="overflow-x-auto">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Date</TableHead>
                        <TableHead v-if="showEmployee">Employee</TableHead>
                        <TableHead>Movement</TableHead>
                        <TableHead class="text-right">Days</TableHead>
                        <TableHead class="text-right">Balance</TableHead>
                        <TableHead v-if="hasNotes">Details</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="credit in credits" :key="credit.id">
                        <TableCell class="whitespace-nowrap">
                            <TooltipProvider>
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <span class="cursor-default">
                                            {{
                                                formatLedgerDate(
                                                    credit.effective_date,
                                                )
                                            }}
                                        </span>
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        Recorded {{ credit.created_at ?? '—' }}
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>
                        </TableCell>
                        <TableCell v-if="showEmployee" class="font-medium">
                            {{ credit.employee_name ?? '—' }}
                        </TableCell>
                        <TableCell>
                            <Badge :variant="variantFor(credit)">
                                {{ credit.type_label }}
                            </Badge>
                        </TableCell>
                        <TableCell
                            class="text-right font-semibold tabular-nums"
                            :class="toneFor(credit)"
                        >
                            {{ creditDays(credit.days) }}
                        </TableCell>
                        <TableCell
                            class="text-right whitespace-nowrap tabular-nums"
                        >
                            <span class="text-muted-foreground">
                                {{ formatCredits(credit.balance_before) }} →
                            </span>
                            <span class="font-semibold">
                                {{ formatCredits(credit.balance_after) }}
                            </span>
                        </TableCell>
                        <TableCell v-if="hasNotes" class="max-w-56">
                            <TooltipProvider v-if="credit.note">
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <p
                                            class="cursor-default truncate text-sm"
                                        >
                                            {{ credit.note }}
                                        </p>
                                    </TooltipTrigger>
                                    <TooltipContent class="max-w-xs">
                                        {{ credit.note }}
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>
                            <p
                                v-if="credit.recorded_by"
                                class="text-xs text-muted-foreground"
                            >
                                by {{ credit.recorded_by }}
                            </p>
                            <span
                                v-if="!credit.note && !credit.recorded_by"
                                class="text-muted-foreground"
                                >—</span
                            >
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </div>
</template>

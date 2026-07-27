<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Boxes,
    ChevronRight,
    ClipboardList,
    FileSignature,
    Inbox,
    KeyRound,
    PackageCheck,
} from 'lucide-vue-next';
import { Card } from '@/components/ui/card';
import * as adminAccounts from '@/routes/admin/accounts';
import * as adminAssets from '@/routes/admin/assets';
import { dashboard as inventoryDashboard } from '@/routes/admin/inventory';
import * as adminIssuances from '@/routes/admin/issuances';
import * as adminRequests from '@/routes/admin/requests';

defineProps<{
    inventory: {
        totalAssets: number;
        availableAssets: number;
        assignedAssets: number;
        retiredAssets: number;
        activeAccounts: number;
        totalIssuances: number;
        pendingSignatures: number;
        pendingRequests: number;
    };
    assetsByType: {
        type: string;
        label: string;
        total: number;
        available: number;
    }[];
    pendingRequests: {
        id: number;
        employee_name: string | null;
        summary: string;
        submitted_at: string;
    }[];
    awaitingSignature: {
        id: number;
        employee_name: string | null;
        issued_date: string;
        items: number;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Inventory', href: inventoryDashboard() }],
    },
});

const formatDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};

const utilisation = (row: { total: number; available: number }) =>
    row.total === 0
        ? 0
        : Math.round(((row.total - row.available) / row.total) * 100);
</script>

<template>
    <Head title="Inventory Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <!-- ALERT -->
        <Link
            v-if="inventory.pendingRequests > 0"
            :href="adminRequests.index().url"
            class="group flex items-center gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 transition hover:bg-amber-500/15"
        >
            <AlertCircle class="h-5 w-5 shrink-0 text-amber-600" />
            <p class="text-sm font-medium text-amber-700 dark:text-amber-400">
                {{ inventory.pendingRequests }}
                {{ inventory.pendingRequests === 1 ? 'request' : 'requests' }}
                awaiting your review.
            </p>
            <ChevronRight
                class="ml-auto h-4 w-4 text-amber-600 transition group-hover:translate-x-0.5"
            />
        </Link>

        <div>
            <h1 class="text-2xl font-bold tracking-tight">Inventory</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Equipment, accounts, issuances, and requests.
            </p>
        </div>

        <!-- STAT CARDS -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Link
                :href="adminAssets.index().url"
                class="group rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500/15 to-sky-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-sky-500/20 text-sky-600 dark:text-sky-400"
                    >
                        <Boxes class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-sky-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ inventory.totalAssets }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Total Assets · {{ inventory.retiredAssets }} retired
                </p>
            </Link>

            <div
                class="rounded-xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500/15 to-emerald-500/5 p-5"
            >
                <div
                    class="grid h-10 w-10 place-items-center rounded-lg bg-emerald-500/20 text-emerald-600 dark:text-emerald-400"
                >
                    <PackageCheck class="h-5 w-5" />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ inventory.availableAssets }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Available · {{ inventory.assignedAssets }} assigned
                </p>
            </div>

            <Link
                :href="adminIssuances.index().url"
                class="group rounded-xl border border-violet-500/20 bg-gradient-to-br from-violet-500/15 to-violet-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-violet-500/20 text-violet-600 dark:text-violet-400"
                    >
                        <ClipboardList class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-violet-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ inventory.pendingSignatures }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Awaiting Signature · {{ inventory.totalIssuances }} issued
                </p>
            </Link>

            <Link
                :href="adminAccounts.index().url"
                class="group rounded-xl border border-amber-500/20 bg-gradient-to-br from-amber-500/15 to-amber-500/5 p-5 transition hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400"
                    >
                        <KeyRound class="h-5 w-5" />
                    </div>
                    <ArrowRight
                        class="h-4 w-4 text-amber-600/60 transition group-hover:translate-x-0.5"
                    />
                </div>
                <p class="mt-4 text-3xl font-black">
                    {{ inventory.activeAccounts }}
                </p>
                <p class="text-xs font-medium text-muted-foreground">
                    Active Accounts
                </p>
            </Link>
        </div>

        <!-- PENDING REQUESTS + AWAITING SIGNATURE -->
        <div class="grid gap-4 lg:grid-cols-2">
            <Card class="gap-0 p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div
                            class="grid h-8 w-8 place-items-center rounded-lg bg-primary/10 text-primary"
                        >
                            <Inbox class="h-4 w-4" />
                        </div>
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Pending Requests
                        </p>
                    </div>
                    <Link
                        :href="adminRequests.index().url"
                        class="text-xs font-medium text-primary hover:underline"
                    >
                        View all
                    </Link>
                </div>

                <div
                    v-if="pendingRequests.length === 0"
                    class="mt-6 py-8 text-center text-sm text-muted-foreground"
                >
                    No requests are waiting on you.
                </div>
                <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                    <li
                        v-for="request in pendingRequests"
                        :key="request.id"
                        class="flex items-center gap-3 py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">
                                {{
                                    request.employee_name ?? 'Unknown employee'
                                }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ request.summary || 'No items listed' }} ·
                                {{ formatDate(request.submitted_at) }}
                            </p>
                        </div>
                        <Link
                            :href="adminRequests.index().url"
                            class="shrink-0 rounded-md border border-input px-3 py-1.5 text-xs font-medium transition hover:bg-accent"
                        >
                            Review
                        </Link>
                    </li>
                </ul>
            </Card>

            <Card class="gap-0 p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div
                            class="grid h-8 w-8 place-items-center rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400"
                        >
                            <FileSignature class="h-4 w-4" />
                        </div>
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Awaiting Signature
                        </p>
                    </div>
                    <Link
                        :href="adminIssuances.index().url"
                        class="text-xs font-medium text-primary hover:underline"
                    >
                        View all
                    </Link>
                </div>

                <div
                    v-if="awaitingSignature.length === 0"
                    class="mt-6 py-8 text-center text-sm text-muted-foreground"
                >
                    Every issuance has been acknowledged.
                </div>
                <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                    <li
                        v-for="issuance in awaitingSignature"
                        :key="issuance.id"
                        class="flex items-center gap-3 py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">
                                {{
                                    issuance.employee_name ?? 'Unknown employee'
                                }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ issuance.items }}
                                {{ issuance.items === 1 ? 'item' : 'items' }} ·
                                issued {{ formatDate(issuance.issued_date) }}
                            </p>
                        </div>
                        <Link
                            :href="adminIssuances.show(issuance.id).url"
                            class="shrink-0 rounded-md border border-input px-3 py-1.5 text-xs font-medium transition hover:bg-accent"
                        >
                            Open
                        </Link>
                    </li>
                </ul>
            </Card>
        </div>

        <!-- ASSETS BY TYPE -->
        <Card class="gap-0 p-5">
            <div class="flex items-center justify-between">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Assets by Type
                </p>
                <Link
                    :href="adminAssets.index().url"
                    class="text-xs font-medium text-primary hover:underline"
                >
                    Manage
                </Link>
            </div>

            <div
                v-if="assetsByType.length === 0"
                class="mt-6 py-8 text-center text-sm text-muted-foreground"
            >
                No assets have been added yet.
            </div>
            <ul v-else class="mt-4 space-y-3">
                <li v-for="row in assetsByType" :key="row.type">
                    <div class="flex items-center justify-between text-sm">
                        <span class="truncate font-medium">{{
                            row.label
                        }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ row.available }} of {{ row.total }} available
                        </span>
                    </div>
                    <div
                        class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            class="h-full rounded-full bg-primary"
                            :style="{ width: `${utilisation(row)}%` }"
                        ></div>
                    </div>
                </li>
            </ul>
        </Card>
    </div>
</template>

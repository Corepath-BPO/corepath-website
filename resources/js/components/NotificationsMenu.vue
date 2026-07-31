<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Banknote,
    Bell,
    FileClock,
    FileSignature,
    Inbox,
    Megaphone,
    Pin,
    UserPlus,
} from 'lucide-vue-next';
import type { FunctionalComponent } from 'vue';
import { computed } from 'vue';
import { show as my201File } from '@/actions/App/Http/Controllers/Employee/My201FileController';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { myAssets } from '@/routes';
import * as adminAnnouncements from '@/routes/admin/announcements';
import * as adminApplications from '@/routes/admin/applications';
import * as adminChangeRequests from '@/routes/admin/change-requests';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as adminLeaveRequests from '@/routes/admin/leave-requests';
import * as adminRequests from '@/routes/admin/requests';

type Announcement = {
    id: number;
    title: string;
    body: string;
    is_pinned: boolean;
    author_name: string | null;
    created_at: string | null;
};

type ApprovalItem = {
    key: string;
    icon: FunctionalComponent;
    message: string;
    href: string;
};

const page = usePage();

const announcements = computed<Announcement[]>(
    () => (page.props.announcementFeed as Announcement[] | undefined) ?? [],
);

const approvals = computed(
    () =>
        page.props.hrApprovals ?? {
            leaves: 0,
            changeRequests: 0,
            monetizations: 0,
        },
);

const pendingAgreements = computed<number>(
    () => (page.props.pendingAgreements as number | undefined) ?? 0,
);

const pendingAssetRequests = computed<number>(
    () => (page.props.pendingAssetRequests as number | undefined) ?? 0,
);

const newApplications = computed<number>(
    () => (page.props.newApplications as number | undefined) ?? 0,
);

const pendingDeclaration = computed<boolean>(
    () => page.props.pendingDeclaration === true,
);

/** Only the queues with something waiting, so the bell never lists empty work. */
const approvalItems = computed<ApprovalItem[]>(() => {
    const { leaves, changeRequests, monetizations } = approvals.value;
    const items: ApprovalItem[] = [];

    // The user's own obligations come first: nobody else can clear these for
    // them, and the 201 declaration blocks nothing, so without a prompt it is
    // simply never done.
    if (pendingDeclaration.value) {
        items.push({
            key: 'declaration',
            icon: FileSignature,
            message:
                'Your Employee Information Sheet needs your certification.',
            href: my201File.url(),
        });
    }

    if (pendingAgreements.value > 0) {
        items.push({
            key: 'agreements',
            icon: FileSignature,
            message: `${pendingAgreements.value} agreement${pendingAgreements.value === 1 ? '' : 's'} awaiting your signature.`,
            href: myAssets().url,
        });
    }

    if (leaves > 0) {
        items.push({
            key: 'leaves',
            icon: AlertCircle,
            message: `You have ${leaves} leave ${leaves === 1 ? 'request' : 'requests'} awaiting your approval.`,
            href: adminLeaveRequests.index().url,
        });
    }

    if (changeRequests > 0) {
        items.push({
            key: 'change-requests',
            icon: FileClock,
            message: `${changeRequests} Information Sheet ${changeRequests === 1 ? 'correction' : 'corrections'} requested by staff.`,
            href: adminChangeRequests.index().url,
        });
    }

    if (monetizations > 0) {
        items.push({
            key: 'monetizations',
            icon: Banknote,
            message: `You have ${monetizations} leave cash-out ${monetizations === 1 ? 'request' : 'requests'} awaiting your approval.`,
            href: adminLeaveMonetizations.index().url,
        });
    }

    if (pendingAssetRequests.value > 0) {
        items.push({
            key: 'asset-requests',
            icon: Inbox,
            message: `${pendingAssetRequests.value} asset ${pendingAssetRequests.value === 1 ? 'request' : 'requests'} awaiting review.`,
            href: adminRequests.index().url,
        });
    }

    if (newApplications.value > 0) {
        items.push({
            key: 'applications',
            icon: UserPlus,
            message: `${newApplications.value} new job ${newApplications.value === 1 ? 'application' : 'applications'} to review.`,
            // Filtered to the ones nobody has triaged, which is what the count
            // counts -- landing on the full list would not match the badge.
            href: adminApplications.index({ query: { status: 'new' } }).url,
        });
    }

    return items;
});

const totalCount = computed(
    () => approvalItems.value.length + announcements.value.length,
);

/** Only admins can reach the announcements screen, so only they get the link. */
const canManageAnnouncements = computed(
    () => page.props.auth?.user?.is_admin === true,
);
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                title="Notifications"
            >
                <Bell class="h-4 w-4" />
                <span
                    v-if="totalCount > 0"
                    class="absolute top-1 right-1 grid h-4 min-w-4 place-items-center rounded-full bg-destructive px-1 text-[10px] font-bold text-white"
                >
                    {{ totalCount }}
                </span>
                <span class="sr-only">Notifications</span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-84">
            <DropdownMenuLabel>Notifications</DropdownMenuLabel>
            <DropdownMenuSeparator />

            <p
                v-if="totalCount === 0"
                class="px-2 py-6 text-center text-sm text-muted-foreground"
            >
                You're all caught up.
            </p>

            <!-- NEEDS ACTION -->
            <DropdownMenuItem
                v-for="item in approvalItems"
                :key="item.key"
                as-child
            >
                <Link :href="item.href" class="flex w-full items-start gap-2">
                    <component
                        :is="item.icon"
                        class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"
                    />
                    <span class="text-sm">{{ item.message }}</span>
                </Link>
            </DropdownMenuItem>

            <!-- ANNOUNCEMENTS -->
            <template v-if="announcements.length > 0">
                <DropdownMenuSeparator v-if="approvalItems.length > 0" />
                <DropdownMenuLabel
                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Megaphone class="h-3.5 w-3.5" />
                    Announcements
                </DropdownMenuLabel>

                <div
                    v-for="announcement in announcements"
                    :key="announcement.id"
                    class="flex flex-col gap-0.5 px-2 py-2"
                >
                    <div class="flex items-center gap-1.5">
                        <Pin
                            v-if="announcement.is_pinned"
                            class="h-3 w-3 shrink-0 text-primary"
                        />
                        <p class="text-sm font-medium">
                            {{ announcement.title }}
                        </p>
                    </div>
                    <p class="line-clamp-2 text-xs text-muted-foreground">
                        {{ announcement.body }}
                    </p>
                    <p class="text-[10px] text-muted-foreground">
                        {{ announcement.created_at }}
                    </p>
                </div>

                <template v-if="canManageAnnouncements">
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child>
                        <Link
                            :href="adminAnnouncements.index().url"
                            class="w-full text-sm font-medium text-primary"
                        >
                            Manage announcements
                        </Link>
                    </DropdownMenuItem>
                </template>
            </template>
        </DropdownMenuContent>
    </DropdownMenu>
</template>

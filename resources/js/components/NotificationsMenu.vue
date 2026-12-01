<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Banknote,
    Bell,
    CalendarClock,
    CircleCheck,
    CircleX,
    ClipboardCheck,
    FileClock,
    FileSignature,
    Inbox,
    Megaphone,
    Package,
    Pin,
    ShieldAlert,
    Timer,
    Trophy,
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
import { dashboard, myAssets, wallOfFame } from '@/routes';
import * as adminAnnouncements from '@/routes/admin/announcements';
import * as adminApplications from '@/routes/admin/applications';
import * as adminAttendanceRequests from '@/routes/admin/attendance-requests';
import * as adminChangeRequests from '@/routes/admin/change-requests';
import * as adminDisciplinaryReviews from '@/routes/admin/disciplinary-reviews';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as adminLeaveRequests from '@/routes/admin/leave-requests';
import * as adminOvertimeRequests from '@/routes/admin/overtime-requests';
import * as adminRequests from '@/routes/admin/requests';
import * as announcementRoutes from '@/routes/announcements';
import * as assetApprovalRoutes from '@/routes/asset-approvals';
import * as cashAdvanceApprovalRoutes from '@/routes/cash-advances/approvals';
import * as decisionNotifications from '@/routes/decision-notifications';
import * as disciplinaryRecords from '@/routes/disciplinary-records';
import * as leaveApprovalRoutes from '@/routes/leave-approvals';
import * as overtimeApprovalRoutes from '@/routes/overtime-approvals';
import * as teamDisciplinaryRecords from '@/routes/team/disciplinary-records';

type Announcement = {
    id: number;
    title: string;
    body: string;
    is_pinned: boolean;
    is_read: boolean;
    author_name: string | null;
    created_at: string | null;
    posted_on: string | null;
};

type ApprovalItem = {
    key: string;
    icon: FunctionalComponent;
    message: string;
    href: string;
};

type Decision = {
    id: string;
    message: string;
    approved: boolean;
    at: string | null;
};

type AwardNews = {
    id: number;
    title: string;
    recipient: string;
    period: string;
    is_mine: boolean;
    is_public: boolean;
};

const page = usePage();

const announcements = computed<Announcement[]>(
    () => (page.props.announcementFeed as Announcement[] | undefined) ?? [],
);

const award = computed<AwardNews | null>(
    () => (page.props.awardFeed as AwardNews | null | undefined) ?? null,
);

/** Congratulations to the recipient, news to everyone else. */
const awardMessage = computed<string>(() => {
    if (award.value === null) {
        return '';
    }

    const { is_mine, recipient, title, period } = award.value;

    return is_mine
        ? `You were named ${title} — ${period}.`
        : `${recipient} was named ${title} — ${period}.`;
});

/**
 * The public wall only exists for a published award; an internal one is read
 * on the dashboard, where the honoree card is.
 */
const awardHref = computed<string>(() =>
    award.value?.is_public ? wallOfFame.url() : dashboard.url(),
);

const approvals = computed(
    () =>
        page.props.hrApprovals ?? {
            leaves: 0,
            changeRequests: 0,
            monetizations: 0,
            attendanceRequests: 0,
            overtime: 0,
            overtimeSince: null,
            disciplineReviews: 0,
        },
);

/** HR's or a supervisor's ruling on the user's own requests, unread only. */
const decisions = computed<Decision[]>(
    () => (page.props.decisionFeed as Decision[] | undefined) ?? [],
);

const unreadDecisions = computed<number>(
    () => (page.props.unreadDecisions as number | undefined) ?? 0,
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

const disciplineRepliesToRead = computed<number>(
    () => (page.props.disciplineRepliesToRead as number | undefined) ?? 0,
);

const disciplineNeedingAttention = computed<number>(
    () => (page.props.disciplineNeedingAttention as number | undefined) ?? 0,
);

const leaveApprovalsAwaitingMe = computed<number>(
    () => (page.props.leaveApprovalsAwaitingMe as number | undefined) ?? 0,
);

const overtimeApprovalsAwaitingMe = computed<number>(
    () => (page.props.overtimeApprovalsAwaitingMe as number | undefined) ?? 0,
);

const assetApprovalsAwaitingMe = computed<number>(
    () => (page.props.assetApprovalsAwaitingMe as number | undefined) ?? 0,
);

const cashAdvancesAwaitingMe = computed<number>(
    () => (page.props.cashAdvancesAwaitingMe as number | undefined) ?? 0,
);

/** Only the queues with something waiting, so the bell never lists empty work. */
const approvalItems = computed<ApprovalItem[]>(() => {
    const {
        leaves,
        changeRequests,
        monetizations,
        attendanceRequests,
        overtime,
        overtimeSince,
        disciplineReviews,
    } = approvals.value;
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

    // Worded as "HR record" with no count and a neutral icon: the bell is
    // read over someone's shoulder, and "disciplinary" would tell the room.
    if (disciplineNeedingAttention.value > 0) {
        items.push({
            key: 'discipline',
            icon: AlertCircle,
            message: 'An HR record needs your attention.',
            href: disciplinaryRecords.index().url,
        });
    }

    // Queues waiting on this person as a supervisor or named approver -- the
    // sidebar's Approvals group, which a non-admin otherwise only sees as a
    // badge when the sidebar is open.
    const leaveApprovals = leaveApprovalsAwaitingMe.value;

    if (leaveApprovals > 0) {
        items.push({
            key: 'leave-approvals',
            icon: ClipboardCheck,
            message: `${leaveApprovals} leave ${leaveApprovals === 1 ? 'request' : 'requests'} from your team awaiting your approval.`,
            href: leaveApprovalRoutes.index().url,
        });
    }

    const overtimeApprovals = overtimeApprovalsAwaitingMe.value;

    if (overtimeApprovals > 0) {
        items.push({
            key: 'overtime-approvals',
            icon: Timer,
            message: `${overtimeApprovals} overtime ${overtimeApprovals === 1 ? 'request' : 'requests'} from your team awaiting your approval.`,
            href: overtimeApprovalRoutes.index().url,
        });
    }

    const assetApprovals = assetApprovalsAwaitingMe.value;

    if (assetApprovals > 0) {
        items.push({
            key: 'asset-approvals',
            icon: Package,
            message: `${assetApprovals} asset ${assetApprovals === 1 ? 'request' : 'requests'} from your team awaiting your endorsement.`,
            href: assetApprovalRoutes.index().url,
        });
    }

    const cashAdvanceApprovals = cashAdvancesAwaitingMe.value;

    if (cashAdvanceApprovals > 0) {
        items.push({
            key: 'cash-advance-approvals',
            icon: Banknote,
            message: `${cashAdvanceApprovals} cash advance ${cashAdvanceApprovals === 1 ? 'request' : 'requests'} awaiting your approval.`,
            href: cashAdvanceApprovalRoutes.index().url,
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

    if (attendanceRequests > 0) {
        items.push({
            key: 'attendance-requests',
            icon: CalendarClock,
            message: `${attendanceRequests} attendance ${attendanceRequests === 1 ? 'correction' : 'corrections'} requested by staff.`,
            href: adminAttendanceRequests.index().url,
        });
    }

    // Company-wide, for HR: anything a supervisor has not yet ruled on.
    if (overtime > 0) {
        items.push({
            key: 'overtime',
            icon: Timer,
            message: `${overtime} overtime ${overtime === 1 ? 'request' : 'requests'} awaiting a decision.`,
            // From the oldest undecided one: the list otherwise opens on this
            // month only, and earlier requests would be counted but not shown.
            href: adminOvertimeRequests.index(
                overtimeSince ? { query: { from: overtimeSince } } : undefined,
            ).url,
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

    // A count only, never a name: the bell is read over someone's shoulder.
    if (disciplineReviews > 0) {
        items.push({
            key: 'discipline-reviews',
            icon: ShieldAlert,
            message: `${disciplineReviews} disciplinary ${disciplineReviews === 1 ? 'reply' : 'replies'} awaiting your review.`,
            href: adminDisciplinaryReviews.index().url,
        });
    }

    // For the supervisor or whoever filed it. Cleared by opening the team
    // screen, where the replies are. A count only, never a name.
    if (disciplineRepliesToRead.value > 0) {
        const replies = disciplineRepliesToRead.value;

        items.push({
            key: 'discipline-replies',
            icon: Inbox,
            message: `${replies} new ${replies === 1 ? 'reply' : 'replies'} from your team on an HR record.`,
            href: teamDisciplinaryRecords.index().url,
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

/**
 * Unread only. Counting every announcement that exists left a badge nobody
 * could clear -- one posted in June was still on the bell in August.
 */
const unreadAnnouncements = computed<number>(
    () => (page.props.unreadAnnouncements as number | undefined) ?? 0,
);

const totalCount = computed(
    () =>
        approvalItems.value.length +
        unreadDecisions.value +
        unreadAnnouncements.value +
        (award.value === null ? 0 : 1),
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

            <!-- DECISIONS ON MY REQUESTS -->
            <template v-if="decisions.length > 0">
                <DropdownMenuSeparator v-if="approvalItems.length > 0" />
                <DropdownMenuLabel
                    class="flex items-center justify-between gap-1.5 text-xs text-muted-foreground"
                >
                    <span class="flex items-center gap-1.5">
                        <CircleCheck class="h-3.5 w-3.5" />
                        Your requests
                    </span>
                    <Link
                        :href="decisionNotifications.readAll().url"
                        method="post"
                        as="button"
                        preserve-scroll
                        class="font-medium text-primary hover:underline"
                    >
                        Mark all read
                    </Link>
                </DropdownMenuLabel>
                <DropdownMenuItem
                    v-for="decision in decisions"
                    :key="decision.id"
                    as-child
                >
                    <Link
                        :href="decisionNotifications.open(decision.id).url"
                        method="post"
                        as="button"
                        class="flex w-full items-start gap-2 text-left"
                    >
                        <component
                            :is="decision.approved ? CircleCheck : CircleX"
                            :class="[
                                'mt-0.5 h-4 w-4 shrink-0',
                                decision.approved
                                    ? 'text-emerald-600'
                                    : 'text-destructive',
                            ]"
                        />
                        <span class="flex flex-col gap-0.5">
                            <span class="text-sm">{{ decision.message }}</span>
                            <span
                                v-if="decision.at"
                                class="text-[10px] text-muted-foreground"
                            >
                                {{ decision.at }}
                            </span>
                        </span>
                    </Link>
                </DropdownMenuItem>
                <p
                    v-if="unreadDecisions > decisions.length"
                    class="px-2 pb-1 text-xs text-muted-foreground"
                >
                    and {{ unreadDecisions - decisions.length }} more
                </p>
            </template>

            <!-- RECOGNITION -->
            <template v-if="award">
                <DropdownMenuSeparator
                    v-if="approvalItems.length > 0 || decisions.length > 0"
                />
                <DropdownMenuLabel
                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Trophy class="h-3.5 w-3.5" />
                    Recognition
                </DropdownMenuLabel>
                <DropdownMenuItem as-child>
                    <Link
                        :href="awardHref"
                        class="flex w-full items-start gap-2"
                    >
                        <Trophy class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
                        <span class="text-sm">{{ awardMessage }}</span>
                    </Link>
                </DropdownMenuItem>
            </template>

            <!-- ANNOUNCEMENTS -->
            <template v-if="announcements.length > 0">
                <DropdownMenuSeparator
                    v-if="
                        approvalItems.length > 0 ||
                        decisions.length > 0 ||
                        award
                    "
                />
                <DropdownMenuLabel
                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Megaphone class="h-3.5 w-3.5" />
                    Announcements
                </DropdownMenuLabel>

                <!--
                    Each one opens the announcement rather than dead-ending in
                    the menu: the body is clamped to two lines here, and a
                    notice longer than that used to be unreadable.
                -->
                <DropdownMenuItem
                    v-for="announcement in announcements"
                    :key="announcement.id"
                    as-child
                >
                    <Link
                        :href="
                            announcementRoutes.index({
                                query: { open: announcement.id },
                            }).url
                        "
                        class="flex w-full flex-col items-start gap-0.5"
                    >
                        <div class="flex w-full items-center gap-1.5">
                            <span
                                v-if="!announcement.is_read"
                                class="h-1.5 w-1.5 shrink-0 rounded-full bg-primary"
                                aria-label="Unread"
                            />
                            <Pin
                                v-if="announcement.is_pinned"
                                class="h-3 w-3 shrink-0 text-primary"
                            />
                            <p
                                :class="[
                                    'text-sm',
                                    announcement.is_read
                                        ? 'font-medium'
                                        : 'font-semibold',
                                ]"
                            >
                                {{ announcement.title }}
                            </p>
                        </div>
                        <p class="line-clamp-2 text-xs text-muted-foreground">
                            {{ announcement.body }}
                        </p>
                        <p class="text-[10px] text-muted-foreground">
                            {{ announcement.posted_on }}
                        </p>
                    </Link>
                </DropdownMenuItem>

                <DropdownMenuSeparator />
                <DropdownMenuItem as-child>
                    <Link
                        :href="announcementRoutes.index().url"
                        class="w-full text-sm font-medium text-primary"
                    >
                        See all announcements
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem v-if="canManageAnnouncements" as-child>
                    <Link
                        :href="adminAnnouncements.index().url"
                        class="w-full text-sm font-medium text-primary"
                    >
                        Manage announcements
                    </Link>
                </DropdownMenuItem>
            </template>
        </DropdownMenuContent>
    </DropdownMenu>
</template>

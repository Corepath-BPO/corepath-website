<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Banknote,
    Boxes,
    Briefcase,
    Building2,
    CalendarClock,
    CalendarDays,
    Check,
    ChevronsUpDown,
    ClipboardCheck,
    ClipboardList,
    Clock,
    FileStack,
    FileText,
    FolderTree,
    Gauge,
    GraduationCap,
    IdCard,
    Image,
    Images,
    Inbox,
    KeyRound,
    Laptop,
    LayoutGrid,
    Mail,
    Megaphone,
    MessageSquareQuote,
    Newspaper,
    Package,
    ScrollText,
    Settings2,
    Scale,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Target,
    Timer,
    Trophy,
    UserPlus,
    UserRound,
    Users,
    Wallet,
    FileClock,
} from 'lucide-vue-next';
import { computed, onMounted, watch } from 'vue';
import { show as my201File } from '@/actions/App/Http/Controllers/Employee/My201FileController';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { isWorkspace, useWorkspace } from '@/composables/useWorkspace';
import type { Workspace } from '@/composables/useWorkspace';
import { dashboard, myAssets, myTime } from '@/routes';
import * as adminAccounts from '@/routes/admin/accounts';
import * as adminAnnouncements from '@/routes/admin/announcements';
import * as adminApplications from '@/routes/admin/applications';
import * as adminAssets from '@/routes/admin/assets';
import * as adminAttendance from '@/routes/admin/attendance';
import * as adminAttendanceRequests from '@/routes/admin/attendance-requests';
import * as adminAwards from '@/routes/admin/awards';
import * as adminBooking from '@/routes/admin/booking';
import * as adminCareers from '@/routes/admin/careers';
import * as adminChangeRequests from '@/routes/admin/change-requests';
import * as adminCompanyPolicies from '@/routes/admin/company-policies';
import * as adminCompetencies from '@/routes/admin/competencies';
import * as adminConsultations from '@/routes/admin/consultations';
import * as adminDepartments from '@/routes/admin/departments';
import * as adminDisciplinaryCases from '@/routes/admin/disciplinary-cases';
import * as adminDocuments from '@/routes/admin/documents';
import * as adminGallery from '@/routes/admin/gallery';
import * as adminHr from '@/routes/admin/hr';
import * as adminIssuances from '@/routes/admin/issuances';
import * as adminJobDescriptions from '@/routes/admin/job-descriptions';
import * as adminKpiReviews from '@/routes/admin/kpi-reviews';
import * as adminLearning from '@/routes/admin/learning';
import * as adminLeaveCredits from '@/routes/admin/leave-credits';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as adminLeaveRequests from '@/routes/admin/leave-requests';
import * as adminOvertimeRequests from '@/routes/admin/overtime-requests';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';
import * as adminPerformanceEvaluations from '@/routes/admin/performance-evaluations';
import * as adminPositions from '@/routes/admin/positions';
import * as adminPostCategories from '@/routes/admin/post-categories';
import * as adminPosts from '@/routes/admin/posts';
import * as adminRequests from '@/routes/admin/requests';
import * as adminShifts from '@/routes/admin/shifts';
import * as adminSpotlights from '@/routes/admin/spotlights';
import * as adminStaff from '@/routes/admin/staff';
import * as adminTestimonials from '@/routes/admin/testimonials';
import * as adminToolUsage from '@/routes/admin/tool-usage';
import * as adminTrust from '@/routes/admin/trust';
import * as adminUsers from '@/routes/admin/users';
import * as adminWallOfFame from '@/routes/admin/wall-of-fame';
import * as announcementRoutes from '@/routes/announcements';
import * as assetApprovals from '@/routes/asset-approvals';
import * as cashAdvances from '@/routes/cash-advances';
import * as cashAdvanceApprovals from '@/routes/cash-advances/approvals';
import * as companyPolicies from '@/routes/company-policies';
import * as disciplinaryRecords from '@/routes/disciplinary-records';
import * as kpiReviews from '@/routes/kpi-reviews';
import * as learning from '@/routes/learning';
import * as leaveApprovals from '@/routes/leave-approvals';
import * as leaves from '@/routes/leaves';
import * as overtime from '@/routes/overtime';
import * as overtimeApprovals from '@/routes/overtime-approvals';
import * as performanceEvaluations from '@/routes/performance-evaluations';
import * as teamDisciplinaryRecords from '@/routes/team/disciplinary-records';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.is_admin === true);

const moduleAccess = computed<string[]>(
    () => page.props.auth?.user?.module_access ?? [],
);

const pendingAgreements = computed<number>(
    () => (page.props.pendingAgreements as number | undefined) ?? 0,
);

const pendingAssetRequests = computed<number>(
    () => (page.props.pendingAssetRequests as number | undefined) ?? 0,
);

const unreadAnnouncements = computed<number>(
    () => (page.props.unreadAnnouncements as number | undefined) ?? 0,
);

const unresolvedDiscipline = computed<number>(
    () => (page.props.unresolvedDiscipline as number | undefined) ?? 0,
);

const kpiReviewsAwaitingMe = computed<number>(
    () => (page.props.kpiReviewsAwaitingMe as number | undefined) ?? 0,
);

/** Whether anyone reports to this account, which is what earns the approvals
 * screen — separate from the badge, so the link is still there on a quiet day. */
const supervisesStaff = computed<boolean>(
    () => (page.props.supervisesStaff as boolean | undefined) ?? false,
);

const leaveApprovalsAwaitingMe = computed<number>(
    () => (page.props.leaveApprovalsAwaitingMe as number | undefined) ?? 0,
);

const assetApprovalsAwaitingMe = computed<number>(
    () => (page.props.assetApprovalsAwaitingMe as number | undefined) ?? 0,
);

const reviewsCashAdvances = computed<boolean>(
    () => (page.props.reviewsCashAdvances as boolean | undefined) ?? false,
);

const overtimeApprovalsAwaitingMe = computed<number>(
    () => (page.props.overtimeApprovalsAwaitingMe as number | undefined) ?? 0,
);

const cashAdvancesAwaitingMe = computed<number>(
    () => (page.props.cashAdvancesAwaitingMe as number | undefined) ?? 0,
);

const evaluationsAwaitingMe = computed<number>(
    () => (page.props.evaluationsAwaitingMe as number | undefined) ?? 0,
);

const canAccess = (value: Workspace): boolean =>
    value === 'personal' ||
    !isAdmin.value ||
    moduleAccess.value.includes(value);

const { workspace, setWorkspace, workspaceDashboard } = useWorkspace();

const workspaces: { value: Workspace; label: string; icon: typeof Users }[] = [
    { value: 'personal', label: 'Personal', icon: UserRound },
    { value: 'hr', label: 'Human Resources', icon: Users },
    { value: 'recruitment', label: 'Recruitment', icon: UserPlus },
    { value: 'inventory', label: 'Inventory', icon: Package },
    { value: 'company', label: 'Company Settings', icon: Settings2 },
];

const availableWorkspaces = computed(() =>
    workspaces.filter((option) => canAccess(option.value)),
);

const activeWorkspace = computed(
    () =>
        availableWorkspaces.value.find((w) => w.value === workspace.value) ??
        availableWorkspaces.value[0] ??
        workspaces[0],
);

const ensureAccessibleWorkspace = (): void => {
    // Non-admins have only the personal workspace. Without this they keep
    // whatever is in localStorage -- or the default -- and every admin
    // workspace resolves to a route the admin middleware rejects with 403.
    if (!isAdmin.value) {
        if (workspace.value !== 'personal') {
            setWorkspace('personal');
        }

        return;
    }

    if (!canAccess(workspace.value)) {
        const first = availableWorkspaces.value[0];

        if (first) {
            setWorkspace(first.value);
        }
    }
};

onMounted(ensureAccessibleWorkspace);
watch(moduleAccess, ensureAccessibleWorkspace);

// Follow the URL: visiting any module page selects that workspace, so the
// switcher never disagrees with the page you're looking at. Pages that belong
// to no workspace (settings, onboarding) share null and leave it untouched.
watch(
    () => page.props.activeWorkspace,
    (value) => {
        if (isWorkspace(value)) {
            setWorkspace(value);
        }
    },
    { immediate: true },
);

const selectWorkspace = (value: Workspace): void => {
    setWorkspace(value);
    router.visit(workspaceDashboard(value).url);
};

// Each workspace lands on its own dashboard.
const dashboardItem = computed<NavItem>(() => ({
    title: 'Dashboard',
    href: workspaceDashboard(workspace.value),
    icon: LayoutGrid,
    // /admin/hr is the parent of /admin/hr/calendar, and the calendar has its
    // own entry -- without this both would light on the calendar page.
    exact: true,
}));

/**
 * A staff member's own screens, grouped the way they think about them: when
 * they worked, what the company has given them, how they are being measured,
 * and what the company is telling everyone.
 */
const personalNavGroups = computed<{ label: string; items: NavItem[] }[]>(
    () => {
        const timeAndLeave: NavItem[] = [
            { title: 'Attendance', href: myTime(), icon: Clock },
        ];

        // An admin files leave from the HR workspace, where they can also file
        // it for somebody else.
        if (!isAdmin.value) {
            timeAndLeave.push({
                title: 'Leaves',
                href: leaves.index(),
                icon: CalendarDays,
            });
        }

        // Overtime is asked for by everybody, admins included: an admin files
        // their own hours here rather than from the HR queue, which is where
        // they answer somebody else's.
        timeAndLeave.push({
            title: 'Overtime',
            href: overtime.index(),
            icon: Timer,
        });

        // Everything waiting on this person's decision, in one group rather
        // than scattered beside the things each one is about. A supervisor is
        // usually not an admin, so these live here, not in a workspace.
        const approvals: NavItem[] = [];

        if (supervisesStaff.value) {
            approvals.push(
                {
                    title: 'Leave Approvals',
                    href: leaveApprovals.index(),
                    icon: ClipboardCheck,
                    badge: leaveApprovalsAwaitingMe.value || undefined,
                },
                {
                    title: 'Overtime Approvals',
                    href: overtimeApprovals.index(),
                    icon: ClipboardCheck,
                    badge: overtimeApprovalsAwaitingMe.value || undefined,
                },
                {
                    title: 'Asset Approvals',
                    href: assetApprovals.index(),
                    icon: ClipboardCheck,
                    badge: assetApprovalsAwaitingMe.value || undefined,
                },
                // Not an approval, but it is the supervisor's other duty
                // toward their reports, so it sits with the rest of them.
                {
                    title: 'Team Discipline',
                    href: teamDisciplinaryRecords.index(),
                    icon: ShieldAlert,
                },
            );
        }

        // Cash advance is asked for against hours already worked, so for a
        // staff member it belongs with time and leave. Its approvals queue is
        // offered only to the named approvers (User::isCashAdvanceApprover())
        // and sits with the other approvals.
        timeAndLeave.push({
            title: 'Cash Advance',
            href: cashAdvances.index(),
            icon: Banknote,
        });

        if (reviewsCashAdvances.value) {
            approvals.push({
                title: 'Cash Advance Approvals',
                href: cashAdvanceApprovals.index(),
                icon: ClipboardCheck,
                badge: cashAdvancesAwaitingMe.value || undefined,
            });
        }

        return [
            { label: 'Personal', items: [dashboardItem.value] },
            { label: 'Time & Leave', items: timeAndLeave },
            ...(approvals.length
                ? [{ label: 'Approvals', items: approvals }]
                : []),
            {
                label: 'My Record',
                items: [
                    {
                        title: 'Information Sheet',
                        href: my201File(),
                        icon: IdCard,
                    },
                    {
                        title: 'Assets',
                        href: myAssets(),
                        icon: Laptop,
                        badge: pendingAgreements.value || undefined,
                    },
                    {
                        title: 'Disciplinary Records',
                        href: disciplinaryRecords.index(),
                        icon: ShieldAlert,
                        badge: unresolvedDiscipline.value || undefined,
                    },
                ],
            },
            {
                label: 'My Performance',
                items: [
                    {
                        title: 'My KPI Reviews',
                        href: kpiReviews.index(),
                        icon: Target,
                        badge: kpiReviewsAwaitingMe.value || undefined,
                    },
                    {
                        title: 'My Evaluations',
                        href: performanceEvaluations.index(),
                        icon: ClipboardList,
                        badge: evaluationsAwaitingMe.value || undefined,
                    },
                ],
            },
            {
                label: 'Company',
                items: [
                    {
                        title: 'Announcements',
                        href: announcementRoutes.index(),
                        icon: Megaphone,
                        badge: unreadAnnouncements.value || undefined,
                    },
                    {
                        title: 'Company Policies',
                        href: companyPolicies.index(),
                        icon: ScrollText,
                    },
                    {
                        title: 'Learning & Development',
                        href: learning.index(),
                        icon: GraduationCap,
                    },
                ],
            },
        ];
    },
);

/**
 * Human Resources runs to sixteen screens, which is more than anyone scans as
 * a flat list. Grouped by the question being asked: who works here, when are
 * they working, how are they doing, and how is the company arranged.
 */
const hrNavGroups: { label: string; items: NavItem[] }[] = [
    {
        label: 'People',
        items: [
            { title: 'Employees', href: adminStaff.index(), icon: IdCard },
            {
                title: 'Documents',
                href: adminDocuments.index(),
                icon: FileStack,
            },
            {
                title: 'Job Descriptions',
                href: adminJobDescriptions.index(),
                icon: FileText,
            },
            {
                title: 'Correction Requests',
                href: adminChangeRequests.index(),
                icon: FileClock,
            },
        ],
    },
    {
        label: 'Time & Leave',
        items: [
            { title: 'Attendance', href: adminAttendance.index(), icon: Clock },
            {
                title: 'Attendance Requests',
                href: adminAttendanceRequests.index(),
                icon: CalendarClock,
            },
            { title: 'Calendar', href: adminHr.calendar(), icon: CalendarDays },
            {
                title: 'Leave Requests',
                href: adminLeaveRequests.index(),
                icon: ClipboardCheck,
            },
            {
                title: 'Overtime Requests',
                href: adminOvertimeRequests.index(),
                icon: Timer,
            },
            {
                title: 'Cash-Out Requests',
                href: adminLeaveMonetizations.index(),
                icon: Banknote,
            },
            {
                title: 'Leave Credits',
                href: adminLeaveCredits.index(),
                icon: Wallet,
            },
        ],
    },
    {
        label: 'Performance',
        items: [
            {
                title: 'KPI Reviews',
                href: adminKpiReviews.index(),
                icon: Target,
            },
            {
                title: 'Performance Evaluations',
                href: adminPerformanceEvaluations.index(),
                icon: ClipboardList,
            },
            {
                title: 'Competencies',
                href: adminCompetencies.index(),
                icon: Scale,
            },
            {
                title: 'Awards & Recognition',
                href: adminAwards.index(),
                icon: Trophy,
            },
            {
                title: 'Disciplinary Cases',
                href: adminDisciplinaryCases.index(),
                icon: ShieldAlert,
            },
        ],
    },
    {
        label: 'Organization',
        items: [
            {
                title: 'Departments',
                href: adminDepartments.index(),
                icon: Building2,
            },
            {
                title: 'Positions',
                href: adminPositions.index(),
                icon: Briefcase,
            },
            {
                title: 'Shifts',
                href: adminShifts.index(),
                icon: Clock,
            },
            {
                title: 'Announcements',
                href: adminAnnouncements.index(),
                icon: Megaphone,
            },
            {
                title: 'Learning & Development',
                href: adminLearning.index(),
                icon: GraduationCap,
            },
        ],
    },
];

const careersNavItems: NavItem[] = [
    { title: 'Careers', href: adminCareers.index(), icon: Briefcase },
    { title: 'Applications', href: adminApplications.index(), icon: FileText },
];

const inventoryNavItems = computed<NavItem[]>(() => [
    { title: 'Assets', href: adminAssets.index(), icon: Boxes },
    { title: 'Issuances', href: adminIssuances.index(), icon: ClipboardList },
    {
        title: 'Requests',
        href: adminRequests.index(),
        icon: Inbox,
        badge: pendingAssetRequests.value || undefined,
    },
    { title: 'Accounts', href: adminAccounts.index(), icon: KeyRound },
]);

/**
 * Company Settings covers three different jobs -- publishing content, running
 * the marketing pages, and working the leads those pages produce -- plus the
 * admin screens that are not the website at all. Grouped so each is findable
 * without reading the whole list.
 */
const websiteNavGroups: { label: string; items: NavItem[] }[] = [
    {
        label: 'Content',
        items: [
            { title: 'Blog', href: adminPosts.index(), icon: Newspaper },
            {
                title: 'Blog Categories',
                href: adminPostCategories.index(),
                icon: FolderTree,
            },
            {
                title: 'Photo Albums',
                href: adminGallery.index(),
                icon: Images,
            },
        ],
    },
    {
        label: 'Site Pages',
        items: [
            {
                title: 'Trust & Security',
                href: adminTrust.index(),
                icon: ShieldCheck,
            },
            {
                title: 'Testimonials',
                href: adminTestimonials.index(),
                icon: MessageSquareQuote,
            },
            {
                title: 'Partner Logos',
                href: adminPartnerLogos.index(),
                icon: Image,
            },
            {
                title: 'Wall of Fame',
                href: adminWallOfFame.index(),
                icon: Trophy,
            },
            {
                title: 'Employee Spotlight',
                href: adminSpotlights.index(),
                icon: Sparkles,
            },
        ],
    },
    {
        label: 'Leads',
        items: [
            {
                title: 'Consultations',
                href: adminConsultations.index(),
                icon: Mail,
            },
            {
                title: 'Booking',
                href: adminBooking.index(),
                icon: CalendarClock,
            },
            { title: 'Tool Usage', href: adminToolUsage.index(), icon: Gauge },
        ],
    },
    {
        // Neither of these is the public website; they are the admin screens
        // this workspace happens to own.
        label: 'Administration',
        items: [
            {
                title: 'Company Policies',
                href: adminCompanyPolicies.index(),
                icon: ScrollText,
            },
            { title: 'Users', href: adminUsers.index(), icon: Users },
        ],
    },
];

/**
 * Cash advance follows the person, not the workspace.
 *
 * Everybody is paid, so everybody can ask -- including an admin, who would
 * otherwise have to leave the workspace they work in to find it. The
 * approvals queue is offered only to the named approvers, and being an
 * administrator has no bearing on that: see User::isCashAdvanceApprover().
 *
 * Kept as its own group for admins only. A staff member gets these same two
 * links inside Time & Leave, but Recruitment and Inventory have no such group
 * to fold them into, and folding them into HR's would hide them from everyone
 * standing in another workspace.
 */
const cashAdvanceNavGroup = computed<{ label: string; items: NavItem[] }>(
    () => {
        const items: NavItem[] = [
            {
                title: 'Cash Advance',
                href: cashAdvances.index(),
                icon: Banknote,
            },
        ];

        if (reviewsCashAdvances.value) {
            items.push({
                title: 'Cash Advance Approvals',
                href: cashAdvanceApprovals.index(),
                icon: ClipboardCheck,
                badge: cashAdvancesAwaitingMe.value || undefined,
            });
        }

        return { label: 'Cash Advance', items };
    },
);

/**
 * Each workspace renders as one or more labelled groups. HR and Company
 * Settings are long enough to need more than one.
 */
const adminNavGroups = computed<{ label: string; items: NavItem[] }[]>(() => [
    ...workspaceNavGroups.value,
    cashAdvanceNavGroup.value,
]);

/**
 * What a staff member sees, who has no workspace switcher.
 */
const staffNavGroups = computed<{ label: string; items: NavItem[] }[]>(
    () => personalNavGroups.value,
);

const workspaceNavGroups = computed<{ label: string; items: NavItem[] }[]>(
    () => {
        switch (workspace.value) {
            case 'hr':
                return [
                    { label: 'Human Resources', items: [dashboardItem.value] },
                    ...hrNavGroups,
                ];
            case 'recruitment':
                return [
                    {
                        label: 'Recruitment',
                        items: [dashboardItem.value, ...careersNavItems],
                    },
                ];
            case 'inventory':
                return [
                    {
                        label: 'Inventory',
                        items: [
                            dashboardItem.value,
                            ...inventoryNavItems.value,
                        ],
                    },
                ];
            case 'company':
                return [
                    { label: 'Website', items: [dashboardItem.value] },
                    ...websiteNavGroups,
                ];
            default:
                return personalNavGroups.value;
        }
    },
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>

            <!-- Workspace switcher (admins only) -->
            <DropdownMenu v-if="isAdmin">
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton
                        size="lg"
                        class="data-[state=open]:bg-sidebar-accent"
                    >
                        <div
                            class="grid h-8 w-8 shrink-0 place-items-center rounded-md bg-primary/10 text-primary"
                        >
                            <component
                                :is="activeWorkspace.icon"
                                class="h-4 w-4"
                            />
                        </div>
                        <div
                            class="grid flex-1 text-left text-sm leading-tight"
                        >
                            <span
                                class="truncate text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
                            >
                                Workspace
                            </span>
                            <span class="truncate font-semibold">
                                {{ activeWorkspace.label }}
                            </span>
                        </div>
                        <ChevronsUpDown class="ml-auto h-4 w-4 opacity-60" />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" side="right" class="w-56">
                    <DropdownMenuItem
                        v-for="option in availableWorkspaces"
                        :key="option.value"
                        class="gap-2"
                        @select="selectWorkspace(option.value)"
                    >
                        <component :is="option.icon" class="h-4 w-4" />
                        <span class="flex-1">{{ option.label }}</span>
                        <Check
                            v-if="workspace === option.value"
                            class="h-4 w-4 text-primary"
                        />
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarHeader>

        <SidebarContent>
            <template v-if="isAdmin">
                <NavMain
                    v-for="group in adminNavGroups"
                    :key="group.label"
                    :items="group.items"
                    :label="group.label"
                />
            </template>
            <template v-else>
                <NavMain
                    v-for="group in staffNavGroups"
                    :key="group.label"
                    :items="group.items"
                    :label="group.label"
                />
            </template>
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

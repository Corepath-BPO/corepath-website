<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Banknote,
    Boxes,
    Briefcase,
    Building2,
    CalendarDays,
    Check,
    ChevronsUpDown,
    ClipboardCheck,
    ClipboardList,
    Clock,
    FileText,
    FolderTree,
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
    Target,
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
import * as adminAwards from '@/routes/admin/awards';
import * as adminCareers from '@/routes/admin/careers';
import * as adminChangeRequests from '@/routes/admin/change-requests';
import * as adminCompanyPolicies from '@/routes/admin/company-policies';
import * as adminCompetencies from '@/routes/admin/competencies';
import * as adminConsultations from '@/routes/admin/consultations';
import * as adminDepartments from '@/routes/admin/departments';
import * as adminGallery from '@/routes/admin/gallery';
import * as adminHr from '@/routes/admin/hr';
import * as adminIssuances from '@/routes/admin/issuances';
import * as adminKpiReviews from '@/routes/admin/kpi-reviews';
import * as adminLeaveCredits from '@/routes/admin/leave-credits';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as adminLeaveRequests from '@/routes/admin/leave-requests';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';
import * as adminPerformanceEvaluations from '@/routes/admin/performance-evaluations';
import * as adminPositions from '@/routes/admin/positions';
import * as adminPostCategories from '@/routes/admin/post-categories';
import * as adminPosts from '@/routes/admin/posts';
import * as adminRequests from '@/routes/admin/requests';
import * as adminStaff from '@/routes/admin/staff';
import * as adminTestimonials from '@/routes/admin/testimonials';
import * as adminUsers from '@/routes/admin/users';
import * as adminWallOfFame from '@/routes/admin/wall-of-fame';
import * as announcementRoutes from '@/routes/announcements';
import * as companyPolicies from '@/routes/company-policies';
import * as disciplinaryRecords from '@/routes/disciplinary-records';
import * as kpiReviews from '@/routes/kpi-reviews';
import * as leaveApprovals from '@/routes/leave-approvals';
import * as leaves from '@/routes/leaves';
import * as performanceEvaluations from '@/routes/performance-evaluations';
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

const unacknowledgedDiscipline = computed<number>(
    () => (page.props.unacknowledgedDiscipline as number | undefined) ?? 0,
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
}));

const personalNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        dashboardItem.value,
        { title: 'Attendance', href: myTime(), icon: Clock },
        {
            title: 'Assets',
            href: myAssets(),
            icon: Laptop,
            badge: pendingAgreements.value || undefined,
        },
        { title: 'Information Sheet', href: my201File(), icon: IdCard },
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
        {
            title: 'Disciplinary Records',
            href: disciplinaryRecords.index(),
            icon: ShieldAlert,
            badge: unacknowledgedDiscipline.value || undefined,
        },
    ];

    if (!isAdmin.value) {
        items.splice(2, 0, {
            title: 'Leaves',
            href: leaves.index(),
            icon: CalendarDays,
        });
    }

    // A supervisor is usually not an admin, so their approvals queue lives
    // here beside their own leave rather than in the HR workspace.
    if (supervisesStaff.value) {
        items.splice(isAdmin.value ? 2 : 3, 0, {
            title: 'Leave Approvals',
            href: leaveApprovals.index(),
            icon: ClipboardCheck,
            badge: leaveApprovalsAwaitingMe.value || undefined,
        });
    }

    return items;
});

const hrNavItems: NavItem[] = [
    { title: 'Employees', href: adminStaff.index(), icon: IdCard },
    {
        title: 'Correction Requests',
        href: adminChangeRequests.index(),
        icon: FileClock,
    },
    {
        title: 'Leave Requests',
        href: adminLeaveRequests.index(),
        icon: ClipboardCheck,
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
    { title: 'Calendar', href: adminHr.calendar(), icon: CalendarDays },
    { title: 'Attendance', href: adminAttendance.index(), icon: Clock },
    { title: 'Departments', href: adminDepartments.index(), icon: Building2 },
    { title: 'Positions', href: adminPositions.index(), icon: Briefcase },
    {
        title: 'Announcements',
        href: adminAnnouncements.index(),
        icon: Megaphone,
    },
    {
        title: 'Awards & Recognition',
        href: adminAwards.index(),
        icon: Trophy,
    },
    { title: 'KPI Reviews', href: adminKpiReviews.index(), icon: Target },
    { title: 'Competencies', href: adminCompetencies.index(), icon: Scale },
    {
        title: 'Performance Evaluations',
        href: adminPerformanceEvaluations.index(),
        icon: ClipboardList,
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

const websiteNavItems: NavItem[] = [
    {
        title: 'Company Policies',
        href: adminCompanyPolicies.index(),
        icon: ScrollText,
    },
    {
        title: 'Wall of Fame',
        href: adminWallOfFame.index(),
        icon: Trophy,
    },
    { title: 'Blog', href: adminPosts.index(), icon: Newspaper },
    {
        title: 'Photo Albums',
        href: adminGallery.index(),
        icon: Images,
    },
    {
        title: 'Blog Categories',
        href: adminPostCategories.index(),
        icon: FolderTree,
    },
    {
        title: 'Consultations',
        href: adminConsultations.index(),
        icon: Mail,
    },
    {
        title: 'Testimonials',
        href: adminTestimonials.index(),
        icon: MessageSquareQuote,
    },
    { title: 'Partner Logos', href: adminPartnerLogos.index(), icon: Image },
    { title: 'Users', href: adminUsers.index(), icon: Users },
];

const adminNavItems = computed<NavItem[]>(() => {
    switch (workspace.value) {
        case 'hr':
            return [dashboardItem.value, ...hrNavItems];
        case 'recruitment':
            return [dashboardItem.value, ...careersNavItems];
        case 'inventory':
            return [dashboardItem.value, ...inventoryNavItems.value];
        case 'company':
            return [dashboardItem.value, ...websiteNavItems];
        default:
            return personalNavItems.value;
    }
});

const adminNavLabel = computed(() => {
    switch (workspace.value) {
        case 'hr':
            return 'Human Resources';
        case 'recruitment':
            return 'Recruitment';
        case 'inventory':
            return 'Inventory';
        case 'company':
            return 'Website';
        default:
            return 'Personal';
    }
});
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
            <NavMain
                v-if="isAdmin"
                :items="adminNavItems"
                :label="adminNavLabel"
            />
            <NavMain v-else :items="personalNavItems" label="Platform" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

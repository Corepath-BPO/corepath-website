<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Briefcase,
    Image,
    LayoutGrid,
    Mail,
    MessageSquareQuote,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import * as adminCareers from '@/routes/admin/careers';
import * as adminContactRequests from '@/routes/admin/contact-requests';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';
import * as adminTestimonials from '@/routes/admin/testimonials';
import * as adminUsers from '@/routes/admin/users';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.is_admin === true);

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const adminNavItems = computed<NavItem[]>(() =>
    isAdmin.value
        ? [
              {
                  title: 'Contact Requests',
                  href: adminContactRequests.index(),
                  icon: Mail,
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
                  title: 'Users',
                  href: adminUsers.index(),
                  icon: Users,
              },
              {
                  title: 'Careers',
                  href: adminCareers.index(),
                  icon: Briefcase,
              },
          ]
        : [],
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
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" label="Platform" />
            <NavMain
                v-if="isAdmin"
                :items="adminNavItems"
                label="Administration"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

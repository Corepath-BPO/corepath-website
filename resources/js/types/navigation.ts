import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    badge?: number;
    /**
     * Match this item's URL exactly rather than by path segment.
     *
     * For an item whose URL is a prefix of a sibling's -- a workspace
     * dashboard at /admin/hr sitting above /admin/hr/calendar -- which would
     * otherwise stay lit on the sibling's page.
     */
    exact?: boolean;
};

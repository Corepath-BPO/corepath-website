<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Briefcase,
    Image,
    Mail,
    MessageSquareQuote,
    Users,
} from 'lucide-vue-next';
import { dashboard } from '@/routes';
import * as adminCareers from '@/routes/admin/careers';
import * as adminContactRequests from '@/routes/admin/contact-requests';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';
import * as adminTestimonials from '@/routes/admin/testimonials';
import * as adminUsers from '@/routes/admin/users';

defineProps<{
    stats: {
        contactRequests: number;
        newContactRequests: number;
        testimonials: number;
        publishedTestimonials: number;
        partnerLogos: number;
        activePartnerLogos: number;
        users: number;
        admins: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="CorePathBPO Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                CorePathBPO Dashboard
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Manage contact requests, testimonials, users, and careers.
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-5">
            <Link
                :href="adminContactRequests.index().url"
                class="group rounded-xl border border-sidebar-border/70 bg-card p-5 transition hover:border-primary/40 hover:shadow-md dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <Mail class="h-5 w-5 text-primary" />
                    <ArrowRight
                        class="h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5"
                    />
                </div>
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Contact Requests
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ stats.contactRequests }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ stats.newContactRequests }} new
                </p>
            </Link>

            <Link
                :href="adminTestimonials.index().url"
                class="group rounded-xl border border-sidebar-border/70 bg-card p-5 transition hover:border-primary/40 hover:shadow-md dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <MessageSquareQuote class="h-5 w-5 text-primary" />
                    <ArrowRight
                        class="h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5"
                    />
                </div>
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Testimonials
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ stats.testimonials }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ stats.publishedTestimonials }} published
                </p>
            </Link>

            <Link
                :href="adminPartnerLogos.index().url"
                class="group rounded-xl border border-sidebar-border/70 bg-card p-5 transition hover:border-primary/40 hover:shadow-md dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <Image class="h-5 w-5 text-primary" />
                    <ArrowRight
                        class="h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5"
                    />
                </div>
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Partner Logos
                </p>
                <p class="mt-2 text-3xl font-black">
                    {{ stats.partnerLogos }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ stats.activePartnerLogos }} active
                </p>
            </Link>

            <Link
                :href="adminUsers.index().url"
                class="group rounded-xl border border-sidebar-border/70 bg-card p-5 transition hover:border-primary/40 hover:shadow-md dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <Users class="h-5 w-5 text-primary" />
                    <ArrowRight
                        class="h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5"
                    />
                </div>
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Users
                </p>
                <p class="mt-2 text-3xl font-black">{{ stats.users }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ stats.admins }} admin{{ stats.admins === 1 ? '' : 's' }}
                </p>
            </Link>

            <Link
                :href="adminCareers.index().url"
                class="group rounded-xl border border-sidebar-border/70 bg-card p-5 transition hover:border-primary/40 hover:shadow-md dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <Briefcase class="h-5 w-5 text-primary" />
                    <ArrowRight
                        class="h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5"
                    />
                </div>
                <p
                    class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Careers
                </p>
                <p class="mt-2 text-3xl font-black">—</p>
                <p class="mt-1 text-xs text-muted-foreground">Coming soon</p>
            </Link>
        </div>
    </div>
</template>

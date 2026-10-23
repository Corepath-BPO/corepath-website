<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Cookie } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { preferencesOpen } from '@/lib/cookieConsent';
import { home } from '@/routes';

type CookieRow = {
    name: string;
    provider: string;
    purpose: string;
    duration: string;
};

type CategorySection = {
    title: string;
    status: string;
    summary: string;
    cookies: CookieRow[];
};

/**
 * Every cookie the site sets, by the category the banner asks about. Kept in
 * step with lib/cookieConsent.ts: a tracker added there belongs here as well.
 */
const categories: CategorySection[] = [
    {
        title: 'Strictly Necessary',
        status: 'Always active',
        summary:
            'These cookies keep the website secure and working. They remember your sign-in, protect forms from forgery, and record the cookie choices you make here. They cannot be switched off, because the site cannot work properly without them.',
        cookies: [
            {
                name: 'corepathbpocom-session',
                provider: 'CorePathBPO',
                purpose:
                    'Keeps your session while you browse and when you sign in.',
                duration: '2 hours',
            },
            {
                name: 'XSRF-TOKEN',
                provider: 'CorePathBPO',
                purpose: 'Protects forms against cross-site request forgery.',
                duration: '2 hours',
            },
            {
                name: 'remember_web_*',
                provider: 'CorePathBPO',
                purpose:
                    'Keeps staff signed in when they choose "Remember me".',
                duration: 'Up to 400 days',
            },
            {
                name: 'cookie_consent',
                provider: 'CorePathBPO',
                purpose: 'Records the cookie choices you made on this site.',
                duration: '12 months',
            },
            {
                name: 'appearance',
                provider: 'CorePathBPO',
                purpose: 'Remembers the light or dark display setting.',
                duration: '12 months',
            },
            {
                name: 'sidebar_state',
                provider: 'CorePathBPO',
                purpose:
                    'Remembers whether the staff menu is open or collapsed.',
                duration: '7 days',
            },
        ],
    },
    {
        title: 'Analytics',
        status: 'Off until you consent',
        summary:
            'These cookies help us understand how visitors use the website, such as which pages are viewed and how people arrive, so we can improve it. We use Google Analytics 4 in consent mode: it does not load at all until you allow analytics cookies.',
        cookies: [
            {
                name: '_ga',
                provider: 'Google Analytics',
                purpose:
                    'Distinguishes one visitor from another to count visits.',
                duration: '2 years',
            },
            {
                name: '_ga_*',
                provider: 'Google Analytics',
                purpose: 'Keeps the state of your current visit.',
                duration: '2 years',
            },
        ],
    },
    {
        title: 'Marketing',
        status: 'Off until you consent',
        summary:
            'These cookies help us recognise which businesses visit our website and measure how well our outreach and advertising works. We use the Apollo.io website tracker, which identifies the company behind a visit rather than the individual. It does not load until you allow marketing cookies.',
        cookies: [
            {
                name: 'Set by Apollo.io',
                provider: 'Apollo.io',
                purpose:
                    'Identifies the visiting company and the pages it viewed.',
                duration: 'See Apollo.io’s privacy policy',
            },
        ],
    },
    {
        title: 'Functional',
        status: 'Off until you consent',
        summary:
            'These cookies enable optional features, such as embedded videos, maps, or other content from third parties, and remember optional preferences. We do not currently use any functional cookies. If we add a feature that needs them, it will stay switched off until you allow it.',
        cookies: [],
    },
];

const thirdParties = [
    {
        name: 'Google Analytics (Google LLC)',
        href: 'https://policies.google.com/privacy',
    },
    {
        name: 'Apollo.io',
        href: 'https://www.apollo.io/privacy-policy',
    },
];

const lastUpdated = 'October 24, 2026';
</script>

<template>
    <MarketingLayout
        title="Cookie Policy | CorePathBPO"
        description="The cookies CorePathBPO uses on corepathbpo.com, what each category does, and how to change or withdraw your consent at any time."
    >
        <main class="bg-white">
            <section class="bg-[#0b2545] text-white">
                <div class="mx-auto max-w-4xl px-5 py-14 lg:px-8 lg:py-20">
                    <nav
                        class="flex items-center gap-2 text-xs font-bold tracking-wider text-white/50 uppercase"
                        aria-label="Breadcrumb"
                    >
                        <Link
                            :href="home.url()"
                            class="transition hover:text-white"
                        >
                            Home
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">Cookie Policy</span>
                    </nav>
                    <h1
                        class="mt-6 flex items-center gap-3 text-4xl font-black tracking-tight md:text-5xl"
                    >
                        <Cookie
                            class="h-9 w-9 text-[#9cc3ec]"
                            aria-hidden="true"
                        />
                        Cookie Policy
                    </h1>
                    <p class="mt-4 text-sm text-white/60">
                        Last updated: {{ lastUpdated }}
                    </p>
                </div>
            </section>

            <div
                class="mx-auto max-w-4xl space-y-12 px-5 py-14 text-[#2b415b] lg:px-8"
            >
                <section class="space-y-4 leading-7">
                    <h2 class="text-2xl font-black text-[#0b2545]">
                        We value your privacy
                    </h2>
                    <p>
                        This policy explains how CorePathBPO.com Corp
                        ("CorePathBPO", "we", "us") uses cookies and similar
                        technologies on corepathbpo.com. We use cookies to
                        ensure our website functions properly, understand
                        visitor activity, and improve your experience.
                    </p>
                    <p>
                        Cookies are small text files that a website stores in
                        your browser. Some are set by us. Others are set by the
                        third-party services we use, and those services handle
                        the information under their own privacy policies.
                    </p>
                    <p>
                        Only strictly necessary cookies are used before you make
                        a choice. Analytics, marketing, and functional cookies,
                        and the scripts that set them, stay switched off until
                        you agree to them.
                    </p>
                </section>

                <section class="space-y-8">
                    <h2 class="text-2xl font-black text-[#0b2545]">
                        The cookies we use
                    </h2>

                    <div
                        v-for="category in categories"
                        :key="category.title"
                        class="rounded-2xl border border-[#dbe4ee] p-6"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <h3 class="text-lg font-black text-[#0b2545]">
                                {{ category.title }}
                            </h3>
                            <span
                                class="rounded-full bg-[#eef4fb] px-3 py-1 text-xs font-bold text-[#123b70]"
                            >
                                {{ category.status }}
                            </span>
                        </div>
                        <p class="mt-3 leading-7">{{ category.summary }}</p>

                        <Table v-if="category.cookies.length" class="mt-4">
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="text-[#0b2545]"
                                        >Cookie</TableHead
                                    >
                                    <TableHead class="text-[#0b2545]"
                                        >Provider</TableHead
                                    >
                                    <TableHead class="text-[#0b2545]"
                                        >Purpose</TableHead
                                    >
                                    <TableHead class="text-[#0b2545]"
                                        >Duration</TableHead
                                    >
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="cookie in category.cookies"
                                    :key="cookie.name"
                                >
                                    <TableCell class="font-mono text-xs">
                                        {{ cookie.name }}
                                    </TableCell>
                                    <TableCell>{{ cookie.provider }}</TableCell>
                                    <TableCell class="whitespace-normal">
                                        {{ cookie.purpose }}
                                    </TableCell>
                                    <TableCell class="whitespace-normal">
                                        {{ cookie.duration }}
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </section>

                <section class="space-y-4 leading-7">
                    <h2 class="text-2xl font-black text-[#0b2545]">
                        Third-party services
                    </h2>
                    <p>
                        The following providers may set cookies when you allow
                        the matching category. Their privacy policies explain
                        how they use the information:
                    </p>
                    <ul class="list-disc space-y-1 pl-6">
                        <li v-for="party in thirdParties" :key="party.name">
                            <a
                                :href="party.href"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-semibold text-[#123b70] underline underline-offset-4"
                            >
                                {{ party.name }}
                            </a>
                        </li>
                    </ul>
                </section>

                <section class="space-y-4 leading-7">
                    <h2 class="text-2xl font-black text-[#0b2545]">
                        Changing or withdrawing your consent
                    </h2>
                    <p>
                        You can accept all cookies, reject non-essential
                        cookies, or choose category by category. You can change
                        your mind at any time from "Cookie settings" at the
                        bottom of every page, or with the button below. If you
                        withdraw consent, we stop the related scripts and remove
                        the cookies they set where we can.
                    </p>
                    <p>
                        Your choice is remembered for 12 months. After that, or
                        if we change the cookies we use, we will ask you again.
                    </p>
                    <p>
                        You can also block or delete cookies in your browser's
                        settings. Blocking strictly necessary cookies may stop
                        parts of the website from working.
                    </p>
                    <Button
                        class="bg-[#0b2545] text-white hover:bg-[#123b70]"
                        @click="preferencesOpen = true"
                    >
                        Manage cookie preferences
                    </Button>
                </section>

                <section class="space-y-4 leading-7">
                    <h2 class="text-2xl font-black text-[#0b2545]">
                        Contact us
                    </h2>
                    <p>
                        If you have questions about this policy or how we use
                        cookies, email us at
                        <a
                            href="mailto:john@corepathbpo.com"
                            class="font-semibold text-[#123b70] underline underline-offset-4"
                            >john@corepathbpo.com</a
                        >
                        or write to CorePathBPO.com Corp, 2/F Pormento Bldg, Fag
                        St, Poblacion II, 7207 Oroquieta City, Philippines.
                    </p>
                    <p>
                        We may update this policy from time to time. The date at
                        the top shows when it last changed.
                    </p>
                </section>
            </div>
        </main>
    </MarketingLayout>
</template>

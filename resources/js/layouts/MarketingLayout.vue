<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    ArrowUp,
    Facebook,
    Linkedin,
    Menu,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import CookieConsent from '@/components/marketing/CookieConsent.vue';
import {
    NavigationMenu,
    NavigationMenuContent,
    NavigationMenuItem,
    NavigationMenuLink,
    NavigationMenuList,
    NavigationMenuTrigger,
} from '@/components/ui/navigation-menu';
import { preferencesOpen } from '@/lib/cookieConsent';
import {
    about,
    caseStudies,
    contact,
    cookiePolicy,
    dashboard,
    faq,
    home,
    howItWorks,
    pricing,
    readinessAssessment,
    savingsCalculator,
    security,
    services,
    spotlight,
    tradeShow,
    wallOfFame,
} from '@/routes';
import * as blog from '@/routes/blog';
import * as careers from '@/routes/careers';
import * as community from '@/routes/community';
import * as life from '@/routes/life';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        seoImage?: string;
        canonical?: string;
        canRegister?: boolean;
        transparentHeader?: boolean;
        /** Drop the header's Book Consultation button, for a page that carries its own booking path. */
        hideHeaderCta?: boolean;
    }>(),
    {
        canRegister: true,
        transparentHeader: false,
        hideHeaderCta: false,
        seoImage: '/logo.png',
        description:
            'Build a dedicated offshore team for your U.S. business with office space, equipment, IT infrastructure, and administrative support included.',
    },
);

const page = usePage();
const siteUrl = 'https://corepathbpo.com';
const siteName = 'CorePathBPO';
const menuOpen = ref(false);
const showScrollTop = ref(false);
const isAtTop = ref(true);

const currentPath = computed(() => {
    return page.url.split('?')[0] || '/';
});

const canonicalUrl = computed(() => {
    return props.canonical ?? `${siteUrl}${currentPath.value}`;
});

const seoImageUrl = computed(() => {
    if (props.seoImage.startsWith('http')) {
        return props.seoImage;
    }

    return `${siteUrl}${props.seoImage.startsWith('/') ? props.seoImage : `/${props.seoImage}`}`;
});

type NavLink = { label: string; href: string; description?: string };

/** A top-level nav entry, optionally opening a dropdown of its own pages. */
type NavEntry = NavLink & { children?: NavLink[] };

const navItems = computed<NavEntry[]>(() => [
    { label: 'Home', href: home.url() },
    {
        label: 'About',
        href: about.url(),
        children: [
            {
                label: 'About Us',
                href: about.url(),
                description:
                    'Who we are, and how the office-extension model works.',
            },
            {
                label: 'Life at CorePath',
                href: life.index.url(),
                description:
                    'The people, the office, and the moments in between.',
            },
            {
                label: 'Wall of Fame',
                href: wallOfFame.url(),
                description: 'The colleagues we recognise, month after month.',
            },
            {
                label: 'Employee Spotlight',
                href: spotlight.url(),
                description: 'Meet the people behind the work, one at a time.',
            },
            {
                label: 'Community Services',
                href: community.index.url(),
                description:
                    'Our CSR work — outreach and programmes in the province.',
            },
        ],
    },
    {
        label: 'Services',
        href: services.url(),
        children: [
            {
                label: 'All Services',
                href: services.url(),
                description:
                    'The three practice areas we staff, and what each covers.',
            },
            {
                label: 'Property Management',
                href: '/services/property-management-offshore-staffing',
                description:
                    'Leasing, maintenance coordination, resident support, and accounting.',
            },
            {
                label: 'Construction',
                href: '/services/construction-offshore-staffing',
                description:
                    'Estimating, takeoffs, bid coordination, and project administration.',
            },
            {
                label: 'Home Services',
                href: '/services/home-services-offshore-staffing',
                description:
                    'Scheduling, dispatch, work orders, estimates, and invoicing.',
            },
            {
                label: 'Accounting Firm',
                href: '/services/accounting-offshore-staffing',
                description:
                    'Bookkeeping, AP/AR, staff accounting, payroll, and tax-season support.',
            },
        ],
    },
    { label: 'Careers', href: careers.index.url() },
    { label: 'Blog', href: blog.index.url() },
    {
        label: 'How It Works',
        href: howItWorks.url(),
        children: [
            {
                label: 'How It Works',
                href: howItWorks.url(),
                description: 'From consultation to a team working your hours.',
            },
            {
                label: 'Security & Compliance',
                href: security.url(),
                description:
                    'NDAs, screening, access control, uptime, and Philippine employment compliance.',
            },
        ],
    },
    { label: 'Pricing', href: pricing.url() },
    { label: 'FAQ', href: faq.url() },
    { label: 'Contact', href: contact.url() },
]);

/**
 * Prefix rather than equality, so a nav item stays lit on its own detail pages
 * -- a blog post, a job posting, a photo album. Home is matched exactly, since
 * every path starts with its slash.
 */
const isActive = (href: string): boolean => {
    return href === '/'
        ? currentPath.value === '/'
        : currentPath.value.startsWith(href);
};

const isEntryActive = (item: NavEntry): boolean => {
    return item.children
        ? item.children.some((child) => isActive(child.href))
        : isActive(item.href);
};

type TradeShowBanner = {
    phase: 'upcoming' | 'live' | 'past';
    label: string;
    short_name: string;
    booth: string | null;
    dates: string;
};

/**
 * The trade show card in the corner, shared while config/events.php says it
 * runs. Left off the show's own page, which already says all of it.
 */
const tradeShowBanner = computed<TradeShowBanner | null>(() =>
    currentPath.value === tradeShow.url() ||
    tradeShowDismissed.value ||
    !tradeShowReady.value
        ? null
        : ((page.props.tradeShowBanner as TradeShowBanner | null) ?? null),
);

/**
 * Closing the card keeps it closed for this visitor for an hour, or until
 * its message changes, whichever comes first: the key carries the phase, so
 * it also comes back when the show opens and when it turns into "missed us?".
 * Hidden until mounted, so a visitor who closed it never sees it flash in.
 */
const tradeShowDismissed = ref(true);
const TRADE_SHOW_DISMISS_MS = 60 * 60 * 1000;

const tradeShowDismissKey = computed(() => {
    const banner = page.props.tradeShowBanner as TradeShowBanner | null;

    return banner
        ? `trade-show-dismissed:${banner.short_name}:${banner.phase}`
        : null;
});

/**
 * The card slides in a moment after the first page of a visit, once the
 * visitor has seen what they came for. On every page after that it is simply
 * there: replaying the entrance on each click would be the thing people
 * close it to stop.
 */
const tradeShowReady = ref(false);
const tradeShowAnimates = ref(false);
const TRADE_SHOW_SEEN_KEY = 'trade-show-seen';

onMounted(() => {
    try {
        tradeShowDismissed.value =
            tradeShowDismissKey.value !== null &&
            Date.now() -
                Number(localStorage.getItem(tradeShowDismissKey.value)) <
                TRADE_SHOW_DISMISS_MS;
    } catch {
        tradeShowDismissed.value = false;
    }

    let seenThisVisit = false;

    try {
        seenThisVisit = sessionStorage.getItem(TRADE_SHOW_SEEN_KEY) === '1';
        sessionStorage.setItem(TRADE_SHOW_SEEN_KEY, '1');
    } catch {
        // Storage blocked: animate every page rather than never show it.
    }

    if (seenThisVisit) {
        tradeShowReady.value = true;

        return;
    }

    tradeShowAnimates.value = true;
    window.setTimeout(() => {
        tradeShowReady.value = true;
    }, 1500);
});

function dismissTradeShow(): void {
    tradeShowDismissed.value = true;

    try {
        if (tradeShowDismissKey.value) {
            localStorage.setItem(tradeShowDismissKey.value, String(Date.now()));
        }
    } catch {
        // Storage blocked: it stays closed for this page view only.
    }
}

const tradeShowBannerText = computed(() => {
    const banner = tradeShowBanner.value;

    if (!banner) {
        return '';
    }

    const booth = banner.booth ? ` · Booth ${banner.booth}` : '';

    return {
        upcoming: `Meet us in Las Vegas · ${banner.dates}${booth}`,
        live: `We're at the show this week${booth}`,
        past: `Missed us at ${banner.short_name}? Book a call with us.`,
    }[banner.phase];
});

/** True while the header is floating over a hero photo rather than over white. */
const isHeaderTransparent = computed(
    () => props.transparentHeader && isAtTop.value && !menuOpen.value,
);

/**
 * The header sits over a photo hero on some pages and over white on others, so
 * every nav control has to resolve its own colour rather than inherit one.
 */
const navLinkClass = (item: NavEntry): string => {
    if (isEntryActive(item)) {
        return 'text-[#7bc043] focus:text-[#7bc043]';
    }

    // The focus colours stop the theme's accent text taking over after a click.
    return isHeaderTransparent.value
        ? 'text-white hover:text-[#7bc043] focus:text-white'
        : 'text-[#2b415b] hover:text-[#7bc043] focus:text-[#2b415b]';
};

const updateScrollTopVisibility = () => {
    showScrollTop.value = window.scrollY > 560;
    isAtTop.value = window.scrollY < 60;
};

const scrollToTop = () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

/**
 * The open mobile menu covers the page, so the page underneath must not scroll
 * with it -- the menu panel scrolls on its own instead.
 */
watch(menuOpen, (isOpen) => {
    document.documentElement.style.overflow = isOpen ? 'hidden' : '';
});

let revealObserver: IntersectionObserver | null = null;

/**
 * What plays its entrance as it scrolls in: whole sections, and the card
 * grids every marketing page marks [data-stagger-group] (see app.css).
 */
const revealTargets = '.reveal-section, [data-stagger-group]';

onMounted(() => {
    updateScrollTopVisibility();
    window.addEventListener('scroll', updateScrollTopVisibility, {
        passive: true,
    });

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document
            .querySelectorAll<HTMLElement>(revealTargets)
            .forEach((section) => section.classList.add('is-visible'));

        return;
    }

    revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver?.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.14 },
    );

    document
        .querySelectorAll<HTMLElement>(revealTargets)
        .forEach((section) => revealObserver?.observe(section));
});

onUnmounted(() => {
    window.removeEventListener('scroll', updateScrollTopVisibility);
    document.documentElement.style.overflow = '';
    revealObserver?.disconnect();
});
</script>

<template>
    <Head :title="title">
        <meta
            head-key="description"
            name="description"
            :content="description"
        />
        <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta
            head-key="og:site_name"
            property="og:site_name"
            :content="siteName"
        />
        <meta head-key="og:title" property="og:title" :content="title" />
        <meta
            head-key="og:description"
            property="og:description"
            :content="description"
        />
        <meta head-key="og:url" property="og:url" :content="canonicalUrl" />
        <meta head-key="og:image" property="og:image" :content="seoImageUrl" />
        <meta
            head-key="twitter:card"
            name="twitter:card"
            content="summary_large_image"
        />
        <meta head-key="twitter:title" name="twitter:title" :content="title" />
        <meta
            head-key="twitter:description"
            name="twitter:description"
            :content="description"
        />
        <meta
            head-key="twitter:image"
            name="twitter:image"
            :content="seoImageUrl"
        />
    </Head>

    <div class="min-h-screen bg-[#f7faf4] text-[#0b2545]">
        <header
            :class="[
                'fixed top-0 right-0 left-0 z-40 transition-colors duration-300',
                isHeaderTransparent
                    ? 'border-b border-transparent bg-transparent'
                    : 'border-b border-[#dbe8d2] bg-white/95 shadow-sm shadow-[#0b2545]/5 backdrop-blur',
            ]"
        >
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-3 lg:px-8"
            >
                <Link :href="home.url()" class="flex items-center">
                    <img
                        src="/logo-transparent.png"
                        alt="CorePathBPO.com"
                        :class="[
                            'h-14 w-auto transition-[filter] duration-300',
                            isHeaderTransparent ? 'brightness-0 invert' : '',
                        ]"
                    />
                </Link>

                <NavigationMenu :viewport="false" class="hidden lg:flex">
                    <NavigationMenuList class="gap-7">
                        <NavigationMenuItem
                            v-for="item in navItems"
                            :key="item.label"
                        >
                            <template v-if="item.children">
                                <NavigationMenuTrigger
                                    :class="[
                                        'h-auto rounded-none bg-transparent p-0 text-sm font-bold transition hover:bg-transparent focus:bg-transparent data-[state=open]:bg-transparent data-[state=open]:text-[#7bc043] data-[state=open]:hover:bg-transparent data-[state=open]:focus:bg-transparent',
                                        navLinkClass(item),
                                    ]"
                                >
                                    {{ item.label }}
                                </NavigationMenuTrigger>
                                <!-- Pinned to white so the dark theme's popover colour never reaches the public site. -->
                                <NavigationMenuContent
                                    class="border-[#dbe8d2] shadow-lg shadow-[#0b2545]/5 group-data-[viewport=false]/navigation-menu:bg-white group-data-[viewport=false]/navigation-menu:text-[#0b2545]"
                                >
                                    <ul class="w-72">
                                        <li
                                            v-for="child in item.children"
                                            :key="child.href"
                                        >
                                            <NavigationMenuLink
                                                as-child
                                                class="gap-0.5 rounded-md p-3 hover:bg-[#edf7e8] focus:bg-[#edf7e8]"
                                            >
                                                <Link
                                                    :href="child.href"
                                                    prefetch
                                                >
                                                    <span
                                                        :class="[
                                                            'text-sm font-black',
                                                            isActive(child.href)
                                                                ? 'text-[#7bc043]'
                                                                : 'text-[#0b2545]',
                                                        ]"
                                                    >
                                                        {{ child.label }}
                                                    </span>
                                                    <span
                                                        class="text-xs leading-5 font-medium text-[#4b6074]"
                                                    >
                                                        {{ child.description }}
                                                    </span>
                                                </Link>
                                            </NavigationMenuLink>
                                        </li>
                                    </ul>
                                </NavigationMenuContent>
                            </template>

                            <NavigationMenuLink
                                v-else
                                as-child
                                :class="[
                                    'flex-row rounded-none bg-transparent p-0 text-sm font-bold transition hover:bg-transparent focus:bg-transparent',
                                    navLinkClass(item),
                                ]"
                            >
                                <Link :href="item.href" prefetch>
                                    {{ item.label }}
                                </Link>
                            </NavigationMenuLink>
                        </NavigationMenuItem>
                    </NavigationMenuList>
                </NavigationMenu>

                <!-- Hidden, not removed: it keeps its width so the nav sits where it does on every other page. -->
                <div
                    :class="[
                        'hidden items-center gap-3 md:flex',
                        { invisible: hideHeaderCta },
                    ]"
                >
                    <Link
                        :href="contact.url()"
                        class="inline-flex items-center gap-2 rounded-full bg-[#7bc043] px-5 py-2.5 text-sm font-black text-white shadow-lg shadow-[#7bc043]/25 transition hover:bg-[#69a935]"
                    >
                        Book Consultation
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <button
                    type="button"
                    :class="[
                        'grid h-11 w-11 place-items-center rounded-full border transition lg:hidden',
                        isHeaderTransparent
                            ? 'border-white/40 text-white'
                            : 'border-[#dbe8d2] text-[#123b70]',
                    ]"
                    aria-label="Open navigation"
                    @click="menuOpen = !menuOpen"
                >
                    <X v-if="menuOpen" class="h-5 w-5" />
                    <Menu v-else class="h-5 w-5" />
                </button>
            </div>

            <div
                v-if="menuOpen"
                class="max-h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain border-t border-[#dbe8d2] bg-white px-5 py-5 lg:hidden"
            >
                <nav class="flex flex-col gap-2">
                    <template v-for="item in navItems" :key="item.label">
                        <!--
                            A dropdown has no room to open inside a stacked
                            mobile menu, so the group's pages are simply listed
                            underneath it rather than hidden behind a tap.
                        -->
                        <p
                            v-if="item.children"
                            class="px-3 pt-2 text-xs font-black tracking-wider text-[#8aa0b4] uppercase"
                        >
                            {{ item.label }}
                        </p>
                        <Link
                            v-for="link in item.children ?? [item]"
                            :key="link.href"
                            :href="link.href"
                            :class="[
                                'rounded-md py-3 font-black hover:bg-[#edf7e8]',
                                item.children ? 'px-6' : 'px-3',
                                isActive(link.href)
                                    ? 'text-[#7bc043]'
                                    : 'text-[#123b70]',
                            ]"
                            @click="menuOpen = false"
                        >
                            {{ link.label }}
                        </Link>
                    </template>
                    <Link
                        v-if="!hideHeaderCta"
                        :href="contact.url()"
                        class="mt-2 rounded-full bg-[#7bc043] px-5 py-3 text-center font-black text-white"
                        @click="menuOpen = false"
                    >
                        Book Consultation
                    </Link>
                </nav>
            </div>
        </header>

        <div :class="transparentHeader ? '' : 'pt-20'">
            <slot />
        </div>

        <footer class="bg-[#0b2545] text-white">
            <div
                class="mx-auto grid max-w-7xl gap-10 px-5 py-14 lg:grid-cols-[1fr_1.5fr] lg:px-8"
            >
                <div>
                    <img
                        src="/logo-transparent.png"
                        alt="CorePathBPO.com"
                        class="h-16 w-auto brightness-0 invert"
                    />
                    <p class="mt-6 max-w-xl text-lg leading-8 text-white/75">
                        Dedicated, office-based professionals for construction,
                        property management, and home-service companies—working
                        U.S. hours with reliable infrastructure, local
                        management, and full HR support.
                    </p>
                    <div class="mt-7 flex items-center gap-3">
                        <a
                            href="https://www.facebook.com/profile.php?id=61579484210731"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="CorePathBPO on Facebook"
                            class="grid h-10 w-10 place-items-center rounded-full border border-white/15 text-white/75 transition hover:border-[#7bc043] hover:bg-[#7bc043] hover:text-white"
                        >
                            <Facebook class="h-4 w-4" />
                        </a>
                        <a
                            href="https://www.linkedin.com/company/corepathbpo-com-corp/"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="CorePathBPO on LinkedIn"
                            class="grid h-10 w-10 place-items-center rounded-full border border-white/15 text-white/75 transition hover:border-[#7bc043] hover:bg-[#7bc043] hover:text-white"
                        >
                            <Linkedin class="h-4 w-4" />
                        </a>
                    </div>
                </div>
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <h3 class="font-black text-[#7bc043]">Company</h3>
                        <div class="mt-4 flex flex-col gap-3 text-white/75">
                            <Link :href="about.url()">About</Link>
                            <Link :href="services.url()">Services</Link>
                            <Link :href="careers.index.url()">Careers</Link>
                            <Link :href="blog.index.url()">Blog</Link>
                            <Link :href="life.index.url()"
                                >Life at CorePath</Link
                            >
                            <Link :href="wallOfFame.url()">Wall of Fame</Link>
                            <Link :href="spotlight.url()"
                                >Employee Spotlight</Link
                            >
                            <Link :href="community.index.url()"
                                >Community Services</Link
                            >
                        </div>
                    </div>
                    <div>
                        <h3 class="font-black text-[#7bc043]">Resources</h3>
                        <div class="mt-4 flex flex-col gap-3 text-white/75">
                            <Link :href="howItWorks.url()">How It Works</Link>
                            <!--
                                Pricing and case studies are reachable from the
                                footer only. Both are for a visitor already far
                                enough along to look for them; neither earns a
                                slot in a header that is already eight wide.
                            -->
                            <Link :href="pricing.url()">Pricing</Link>
                            <Link
                                v-if="$page.props.caseStudiesPublished"
                                :href="caseStudies.url()"
                            >
                                Case Studies
                            </Link>
                            <Link :href="security.url()"
                                >Security &amp; Compliance</Link
                            >
                            <Link :href="faq.url()">FAQ</Link>
                            <Link :href="readinessAssessment.url()"
                                >Readiness Assessment</Link
                            >
                            <Link :href="savingsCalculator.url()"
                                >Savings Calculator</Link
                            >
                        </div>
                    </div>
                    <div>
                        <h3 class="font-black text-[#7bc043]">Contact</h3>
                        <div class="mt-4 flex flex-col gap-3 text-white/75">
                            <a href="mailto:john@corepathbpo.com">
                                john@corepathbpo.com
                            </a>
                            <a href="tel:+12815457685">+1 (281) 545-7685</a>
                            <address class="leading-6 text-white/75 not-italic">
                                2/F Pormento Bldg, Fag St,<br />
                                Poblacion II, 7207 Oroquieta City,<br />
                                Philippines
                            </address>
                            <Link :href="contact.url()">Book Consultation</Link>
                        </div>
                    </div>
                </div>
            </div>
            <div class="border-t border-white/10 px-5 py-6">
                <div
                    class="mx-auto flex max-w-7xl flex-col justify-between gap-3 text-sm text-white/60 md:flex-row md:items-center"
                >
                    <p>© CorePathBPO.com Corp. All rights reserved.</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <p>Dedicated Staff | Office-Based | Fully Supported</p>
                        <Link
                            :href="cookiePolicy.url()"
                            class="transition hover:text-white"
                        >
                            Cookie Policy
                        </Link>
                        <button
                            type="button"
                            class="cursor-pointer transition hover:text-white"
                            @click="preferencesOpen = true"
                        >
                            Cookie settings
                        </button>
                        <!--
                            Staff who are already signed in get their way back
                            to the dashboard. Visitors are shown nothing: there
                            is no reason to advertise the staff entrance on a
                            marketing page.
                        -->
                        <Link
                            v-if="$page.props.auth.user"
                            :href="dashboard.url()"
                            class="text-white/40 transition hover:text-white/80"
                        >
                            Dashboard
                        </Link>
                    </div>
                </div>
            </div>
        </footer>

        <!-- TRADE SHOW, above the scroll-to-top button -->
        <Transition
            :enter-active-class="
                tradeShowAnimates
                    ? 'transition duration-700 ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none'
                    : ''
            "
            :enter-from-class="
                tradeShowAnimates
                    ? 'translate-x-6 translate-y-10 scale-95 opacity-0'
                    : ''
            "
            leave-active-class="transition duration-200 ease-in motion-reduce:transition-none"
            leave-to-class="translate-y-4 scale-95 opacity-0"
        >
            <aside
                v-if="tradeShowBanner"
                class="fixed right-5 bottom-20 z-50 w-[calc(100%-2.5rem)] max-w-sm overflow-hidden rounded-2xl border border-white/10 bg-[#0b2545] text-white shadow-2xl shadow-[#0b2545]/30 md:right-8 md:bottom-24"
                aria-label="Trade show"
            >
                <div class="h-1 bg-[#7bc043]"></div>
                <div class="relative p-5">
                    <button
                        type="button"
                        aria-label="Close"
                        class="absolute top-3 right-3 grid h-7 w-7 place-items-center rounded-full text-white/60 transition hover:bg-white/10 hover:text-white"
                        @click="dismissTradeShow"
                    >
                        <X class="h-4 w-4" />
                    </button>
                    <p
                        class="flex items-start gap-2.5 pr-8 text-2xl leading-tight font-black text-[#7bc043]"
                    >
                        <!-- A live dot: something is happening. -->
                        <span class="relative mt-2.5 flex h-2.5 w-2.5 shrink-0">
                            <span
                                class="absolute inline-flex h-full w-full rounded-full bg-[#7bc043] opacity-75 motion-safe:animate-ping"
                            ></span>
                            <span
                                class="relative inline-flex h-2.5 w-2.5 rounded-full bg-[#7bc043]"
                            ></span>
                        </span>
                        {{ tradeShowBanner.label }}
                    </p>
                    <p
                        class="mt-2 pr-6 text-base leading-snug font-bold text-white"
                    >
                        {{ tradeShowBannerText }}
                    </p>
                    <Link
                        :href="tradeShow.url()"
                        class="group mt-4 inline-flex items-center gap-2 rounded-md bg-[#7bc043] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                    >
                        {{
                            tradeShowBanner.phase === 'past'
                                ? 'Book a call'
                                : 'See the details'
                        }}
                        <ArrowRight class="trade-show-nudge h-4 w-4" />
                    </Link>
                </div>
            </aside>
        </Transition>

        <button
            type="button"
            aria-label="Scroll to top"
            :class="[
                'fixed right-5 bottom-5 z-50 grid h-12 w-12 place-items-center rounded-full bg-[#123b70] text-white shadow-xl shadow-[#0b2545]/25 transition duration-200 hover:bg-[#7bc043] focus:ring-2 focus:ring-[#7bc043] focus:ring-offset-2 focus:outline-none md:right-8 md:bottom-8',
                showScrollTop
                    ? 'translate-y-0 opacity-100'
                    : 'pointer-events-none translate-y-4 opacity-0',
            ]"
            @click="scrollToTop"
        >
            <ArrowUp class="h-5 w-5" />
        </button>

        <CookieConsent />
    </div>
</template>

<style scoped>
/* The card's arrow nudges now and then, so the button reads as the way in. */
.trade-show-nudge {
    animation: trade-show-nudge 3.2s ease-in-out 2.5s infinite;
}

@keyframes trade-show-nudge {
    0%,
    80%,
    100% {
        transform: translateX(0);
    }

    86% {
        transform: translateX(4px);
    }

    92% {
        transform: translateX(0);
    }

    96% {
        transform: translateX(3px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .trade-show-nudge {
        animation: none;
    }
}

.reveal-section {
    opacity: 0;
    transform: translateY(28px);
    transition:
        opacity 650ms ease,
        transform 650ms ease;
}

.reveal-section.is-visible {
    opacity: 1;
    transform: translateY(0);
}

.motion-card {
    transition:
        transform 220ms ease,
        box-shadow 220ms ease;
}

.motion-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 22px 48px rgb(11 37 69 / 0.12);
}

.hero-enter {
    animation: hero-enter 800ms cubic-bezier(0.2, 0.8, 0.2, 1) both;
}

.photo-float {
    animation: photo-float 7.5s ease-in-out infinite;
}

@keyframes hero-enter {
    from {
        opacity: 0;
        transform: translateY(24px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes photo-float {
    0%,
    100% {
        translate: 0 0;
    }
    50% {
        translate: 0 -10px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .reveal-section,
    .hero-enter {
        opacity: 1;
        transform: none;
        animation: none;
        transition: none;
    }

    .photo-float {
        animation: none;
    }

    .motion-card,
    .motion-card:hover {
        transform: none;
        box-shadow: none;
    }
}
</style>

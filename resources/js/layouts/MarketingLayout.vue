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
import { computed, onMounted, onUnmounted, ref } from 'vue';
import {
    about,
    contact,
    dashboard,
    faq,
    home,
    howItWorks,
    login,
    services,
} from '@/routes';
import * as blog from '@/routes/blog';
import * as careers from '@/routes/careers';
import * as life from '@/routes/life';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        seoImage?: string;
        canonical?: string;
        canRegister?: boolean;
        transparentHeader?: boolean;
    }>(),
    {
        canRegister: true,
        transparentHeader: false,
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

const navItems = computed(() => [
    { label: 'Home', href: home.url() },
    { label: 'About', href: about.url() },
    { label: 'Services', href: services.url() },
    { label: 'Careers', href: careers.index.url() },
    { label: 'Blog', href: blog.index.url() },
    { label: 'How It Works', href: howItWorks.url() },
    { label: 'FAQ', href: faq.url() },
    { label: 'Contact', href: contact.url() },
]);

const isActive = (href: string) => {
    return currentPath.value === href;
};

const updateScrollTopVisibility = () => {
    showScrollTop.value = window.scrollY > 560;
    isAtTop.value = window.scrollY < 60;
};

const scrollToTop = () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

let revealObserver: IntersectionObserver | null = null;

onMounted(() => {
    updateScrollTopVisibility();
    window.addEventListener('scroll', updateScrollTopVisibility, {
        passive: true,
    });

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document
            .querySelectorAll<HTMLElement>('.reveal-section')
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
        .querySelectorAll<HTMLElement>('.reveal-section')
        .forEach((section) => revealObserver?.observe(section));
});

onUnmounted(() => {
    window.removeEventListener('scroll', updateScrollTopVisibility);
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
                transparentHeader && isAtTop && !menuOpen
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
                            transparentHeader && isAtTop && !menuOpen
                                ? 'brightness-0 invert'
                                : '',
                        ]"
                    />
                </Link>

                <nav
                    class="hidden items-center gap-7 text-sm font-bold lg:flex"
                >
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        prefetch
                        :class="[
                            'transition',
                            isActive(item.href)
                                ? 'text-[#7bc043]'
                                : transparentHeader && isAtTop && !menuOpen
                                  ? 'text-white hover:text-[#7bc043]'
                                  : 'text-[#2b415b] hover:text-[#7bc043]',
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="hidden items-center gap-3 md:flex">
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
                        transparentHeader && isAtTop && !menuOpen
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
                class="border-t border-[#dbe8d2] bg-white px-5 py-5 lg:hidden"
            >
                <nav class="flex flex-col gap-2">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-md px-3 py-3 font-black text-[#123b70] hover:bg-[#edf7e8]"
                        @click="menuOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                    <Link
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
                class="mx-auto grid max-w-7xl gap-10 px-5 py-14 lg:grid-cols-[1fr_0.75fr] lg:px-8"
            >
                <div>
                    <img
                        src="/logo-transparent.png"
                        alt="CorePathBPO.com"
                        class="h-16 w-auto brightness-0 invert"
                    />
                    <p class="mt-6 max-w-xl text-lg leading-8 text-white/75">
                        Dedicated offshore team members for U.S. businesses,
                        supported by professional office space, equipment, IT,
                        HR, and admin operations.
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
                <div class="grid gap-8 sm:grid-cols-2">
                    <div>
                        <h3 class="font-black text-[#7bc043]">Company</h3>
                        <div class="mt-4 flex flex-col gap-3 text-white/75">
                            <Link :href="about.url()">About</Link>
                            <Link :href="services.url()">Services</Link>
                            <Link :href="careers.index.url()">Careers</Link>
                            <Link :href="life.index.url()"
                                >Life at CorePath</Link
                            >
                            <Link :href="howItWorks.url()">How It Works</Link>
                            <Link :href="faq.url()">FAQ</Link>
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
                            v-if="$page.props.auth.user"
                            :href="dashboard.url()"
                            class="text-white/40 transition hover:text-white/80"
                        >
                            Dashboard
                        </Link>
                        <Link
                            v-else
                            :href="login.url()"
                            class="text-white/40 transition hover:text-white/80"
                        >
                            Login
                        </Link>
                    </div>
                </div>
            </div>
        </footer>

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
    </div>
</template>

<style scoped>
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

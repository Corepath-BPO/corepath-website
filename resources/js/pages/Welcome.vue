<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeDollarSign,
    Building2,
    CalendarDays,
    Check,
    CheckCircle2,
    ClipboardList,
    Clock,
    Headphones,
    Minus,
    PhoneCall,
    Plus,
    Quote,
    ShieldCheck,
    Star,
    UserRound,
    Users,
    Wifi,
    Workflow,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { faqItems, photos, processSteps, roles } from '@/lib/marketing';
import { contact } from '@/routes';

type Testimonial = {
    id: number;
    name: string;
    title: string | null;
    company: string | null;
    quote: string;
    avatar_url: string | null;
    rating: number;
};

type PartnerLogo = {
    name: string;
    src: string;
    href?: string | null;
};

const props = withDefaults(
    defineProps<{
        canRegister: boolean;
        testimonials: Testimonial[];
        partnerLogos: PartnerLogo[];
    }>(),
    {
        canRegister: true,
        testimonials: () => [],
        partnerLogos: () => [],
    },
);

const heroPhoto = '/hero-bg.jpg';

const trustItems = [
    'Office-Based Staff, Never Work-From-Home',
    'Aligned to Your U.S. Business Hours',
    'Fiber, Starlink Backup & Generator Power',
    'Dedicated Employees You Manage Directly',
];

const heroStats = [
    { value: '60-70%', label: 'Cost reduction vs. U.S. hiring' },
    { value: '$8-$15', label: 'Per-hour, all-in fixed rate' },
    { value: '100%', label: 'Office-based, dedicated team' },
    { value: 'U.S. Hours', label: 'EST, CST, or PST shifts' },
];

const whyChooseUs = [
    {
        icon: Users,
        title: 'Dedicated Employees',
        text: 'Exclusive staff who work only for you, integrated into your systems and workflows.',
    },
    {
        icon: BadgeDollarSign,
        title: '60-70% Cost Reduction',
        text: 'Fixed hourly rate of $8-$15 with no hidden cost or office overhead.',
    },
    {
        icon: Building2,
        title: 'Office Extension Model',
        text: 'Professional office, equipment, IT, HR, and admin operations included.',
    },
    {
        icon: Wifi,
        title: 'Enterprise Infrastructure',
        text: 'Fiber internet, Starlink backup, and generator-backed power.',
    },
    {
        icon: ShieldCheck,
        title: 'Full Client Control',
        text: 'You manage your team. We handle the operations and infrastructure.',
    },
    {
        icon: Workflow,
        title: 'Full-Time or Part-Time Staffing',
        text: 'Choose full-time coverage or part-time capacity, then scale up as your workload grows, without local hiring cycles.',
    },
];

/** The two staffing arrangements, shown side by side after Why Choose Us. */
const staffingArrangements = [
    {
        icon: CalendarDays,
        title: 'Full-Time Offshore Staffing',
        schedule: '40 hours/week',
        text: 'Ideal for businesses requiring daily operational coverage, ongoing responsibilities, and a fully integrated team member.',
        fit: 'Best suited for operations coordinators, accountants, dispatchers, and administrative support.',
    },
    {
        icon: Clock,
        title: 'Part-Time Offshore Staffing',
        schedule: 'Flexible schedule*',
        text: 'Ideal for businesses that need recurring professional support without requiring a full-time employee.',
        fit: 'Potentially suitable for bookkeeping, estimating, CAD and drafting, reporting, and administrative work.',
    },
];

const bpoBenefits = [
    'Reduce labor and overhead costs',
    'Access a global talent pool',
    'Scale teams quickly and efficiently',
    'Maintain focus on core business functions',
];

const bpoSteps = [
    {
        icon: ClipboardList,
        title: 'Identify Roles or Functions',
        text: 'Construction support, accounting and finance, or customer support and operations.',
    },
    {
        icon: Users,
        title: 'Partner with a BPO Provider',
        text: 'The provider recruits and supports qualified staff.',
    },
    {
        icon: Workflow,
        title: 'Team Integration',
        text: 'Offshore staff work directly with your systems and processes.',
    },
    {
        icon: Headphones,
        title: 'Ongoing Support',
        text: 'The provider handles HR, infrastructure, and backend operations.',
    },
];

const modernComparison = [
    ['Task-based', 'Dedicated team members'],
    ['Limited control', 'Full client control'],
    ['Shared resources', 'Exclusive staff'],
    ['Minimal integration', 'Fully integrated workflows'],
];

const fitItems = [
    'Want to reduce operational costs',
    'Need to scale teams quickly',
    'Require reliable back-office support',
    'Prefer to focus on growth and revenue-generating activities',
];

const problemPoints = [
    '$25-$45+/hr true cost',
    'Office rent and utilities',
    'Hiring delays and turnover',
    'Limited scalability',
];

const solutionPoints = [
    'Dedicated employees using an office extension model, not outsourcing',
    'No overhead cost: office rent, utilities, and computer equipment included',
    'Enterprise-grade infrastructure: fiber internet, Starlink backup, and generator',
    'Fixed hourly rate with no hidden cost',
    'Scalable team model aligned with your growth',
    '60-70% cost reduction',
];

const comparisonRows = [
    ['Hourly Cost', '$25 - $45+', '$7 - $15', '$8 - $15'],
    ['Control', 'High', 'High', 'High'],
    ['Office Setup', 'High Cost', 'None', 'Included'],
    ['Infrastructure', 'Variable', 'Unreliable', 'Enterprise-Grade'],
    ['Scalability', 'Limited', 'Limited', 'High'],
    ['Continuity', 'Medium', 'Low', 'High'],
];

const analysisItems = [
    {
        title: 'Cost Efficiency Without Compromise',
        points: [
            'U.S. Hiring: Highest cost due to salaries, benefits, and overhead.',
            'Direct VA: Lower cost but often inconsistent performance.',
            'CorePathBPO.com: Competitive cost with fully bundled infrastructure and support.',
        ],
        result: 'CorePathBPO.com provides significantly higher reliability and structure, resulting in better long-term ROI.',
    },
    {
        title: 'Control Remains with the Client',
        points: [
            'U.S. Hiring: Full control but requires internal management and resources.',
            'Direct VA: Control exists, but lacks structure and oversight.',
            'CorePathBPO.com: Full control within a structured, supported environment.',
        ],
        result: 'You manage your staff, while infrastructure and support are handled externally.',
    },
    {
        title: 'Office Setup & Infrastructure Advantage',
        points: [
            'U.S. Hiring: Requires investment in office space, utilities, and IT.',
            'Direct VA: No office, but dependent on home setup.',
            'CorePathBPO.com: Fully equipped office included with enterprise-grade systems.',
        ],
        result: 'CorePathBPO.com eliminates capital expenditures while delivering professional-grade working conditions.',
    },
    {
        title: 'Enterprise-Grade Reliability',
        points: [
            'U.S. Hiring: Generally reliable but tied to physical office and costs.',
            'Direct VA: Higher risk from unstable internet, power, and environment.',
            'CorePathBPO.com: Fiber, Starlink backup, and generator-backed power.',
        ],
        result: 'CorePathBPO.com significantly reduces operational risk by supporting business continuity and uptime.',
    },
    {
        title: 'Scalability for Growth',
        points: [
            'U.S. Hiring: Limited by hiring cycles and overhead costs.',
            'Direct VA: Limited capacity because it is individual-based.',
            'CorePathBPO.com: Highly scalable team model.',
        ],
        result: 'CorePath allows companies to scale teams quickly without operational friction.',
    },
];

const philippinesAdvantages = [
    {
        title: 'Strong English Proficiency',
        details: [
            'English is one of the official languages of the Philippines.',
            'Used in education, business, and daily communication.',
            'Neutral accent and strong comprehension.',
        ],
        result: 'Clear communication with clients, tenants, vendors, and internal teams without language barriers.',
    },
    {
        title: 'Fast Learners & Highly Adaptable',
        details: [
            'Strong educational foundation.',
            'Quick to learn new systems and workflows.',
            'Comfortable working with U.S.-based tools and processes.',
        ],
        result: 'Faster onboarding, minimal training time, and smoother integration into your operations.',
    },
    {
        title: 'Strong Work Ethic & Accountability',
        details: [
            'High level of professionalism and reliability.',
            'Results-oriented and committed to performance.',
            'Respectful of deadlines and responsibilities.',
        ],
        result: 'Consistent output and dependable team members you can trust.',
    },
    {
        title: 'Cultural Alignment with U.S. Businesses',
        details: [
            'Familiar with Western communication styles.',
            'Customer-service oriented mindset.',
            'Experience supporting U.S.-based companies.',
        ],
        result: 'Seamless collaboration with your existing team and clients.',
    },
    {
        title: 'Customer Service Excellence',
        details: [
            'Known globally for strong customer support skills.',
            'Patient, professional, and solution-oriented.',
            'High empathy and communication clarity.',
        ],
        result: 'Better client interactions, higher satisfaction, and improved retention.',
    },
    {
        title: 'Long-Term Commitment & Team Stability',
        details: [
            'Strong preference for stable, long-term employment.',
            'Lower turnover compared to freelance models.',
            'High loyalty when working in structured environments.',
        ],
        result: 'Reduced hiring disruption and long-term team continuity.',
    },
];

const infrastructure = [
    'Fiber internet connection',
    'Starlink backup internet',
    'Backup power generator',
    'Secure and monitored IT systems',
];

const pricingIncludes = [
    'Employee compensation and government mandated benefits',
    'HMO prepaid healthcare plan for employee and insurance coverage',
    'Office and computer equipment',
    'IT infrastructure',
    'HR and admin support',
];

const sampleTestimonials: Testimonial[] = [
    {
        id: 1,
        quote: 'CorePathBPO transformed our operations. We replaced three U.S. positions with a dedicated offshore team and cut $130,000 in annual cost without sacrificing quality, response time, or control. Onboarding was organized from the first week: they learned our property management software, documented every process, and sent daily reports so we always knew where things stood. A year later, the team handles leasing follow-ups, maintenance coordination, and tenant communication, and our U.S. staff finally have time to focus on growth instead of paperwork.',
        name: 'Michael Carter',
        title: 'CEO',
        company: 'Coastal Property Group',
        avatar_url:
            'https://images.unsplash.com/photo-1560250097-0b93528c311a?ixlib=rb-4.0.3&auto=format&fit=facearea&facepad=2.5&w=200&h=200&q=85',
        rating: 5,
    },
    {
        id: 2,
        quote: 'The team became part of our daily workflow quickly. CorePathBPO gave us reliable office-based support with the structure we could not get from freelance hiring. Before CorePathBPO, we cycled through contractors who disappeared during busy months or worked hours that never overlapped with ours. Now we have a consistent team on our schedule, a supervisor who keeps quality in check, and backup coverage whenever someone is out. Our response times to residents improved within the first month, and they have stayed that way.',
        name: 'Sarah Mitchell',
        title: 'Operations Director',
        company: 'Lone Star Rentals',
        avatar_url:
            'https://images.unsplash.com/photo-1551836022-d5d88e9218df?ixlib=rb-4.0.3&auto=format&fit=facearea&facepad=2.5&w=200&h=200&q=85',
        rating: 5,
    },
    {
        id: 3,
        quote: 'We scaled customer support and admin coverage without adding office overhead. The reliability, communication, and cost savings have been exactly what we needed. We were hesitant about offshore support because of past experiences with call centers, but this felt like opening a second office. The team joins our meetings, uses our tools, and takes ownership of their work. With fiber, Starlink, and generator backup, we have not lost a single day to outages, and the savings let us reinvest in the parts of the business that matter most.',
        name: 'David Ramirez',
        title: 'Managing Partner',
        company: 'Axis Property Services',
        avatar_url:
            'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?ixlib=rb-4.0.3&auto=format&fit=facearea&facepad=2.5&w=200&h=200&q=85',
        rating: 5,
    },
];

const displayedTestimonials = computed(() => {
    return (
        props.testimonials.length > 0 ? props.testimonials : sampleTestimonials
    ).slice(0, 3);
});

/**
 * Quotes longer than this are clamped to six lines with a "Read more" toggle,
 * so one long testimonial doesn't stretch all three cards.
 */
const testimonialClampLength = 220;
const expandedTestimonialIds = ref<number[]>([]);

const isTestimonialExpanded = (id: number): boolean =>
    expandedTestimonialIds.value.includes(id);

/**
 * On mobile the cards become a swipeable row; the dots track whichever card
 * is centred and scroll to a card when tapped.
 */
const testimonialTrack = ref<HTMLElement | null>(null);
const activeTestimonialSlide = ref(0);

const testimonialSlideWidth = (): number => {
    const track = testimonialTrack.value;
    const firstCard = track?.firstElementChild as HTMLElement | undefined;

    if (!track || !firstCard) {
        return 0;
    }

    return (
        firstCard.offsetWidth + parseFloat(getComputedStyle(track).columnGap)
    );
};

const updateActiveTestimonialSlide = () => {
    const slideWidth = testimonialSlideWidth();

    if (testimonialTrack.value && slideWidth > 0) {
        activeTestimonialSlide.value = Math.round(
            testimonialTrack.value.scrollLeft / slideWidth,
        );
    }
};

const goToTestimonialSlide = (index: number) => {
    testimonialTrack.value?.scrollTo({
        left: index * testimonialSlideWidth(),
        behavior: 'smooth',
    });
};

const toggleTestimonial = (id: number) => {
    expandedTestimonialIds.value = isTestimonialExpanded(id)
        ? expandedTestimonialIds.value.filter((expanded) => expanded !== id)
        : [...expandedTestimonialIds.value, id];
};

/**
 * No hardcoded fallback. The same five partners used to be baked in here and
 * shown whenever the table came back empty, which left the strip looking
 * populated while the admin screen was empty and nobody could add or remove
 * one. They are rows now, so an empty strip means an empty table -- which is
 * the truth, and is fixable from the admin.
 */
const brandLogos = computed<PartnerLogo[]>(() =>
    [...props.partnerLogos].sort((a, b) => a.name.localeCompare(b.name)),
);

/**
 * Each marquee track repeats the logos until it holds at least this many, so
 * a short list still spans a wide screen instead of scrolling past a gap.
 */
const minimumLogosPerTrack = 14;

const brandTrackLogos = computed<PartnerLogo[]>(() => {
    if (brandLogos.value.length === 0) {
        return [];
    }

    const repeats = Math.ceil(minimumLogosPerTrack / brandLogos.value.length);

    return Array.from({ length: repeats }, () => brandLogos.value).flat();
});

/** Roughly three seconds per logo keeps the scroll speed steady. */
const brandMarqueeDuration = computed(
    () => `${brandTrackLogos.value.length * 3}s`,
);

/**
 * Logos are sized to a shared visual area rather than a shared height, so a
 * round badge renders taller than a wide wordmark and both read at the same
 * weight. Aspect ratios are measured once each image loads.
 */
const logoAspectRatios = ref<Record<string, number>>({});

const recordLogoAspectRatio = (src: string, event: Event) => {
    const image = event.target as HTMLImageElement;

    if (image.naturalHeight > 0) {
        logoAspectRatios.value[src] = image.naturalWidth / image.naturalHeight;
    }
};

const logoSize = (
    src: string,
    area = 12000,
    minHeight = 48,
    maxWidth = 220,
): { height: string; maxWidth: string } => {
    const aspectRatio = logoAspectRatios.value[src];

    if (!aspectRatio) {
        return { height: '64px', maxWidth: `${maxWidth}px` };
    }

    const height = Math.min(
        88,
        Math.max(minHeight, Math.sqrt(area / aspectRatio)),
    );

    return { height: `${Math.round(height)}px`, maxWidth: `${maxWidth}px` };
};

/**
 * The still desktop row uses a smaller shared area than the mobile marquee so
 * every logo fits on one line at once.
 */
const staticLogoArea = 7000;
const staticLogoMinHeight = 40;

/**
 * Phones get the logos as swipeable slides of two, auto-advancing until the
 * visitor touches the slider.
 */
const logoSlides = computed<PartnerLogo[][]>(() => {
    const slides: PartnerLogo[][] = [];

    for (let index = 0; index < brandLogos.value.length; index += 2) {
        slides.push(brandLogos.value.slice(index, index + 2));
    }

    return slides;
});

const logoSlideTrack = ref<HTMLElement | null>(null);
const activeLogoSlide = ref(0);
const isLogoAutoplayStopped = ref(false);
let logoAutoplayInterval: ReturnType<typeof setInterval> | null = null;

const updateActiveLogoSlide = () => {
    const track = logoSlideTrack.value;

    if (track && track.clientWidth > 0) {
        activeLogoSlide.value = Math.round(
            track.scrollLeft / track.clientWidth,
        );
    }
};

const goToLogoSlide = (index: number) => {
    const track = logoSlideTrack.value;

    track?.scrollTo({ left: index * track.clientWidth, behavior: 'smooth' });
};

const advanceLogoSlide = () => {
    const track = logoSlideTrack.value;

    // offsetParent is null while the slider is hidden above the phone breakpoint.
    if (isLogoAutoplayStopped.value || !track || track.offsetParent === null) {
        return;
    }

    goToLogoSlide((activeLogoSlide.value + 1) % logoSlides.value.length);
};

const tickerItems = [
    'Dedicated Offshore Teams',
    'Office-Based in Oroqueita City, Philippines',
    'Fiber + Starlink + Generator',
    '60-70% Cost Savings',
    'U.S. Small Business Focused',
    'Office Extension Model',
    'Fully Supported',
    'Enterprise Reliability',
];

const openFaq = ref<number | null>(0);
const toggleFaq = (index: number) => {
    openFaq.value = openFaq.value === index ? null : index;
};

let staggerObserver: IntersectionObserver | null = null;

onMounted(() => {
    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    const targets = document.querySelectorAll<HTMLElement>(
        '[data-stagger-group]',
    );

    if (reduceMotion) {
        targets.forEach((el) => el.classList.add('is-visible'));

        return;
    }

    logoAutoplayInterval = setInterval(advanceLogoSlide, 3500);

    staggerObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    staggerObserver?.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.18 },
    );

    targets.forEach((el) => staggerObserver?.observe(el));
});

onUnmounted(() => {
    staggerObserver?.disconnect();
    staggerObserver = null;

    if (logoAutoplayInterval) {
        clearInterval(logoAutoplayInterval);
    }
});
</script>

<template>
    <MarketingLayout
        title="Offshore Teams for Construction & Property Management | CorePathBPO"
        description="Hire dedicated, office-based professionals in the Philippines, full-time or part-time, with the office, technology, HR, and operational infrastructure provided by CorePathBPO."
        :can-register="props.canRegister"
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section
                class="relative flex min-h-screen flex-col overflow-hidden bg-[#0b2545] bg-cover bg-no-repeat"
                :style="{
                    backgroundImage: `url(${heroPhoto})`,
                    backgroundPosition: '100% 75%',
                }"
            >
                <div
                    class="absolute inset-0 bg-gradient-to-r from-[#0b2545] via-[#0b2545]/80 via-55% to-transparent"
                    aria-hidden="true"
                ></div>
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-32 right-12 hidden h-32 w-32 opacity-25 lg:right-32 lg:block"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute right-1/3 bottom-44 h-72 w-72 opacity-10"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute top-1/3 right-8 h-24 w-24 opacity-20"
                />

                <div
                    class="relative mx-auto flex w-full max-w-7xl flex-1 items-center px-5 pt-32 pb-44 text-white lg:px-8 lg:pt-40"
                >
                    <div class="max-w-2xl">
                        <h1
                            id="homepage-header"
                            class="text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                        >
                            Your Dedicated Offshore Team —
                            <span class="text-[#7bc043]"
                                >Full-Time or Part-Time.</span
                            >
                        </h1>
                        <p
                            class="mt-6 max-w-xl text-base leading-7 text-white/85 md:text-lg md:leading-8"
                        >
                            Hire skilled, office-based professionals in the
                            Philippines who work exclusively for your business.
                            Whether you need full-time support or part-time
                            capacity, CorePathBPO helps you build the right
                            staffing arrangement while providing the office,
                            technology, HR, and operational infrastructure.
                        </p>

                        <div
                            class="mt-8 flex flex-col items-stretch gap-3 sm:flex-row sm:flex-wrap sm:items-center"
                        >
                            <Link
                                :href="contact.url()"
                                id="homepage-header-hero-button"
                                class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] sm:w-auto sm:justify-start"
                            >
                                Build Your Offshore Team
                                <ArrowRight
                                    class="h-4 w-4 transition group-hover:translate-x-0.5"
                                />
                            </Link>
                            <a
                                href="tel:+12815457685"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-white/30 bg-white/5 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/15 sm:w-auto sm:justify-start"
                            >
                                <PhoneCall class="h-4 w-4 text-[#7bc043]" />
                                +1 (281) 545-7685
                            </a>
                        </div>

                        <div class="mt-10 grid gap-3 sm:grid-cols-2">
                            <div
                                v-for="item in trustItems"
                                :key="item"
                                class="flex items-center gap-2 text-xs font-bold text-white/90"
                            >
                                <Check
                                    class="h-4 w-4 shrink-0 text-[#7bc043]"
                                />
                                {{ item }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hero stats strip -->
                <div
                    class="relative border-t border-white/10 bg-[#0b2545]/70 backdrop-blur-md"
                >
                    <!-- Mobile / tablet: auto-scrolling marquee -->
                    <div class="overflow-hidden lg:hidden">
                        <div class="stats-marquee flex whitespace-nowrap">
                            <div
                                v-for="loop in 2"
                                :key="loop"
                                class="stats-track flex shrink-0"
                                :aria-hidden="loop === 2"
                            >
                                <div
                                    v-for="stat in heroStats"
                                    :key="loop + '-' + stat.label"
                                    class="flex w-[280px] shrink-0 items-center gap-4 border-r border-white/10 px-6 py-6"
                                >
                                    <div
                                        class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                                    >
                                        <CheckCircle2 class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <p
                                            class="text-2xl leading-none font-black tracking-tight text-white"
                                        >
                                            {{ stat.value }}
                                        </p>
                                        <p
                                            class="mt-1.5 text-xs leading-5 font-bold text-white/70"
                                        >
                                            {{ stat.label }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Desktop: 4-column grid -->
                    <div class="hidden lg:block">
                        <div
                            class="mx-auto grid max-w-7xl grid-cols-4 divide-x divide-white/10 px-5 lg:px-8"
                        >
                            <div
                                v-for="(stat, index) in heroStats"
                                :key="stat.label"
                                :class="[
                                    'flex items-center gap-4 py-6',
                                    index === 0 ? 'pr-7' : 'px-7',
                                ]"
                            >
                                <div
                                    class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                                >
                                    <CheckCircle2 class="h-5 w-5" />
                                </div>
                                <div>
                                    <p
                                        class="text-2xl leading-none font-black tracking-tight text-white md:text-3xl"
                                    >
                                        {{ stat.value }}
                                    </p>
                                    <p
                                        class="mt-1.5 text-xs leading-5 font-bold text-white/70"
                                    >
                                        {{ stat.label }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TESTIMONIALS -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        ref="testimonialTrack"
                        class="testimonial-track -mx-5 flex snap-x snap-mandatory scroll-px-5 gap-4 overflow-x-auto px-5 md:mx-0 md:grid md:grid-cols-3 md:gap-6 md:overflow-visible md:px-0"
                        @scroll.passive="updateActiveTestimonialSlide"
                    >
                        <figure
                            v-for="testimonial in displayedTestimonials"
                            :key="testimonial.id"
                            class="relative flex w-[85%] shrink-0 snap-center flex-col overflow-hidden rounded-2xl bg-[#f5f7f9] p-8 md:w-auto"
                        >
                            <Quote
                                class="absolute top-5 right-5 h-10 w-10 text-[#7bc043]/15"
                                aria-hidden="true"
                            />
                            <div
                                class="flex items-center gap-0.5 text-[#f5a524]"
                            >
                                <Star
                                    v-for="i in testimonial.rating"
                                    :key="i"
                                    class="h-4 w-4 fill-current"
                                />
                            </div>
                            <div class="mt-5 flex-1">
                                <blockquote
                                    :class="[
                                        'text-base leading-7 font-medium text-[#0b2545]',
                                        testimonial.quote.length >
                                            testimonialClampLength &&
                                        !isTestimonialExpanded(testimonial.id)
                                            ? 'line-clamp-6'
                                            : '',
                                    ]"
                                >
                                    “{{ testimonial.quote }}”
                                </blockquote>
                                <button
                                    v-if="
                                        testimonial.quote.length >
                                        testimonialClampLength
                                    "
                                    type="button"
                                    class="mt-3 text-sm font-bold text-[#7bc043] hover:text-[#5f9a32]"
                                    :aria-expanded="
                                        isTestimonialExpanded(testimonial.id)
                                    "
                                    @click="toggleTestimonial(testimonial.id)"
                                >
                                    {{
                                        isTestimonialExpanded(testimonial.id)
                                            ? 'Show less'
                                            : 'Read more'
                                    }}
                                </button>
                            </div>
                            <figcaption
                                class="mt-8 flex items-center gap-4 border-t border-[#0b2545]/10 pt-6"
                            >
                                <img
                                    v-if="testimonial.avatar_url"
                                    :src="testimonial.avatar_url"
                                    :alt="testimonial.name"
                                    class="h-14 w-14 shrink-0 rounded-full object-cover ring-4 ring-white"
                                />
                                <div
                                    v-else
                                    class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-[#0b2545] text-white ring-4 ring-white"
                                    :aria-label="testimonial.name"
                                >
                                    <UserRound class="h-7 w-7" />
                                </div>
                                <div>
                                    <p
                                        class="text-base font-black text-[#0b2545]"
                                    >
                                        {{ testimonial.name }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs font-bold text-[#4b6074]"
                                    >
                                        {{
                                            [
                                                testimonial.title,
                                                testimonial.company,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')
                                        }}
                                    </p>
                                </div>
                            </figcaption>
                        </figure>
                    </div>
                    <div
                        v-if="displayedTestimonials.length > 1"
                        class="mt-6 flex items-center justify-center gap-2 md:hidden"
                    >
                        <button
                            v-for="(
                                testimonial, index
                            ) in displayedTestimonials"
                            :key="testimonial.id"
                            type="button"
                            :aria-label="`Show testimonial from ${testimonial.name}`"
                            :aria-current="
                                activeTestimonialSlide === index
                                    ? 'true'
                                    : undefined
                            "
                            :class="[
                                'h-2.5 rounded-full transition-all',
                                activeTestimonialSlide === index
                                    ? 'w-8 bg-[#7bc043]'
                                    : 'w-2.5 bg-[#0b2545]/20',
                            ]"
                            @click="goToTestimonialSlide(index)"
                        ></button>
                    </div>
                </div>
            </section>

            <!-- BRANDS LOGO STRIP -->
            <section
                v-if="brandLogos.length > 0"
                class="border-y border-[#eceee6] bg-white py-14"
            >
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="flex items-center justify-center gap-4">
                        <span
                            class="hidden h-px w-16 bg-[#0b2545]/15 sm:block"
                            aria-hidden="true"
                        ></span>
                        <p
                            class="text-center text-sm font-bold tracking-wider text-[#0b2545]/70 uppercase"
                        >
                            Trusted by U.S. Small &amp; Mid-Sized Businesses
                        </p>
                        <span
                            class="hidden h-px w-16 bg-[#0b2545]/15 sm:block"
                            aria-hidden="true"
                        ></span>
                    </div>
                    <!--
                        Desktop shows every logo once, side by side. Phones are
                        too narrow for one row, so they keep the marquee below.
                    -->
                    <div
                        class="mt-10 hidden flex-wrap items-center justify-center gap-x-10 gap-y-6 xl:flex"
                    >
                        <component
                            :is="logo.href ? 'a' : 'span'"
                            v-for="logo in brandLogos"
                            :key="logo.name"
                            :href="logo.href ?? undefined"
                            :target="logo.href ? '_blank' : undefined"
                            :rel="logo.href ? 'noopener noreferrer' : undefined"
                            class="group flex shrink-0 items-center justify-center"
                        >
                            <img
                                :src="logo.src"
                                :alt="logo.name"
                                :style="
                                    logoSize(
                                        logo.src,
                                        staticLogoArea,
                                        staticLogoMinHeight,
                                    )
                                "
                                class="w-auto object-contain opacity-60 grayscale transition duration-300 group-hover:opacity-100 group-hover:grayscale-0"
                                @load="recordLogoAspectRatio(logo.src, $event)"
                            />
                        </component>
                    </div>
                    <div class="mt-8 md:hidden">
                        <div
                            ref="logoSlideTrack"
                            class="logo-slide-track flex snap-x snap-mandatory overflow-x-auto"
                            @scroll.passive="updateActiveLogoSlide"
                            @pointerdown="isLogoAutoplayStopped = true"
                        >
                            <div
                                v-for="(slide, slideIndex) in logoSlides"
                                :key="slideIndex"
                                class="grid w-full shrink-0 snap-center grid-cols-2 items-center justify-items-center gap-6 px-2 py-2"
                            >
                                <component
                                    :is="logo.href ? 'a' : 'span'"
                                    v-for="logo in slide"
                                    :key="logo.name"
                                    :href="logo.href ?? undefined"
                                    :target="logo.href ? '_blank' : undefined"
                                    :rel="
                                        logo.href
                                            ? 'noopener noreferrer'
                                            : undefined
                                    "
                                    class="flex items-center justify-center"
                                    :class="
                                        slide.length === 1 ? 'col-span-2' : ''
                                    "
                                >
                                    <img
                                        :src="logo.src"
                                        :alt="logo.name"
                                        :style="
                                            logoSize(
                                                logo.src,
                                                staticLogoArea,
                                                staticLogoMinHeight,
                                                150,
                                            )
                                        "
                                        class="w-auto object-contain opacity-70 grayscale"
                                        @load="
                                            recordLogoAspectRatio(
                                                logo.src,
                                                $event,
                                            )
                                        "
                                    />
                                </component>
                            </div>
                        </div>
                        <div
                            v-if="logoSlides.length > 1"
                            class="mt-5 flex items-center justify-center gap-2"
                        >
                            <button
                                v-for="(slide, slideIndex) in logoSlides"
                                :key="slideIndex"
                                type="button"
                                :aria-label="`Show partner logos ${slideIndex + 1} of ${logoSlides.length}`"
                                :aria-current="
                                    activeLogoSlide === slideIndex
                                        ? 'true'
                                        : undefined
                                "
                                :class="[
                                    'h-2 rounded-full transition-all',
                                    activeLogoSlide === slideIndex
                                        ? 'w-6 bg-[#7bc043]'
                                        : 'w-2 bg-[#0b2545]/20',
                                ]"
                                @click="
                                    isLogoAutoplayStopped = true;
                                    goToLogoSlide(slideIndex);
                                "
                            ></button>
                        </div>
                    </div>
                    <div
                        class="brands-viewport mt-10 hidden overflow-hidden md:block xl:hidden"
                    >
                        <div
                            class="brands-marquee flex whitespace-nowrap"
                            :style="{
                                '--brands-duration': brandMarqueeDuration,
                            }"
                        >
                            <div
                                v-for="loop in 2"
                                :key="loop"
                                class="brands-track flex shrink-0 items-center gap-14 px-7 md:gap-20 md:px-10"
                                :aria-hidden="loop === 2"
                            >
                                <!--
                                    A link only where there is a site to visit,
                                    so an unlinked partner never renders as a
                                    dead anchor. Only the first pass through the
                                    logos is exposed; every repeat and the
                                    duplicated marquee track are hidden from
                                    assistive tech and the tab order.
                                -->
                                <component
                                    :is="logo.href ? 'a' : 'span'"
                                    v-for="(logo, index) in brandTrackLogos"
                                    :key="loop + '-' + index"
                                    :href="logo.href ?? undefined"
                                    :target="logo.href ? '_blank' : undefined"
                                    :rel="
                                        logo.href
                                            ? 'noopener noreferrer'
                                            : undefined
                                    "
                                    :tabindex="
                                        logo.href &&
                                        loop === 1 &&
                                        index < brandLogos.length
                                            ? undefined
                                            : -1
                                    "
                                    :aria-hidden="
                                        loop === 1 && index >= brandLogos.length
                                            ? true
                                            : undefined
                                    "
                                    class="group flex shrink-0 items-center justify-center"
                                >
                                    <img
                                        :src="logo.src"
                                        :alt="logo.name"
                                        :style="logoSize(logo.src)"
                                        class="w-auto object-contain opacity-60 grayscale transition duration-300 group-hover:opacity-100 group-hover:grayscale-0"
                                        @load="
                                            recordLogoAspectRatio(
                                                logo.src,
                                                $event,
                                            )
                                        "
                                    />
                                </component>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- WHY CHOOSE US -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 left-6 h-28 w-28 opacity-25 lg:left-12"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute right-6 bottom-12 h-28 w-28 opacity-15 lg:right-16"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-12 -right-16 h-64 w-64 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Why Choose CorePathBPO
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            What sets us apart
                        </h2>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(item, index) in whyChooseUs"
                            :key="item.title"
                            class="stagger-item group rounded-xl border border-[#eceee6] bg-white p-6 transition hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                            :style="{ '--stagger-delay': `${index * 80}ms` }"
                        >
                            <div
                                class="grid h-11 w-11 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043] transition group-hover:bg-[#7bc043] group-hover:text-white"
                            >
                                <component :is="item.icon" class="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-[#0b2545]">
                                {{ item.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ item.text }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- FULL-TIME VS PART-TIME -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-5xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Full-Time or Part-Time
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Flexible Offshore Staffing Built Around Your
                            Business
                        </h2>
                        <p
                            class="mx-auto mt-4 max-w-2xl text-sm leading-6 text-[#4b6074] md:text-base md:leading-7"
                        >
                            Whether you need consistent daily support or help
                            with a specific portion of your workload,
                            CorePathBPO can help you explore a staffing
                            arrangement that fits your operations.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-4 md:grid-cols-2">
                        <article
                            v-for="arrangement in staffingArrangements"
                            :key="arrangement.title"
                            class="rounded-xl border border-[#eceee6] bg-white p-6"
                        >
                            <div class="flex items-center gap-2.5">
                                <component
                                    :is="arrangement.icon"
                                    class="h-5 w-5 text-[#7bc043]"
                                />
                                <h3 class="text-base font-bold text-[#0b2545]">
                                    {{ arrangement.title }}
                                </h3>
                            </div>
                            <p
                                class="mt-4 text-2xl font-black tracking-tight text-[#0b2545]"
                            >
                                {{ arrangement.schedule }}
                            </p>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                {{ arrangement.text }}
                            </p>
                            <p class="mt-3 text-sm leading-6 text-[#7d8a9a]">
                                {{ arrangement.fit }}
                            </p>
                        </article>
                    </div>

                    <p class="mt-5 text-center text-xs text-[#7d8a9a]">
                        *Part-time schedules are confirmed during your
                        consultation, based on the role, required coverage, and
                        candidate availability.
                    </p>
                </div>
            </section>

            <!-- ABOUT / WHAT WE DO -->
            <section
                class="relative overflow-hidden bg-[#0b2545] py-16 text-white lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -left-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-1/4 bottom-12 h-24 w-24 opacity-20"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute top-1/2 -right-20 h-72 w-72 opacity-10"
                />
                <div
                    class="relative mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-2 lg:items-center lg:px-8"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            About CorePathBPO
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight md:text-3xl"
                        >
                            Your offshore office, built for you
                        </h2>
                        <p class="mt-4 text-sm leading-6 text-white/75">
                            CorePathBPO.com Corp helps U.S. businesses hire and
                            scale dedicated offshore team members while we
                            provide the office, equipment, IT infrastructure,
                            and administrative support. You retain full control
                            of your team. We handle everything else.
                        </p>

                        <ul class="mt-6 grid gap-2.5 sm:grid-cols-2">
                            <li
                                v-for="benefit in bpoBenefits"
                                :key="benefit"
                                class="flex items-start gap-2.5 text-sm font-bold text-white"
                            >
                                <span
                                    class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]"
                                >
                                    <Check class="h-3 w-3 text-white" />
                                </span>
                                {{ benefit }}
                            </li>
                        </ul>

                        <Link
                            :href="contact.url()"
                            class="group mt-7 inline-flex items-center gap-2 rounded-md bg-[#7bc043] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#69a935]"
                        >
                            Learn More
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </Link>
                    </div>

                    <div class="relative">
                        <img
                            :src="photos.officeTeam"
                            alt="CorePathBPO team at work"
                            class="h-[380px] w-full rounded-2xl object-cover"
                        />
                        <div
                            class="absolute -bottom-5 left-5 rounded-xl bg-[#7bc043] px-5 py-4 text-white shadow-lg shadow-[#7bc043]/30"
                        >
                            <p class="text-2xl font-black">$130K+</p>
                            <p class="text-xs font-bold text-white/90">
                                Avg. annual savings
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- GREEN TICKER -->
            <section class="overflow-hidden bg-[#7bc043] py-3 text-white">
                <div class="ticker flex gap-12 whitespace-nowrap">
                    <div
                        v-for="loop in 2"
                        :key="loop"
                        class="ticker-track flex shrink-0 items-center gap-12"
                        :aria-hidden="loop > 1"
                    >
                        <div
                            v-for="item in tickerItems"
                            :key="loop + '-' + item"
                            class="flex items-center gap-3 text-sm font-bold tracking-wider uppercase"
                        >
                            <span class="text-white/70">●</span>
                            {{ item }}
                        </div>
                    </div>
                </div>
            </section>

            <!-- WHAT IS BPO — 3 CARDS -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="wave"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-12 h-12 w-48 opacity-30"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute bottom-16 left-8 h-24 w-24 opacity-25"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Understanding BPO
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            From definition to fit — what BPO means for you.
                        </h2>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-5 lg:grid-cols-3"
                    >
                        <article
                            class="stagger-item rounded-xl border border-[#eceee6] bg-white p-7"
                            :style="{ '--stagger-delay': '0ms' }"
                        >
                            <Building2 class="h-7 w-7 text-[#7bc043]" />
                            <h3
                                class="mt-5 text-lg leading-snug font-bold text-[#0b2545]"
                            >
                                What is Business Process Outsourcing?
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                Business Process Outsourcing (BPO) is the
                                practice of delegating certain business
                                functions — administrative work, customer
                                support, accounting, and operations — to a team
                                outside your local office.
                            </p>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                Instead of hiring and managing all employees
                                in-house, companies partner with a provider that
                                supplies skilled professionals along with the
                                infrastructure needed to support them.
                            </p>
                        </article>

                        <article
                            class="stagger-item rounded-xl border border-[#eceee6] bg-white p-7"
                            :style="{ '--stagger-delay': '150ms' }"
                        >
                            <BadgeDollarSign class="h-7 w-7 text-[#7bc043]" />
                            <h3
                                class="mt-5 text-lg leading-snug font-bold text-[#0b2545]"
                            >
                                Why U.S. Businesses Use BPO
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                As companies grow, operational demands increase
                                — but so do the costs of hiring locally.
                            </p>
                            <ul class="mt-4 space-y-2">
                                <li
                                    v-for="benefit in bpoBenefits"
                                    :key="benefit"
                                    class="flex gap-2 text-sm leading-6 text-[#4b6074]"
                                >
                                    <Check
                                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ benefit }}
                                </li>
                            </ul>
                            <p class="mt-4 text-sm font-bold text-[#0b2545]">
                                Result: More flexibility, lower costs, and
                                faster growth.
                            </p>
                        </article>

                        <article
                            class="stagger-item rounded-xl bg-[#0b2545] p-7 text-white"
                            :style="{ '--stagger-delay': '300ms' }"
                        >
                            <ShieldCheck class="h-7 w-7 text-[#7bc043]" />
                            <h3 class="mt-5 text-lg leading-snug font-bold">
                                Where CorePathBPO.com Corp Fits In
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-white/75">
                                CorePathBPO operates as a next-generation BPO
                                provider focused on an Office Extension Model.
                                We hire dedicated employees, provide workspace,
                                equipment, and IT infrastructure, ensure
                                enterprise-grade reliability, and allow you to
                                manage your team directly.
                            </p>
                            <p class="mt-4 text-sm font-bold text-[#7bc043]">
                                You get the control of local hiring with the
                                cost efficiency of offshore staffing.
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- HOW BPO WORKS -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-12 -right-16 h-64 w-64 opacity-15"
                />
                <DecorShape
                    variant="dots"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-10 left-10 h-28 w-28 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            How BPO Works
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            You stay in control. We handle the overhead.
                        </h2>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <article
                            v-for="(step, index) in bpoSteps"
                            :key="step.title"
                            class="stagger-item rounded-xl border border-[#eceee6] bg-white p-6"
                            :style="{ '--stagger-delay': `${index * 100}ms` }"
                        >
                            <div
                                class="grid h-10 w-10 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043]"
                            >
                                <component :is="step.icon" class="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-[#0b2545]">
                                {{ step.title }}
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                {{ step.text }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- MODERN BPO VS TRADITIONAL -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-16 right-10 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="diagonal"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-12 left-8 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-2xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Modern BPO vs Traditional Outsourcing
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            You are not outsourcing your business. You are
                            building your team more efficiently.
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                            Many business owners associate BPO with outsourcing
                            tasks. Modern BPO has evolved significantly.
                        </p>
                    </div>

                    <div class="mt-8 grid gap-4 md:grid-cols-2">
                        <div
                            class="rounded-xl border border-[#eceee6] bg-white p-6"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                            >
                                Traditional Outsourcing
                            </p>
                            <ul class="mt-4 space-y-2.5">
                                <li
                                    v-for="row in modernComparison"
                                    :key="row[0]"
                                    class="flex items-start gap-2.5 text-sm text-[#4b6074]"
                                >
                                    <span
                                        class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#fbe9e8] text-[#c44b44]"
                                    >
                                        <X class="h-3 w-3" />
                                    </span>
                                    {{ row[0] }}
                                </li>
                            </ul>
                        </div>
                        <div class="rounded-xl bg-[#0b2545] p-6 text-white">
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Modern BPO — CorePathBPO Model
                            </p>
                            <ul class="mt-4 space-y-2.5">
                                <li
                                    v-for="row in modernComparison"
                                    :key="row[1]"
                                    class="flex items-start gap-2.5 text-sm font-bold"
                                >
                                    <span
                                        class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]"
                                    >
                                        <Check class="h-3 w-3" />
                                    </span>
                                    {{ row[1] }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PROBLEM / SOLUTION -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-8 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="rings"
                    color="#0b2545"
                    class="mk-spin-slow pointer-events-none absolute -bottom-12 -left-12 h-56 w-56 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            The CorePathBPO Advantage
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            Lower overhead, stronger reliability, scalable teams
                        </h2>
                    </div>

                    <div class="mt-10 grid gap-5 lg:grid-cols-[0.85fr_1.15fr]">
                        <article
                            class="rounded-xl border border-[#eceee6] bg-white p-6"
                        >
                            <p
                                class="text-xs font-bold tracking-wider text-[#c44b44] uppercase"
                            >
                                The Problem
                            </p>
                            <h3 class="mt-3 text-base font-bold text-[#0b2545]">
                                U.S. companies face high labor costs, office
                                overhead, and scalability challenges.
                            </h3>
                            <ul class="mt-5 space-y-2">
                                <li
                                    v-for="point in problemPoints"
                                    :key="point"
                                    class="flex items-start gap-2.5 text-sm text-[#4b6074]"
                                >
                                    <span
                                        class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#fbe9e8] text-[#c44b44]"
                                    >
                                        <X class="h-3 w-3" />
                                    </span>
                                    {{ point }}
                                </li>
                            </ul>
                        </article>
                        <article class="rounded-xl bg-[#0b2545] p-6 text-white">
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                The Solution
                            </p>
                            <h3 class="mt-3 text-base font-bold">
                                CorePathBPO.com provides dedicated offshore
                                staff with full office infrastructure.
                            </h3>
                            <ul class="mt-5 grid gap-2 sm:grid-cols-2">
                                <li
                                    v-for="point in solutionPoints"
                                    :key="point"
                                    class="flex items-start gap-2.5 text-sm leading-5"
                                >
                                    <span
                                        class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]"
                                    >
                                        <Check class="h-3 w-3" />
                                    </span>
                                    {{ point }}
                                </li>
                            </ul>
                        </article>
                    </div>
                </div>
            </section>

            <!-- COMPARATIVE ANALYSIS -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float pointer-events-none absolute right-12 bottom-16 h-24 w-24 opacity-15"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-12 h-64 w-64 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-2xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Comparative Analysis
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            CorePathBPO vs U.S. Hiring vs Direct VA
                        </h2>
                    </div>

                    <div
                        class="mt-8 overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                    >
                        <div class="overflow-x-auto">
                            <table
                                class="w-full min-w-[720px] text-left text-sm"
                            >
                                <thead>
                                    <tr class="bg-[#0b2545] text-white">
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            Category
                                        </th>
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            U.S. Hiring
                                        </th>
                                        <th
                                            class="px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            Direct Virtual Assistant
                                        </th>
                                        <th
                                            class="bg-[#7bc043] px-5 py-4 text-xs font-bold tracking-wider uppercase"
                                        >
                                            CorePathBPO.com
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#eceee6]">
                                    <tr
                                        v-for="row in comparisonRows"
                                        :key="row[0]"
                                    >
                                        <td
                                            class="px-5 py-3.5 font-bold text-[#0b2545]"
                                        >
                                            {{ row[0] }}
                                        </td>
                                        <td class="px-5 py-3.5 text-[#4b6074]">
                                            {{ row[1] }}
                                        </td>
                                        <td class="px-5 py-3.5 text-[#4b6074]">
                                            {{ row[2] }}
                                        </td>
                                        <td
                                            class="bg-[#edf7e8] px-5 py-3.5 font-bold text-[#0b2545]"
                                        >
                                            {{ row[3] }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-8 grid gap-4 md:grid-cols-2 lg:grid-cols-5"
                    >
                        <article
                            v-for="(item, index) in analysisItems"
                            :key="item.title"
                            class="stagger-item rounded-xl border border-[#eceee6] bg-white p-5"
                            :style="{ '--stagger-delay': `${index * 80}ms` }"
                        >
                            <div
                                class="grid h-7 w-7 place-items-center rounded-md bg-[#7bc043] text-xs font-black text-white"
                            >
                                {{ index + 1 }}
                            </div>
                            <h3
                                class="mt-3 text-sm leading-snug font-bold text-[#0b2545]"
                            >
                                {{ item.title }}
                            </h3>
                            <ul class="mt-3 space-y-1">
                                <li
                                    v-for="point in item.points"
                                    :key="point"
                                    class="text-xs leading-5 text-[#4b6074]"
                                >
                                    {{ point }}
                                </li>
                            </ul>
                            <p
                                class="mt-3 border-t border-[#eceee6] pt-3 text-xs font-bold text-[#0b2545]"
                            >
                                {{ item.result }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- IS BPO RIGHT FOR YOU -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:items-center"
                    >
                        <div>
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Is BPO Right for You?
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                Ideal for companies that need scale,
                                reliability, and cost control.
                            </h2>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div
                                v-for="item in fitItems"
                                :key="item"
                                class="flex items-start gap-3 rounded-xl border border-[#eceee6] bg-[#f5f7f9] p-4 text-sm font-bold text-[#0b2545]"
                            >
                                <Check
                                    class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043]"
                                />
                                {{ item }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- WHY PHILIPPINES -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float-alt pointer-events-none absolute top-14 right-10 h-32 w-32 opacity-25"
                />
                <DecorShape
                    variant="plus"
                    color="#0b2545"
                    class="mk-float pointer-events-none absolute bottom-10 left-12 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="max-w-3xl">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Talent from the Philippines
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                        >
                            A proven workforce for U.S. businesses
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                            Companies across the U.S. continue to build teams in
                            the Philippines because of strong alignment with
                            Western business standards — communication,
                            adaptability, and work ethic.
                        </p>
                    </div>

                    <div
                        data-stagger-group
                        class="stagger-grid mt-8 grid gap-4 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="(item, index) in philippinesAdvantages"
                            :key="item.title"
                            class="stagger-item rounded-xl border border-[#eceee6] bg-white p-5"
                            :style="{ '--stagger-delay': `${index * 70}ms` }"
                        >
                            <h3
                                class="text-sm leading-snug font-bold text-[#0b2545]"
                            >
                                {{ item.title }}
                            </h3>
                            <ul class="mt-3 space-y-1">
                                <li
                                    v-for="detail in item.details"
                                    :key="detail"
                                    class="flex gap-2 text-xs leading-5 text-[#4b6074]"
                                >
                                    <span
                                        class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-[#7bc043]"
                                    ></span>
                                    {{ detail }}
                                </li>
                            </ul>
                            <p
                                class="mt-3 border-t border-[#eceee6] pt-3 text-xs font-bold text-[#0b2545]"
                            >
                                What this means: {{ item.result }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- ROLES -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
                        <div>
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Roles We Support
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                Build the team you need
                            </h2>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                Construction support, accounting and finance,
                                customer support and operations — dedicated
                                employees trained on your systems.
                            </p>
                        </div>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <div
                                v-for="role in roles"
                                :key="role"
                                class="flex items-center gap-3 rounded-lg border border-[#eceee6] bg-white p-4 text-sm font-bold text-[#0b2545]"
                            >
                                <Users
                                    class="h-4 w-4 shrink-0 text-[#7bc043]"
                                />
                                {{ role }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PROCESS -->
            <section
                class="relative overflow-hidden bg-[#0b2545] py-16 text-white lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-12 -right-12 h-64 w-64 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute bottom-10 left-12 h-24 w-24 opacity-25"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute top-1/3 -left-20 h-72 w-72 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            How We Work
                        </p>
                        <h2
                            class="mt-3 text-2xl font-black tracking-tight md:text-3xl"
                        >
                            Simple. Structured. Scalable.
                        </h2>
                    </div>
                    <div
                        data-stagger-group
                        class="stagger-grid mt-10 grid gap-4 md:grid-cols-5"
                    >
                        <article
                            v-for="(step, index) in processSteps"
                            :key="step.title"
                            class="stagger-item rounded-xl border border-white/10 bg-white/5 p-5"
                            :style="{ '--stagger-delay': `${index * 100}ms` }"
                        >
                            <div
                                class="grid h-9 w-9 place-items-center rounded-md bg-[#7bc043] text-sm font-black text-white"
                            >
                                {{ index + 1 }}
                            </div>
                            <h3 class="mt-3 text-sm leading-snug font-bold">
                                {{ step.title }}
                            </h3>
                            <p class="mt-2 text-xs leading-5 text-white/70">
                                {{ step.text }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- INFRASTRUCTURE + PRICING + CASE STUDY -->
            <section class="bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-5 lg:grid-cols-3">
                        <div
                            class="rounded-xl border border-[#eceee6] bg-white p-6"
                        >
                            <Wifi class="h-6 w-6 text-[#7bc043]" />
                            <h3 class="mt-4 text-base font-bold text-[#0b2545]">
                                Infrastructure Advantage
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                Your team operates in a professional office
                                environment built for reliability.
                            </p>
                            <ul class="mt-4 space-y-2">
                                <li
                                    v-for="item in infrastructure"
                                    :key="item"
                                    class="flex gap-2 text-xs font-bold text-[#0b2545]"
                                >
                                    <ShieldCheck
                                        class="h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                            <p class="mt-4 text-xs font-bold text-[#0b2545]">
                                No downtime. No interruptions. No risk.
                            </p>
                        </div>

                        <div class="rounded-xl bg-[#0b2545] p-6 text-white">
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Pricing Snapshot
                            </p>
                            <div class="mt-3 flex items-end gap-2">
                                <span
                                    class="text-3xl font-black tracking-tight"
                                >
                                    $8-$15
                                </span>
                                <span
                                    class="pb-1 text-xs font-bold text-white/70"
                                >
                                    per hour
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-white/65">
                                Role-dependent. No hidden cost. No overhead.
                            </p>
                            <ul class="mt-4 space-y-1.5">
                                <li
                                    v-for="item in pricingIncludes"
                                    :key="item"
                                    class="flex items-start gap-2 text-xs leading-5"
                                >
                                    <Check
                                        class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#7bc043]"
                                    />
                                    {{ item }}
                                </li>
                            </ul>
                        </div>

                        <div class="rounded-xl bg-[#7bc043] p-6 text-white">
                            <p
                                class="text-xs font-bold tracking-wider text-white/85 uppercase"
                            >
                                Client Case Study
                            </p>
                            <p class="mt-3 text-base leading-snug font-bold">
                                U.S. property management company
                            </p>
                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div class="rounded-lg bg-white/15 p-3">
                                    <p
                                        class="text-[0.65rem] font-bold tracking-wider text-white/70 uppercase"
                                    >
                                        Before
                                    </p>
                                    <p class="mt-1 text-xl font-black">
                                        $90/hr
                                    </p>
                                </div>
                                <div
                                    class="rounded-lg bg-white p-3 text-[#0b2545]"
                                >
                                    <p
                                        class="text-[0.65rem] font-bold tracking-wider text-[#7d8a9a] uppercase"
                                    >
                                        After
                                    </p>
                                    <p class="mt-1 text-xl font-black">
                                        $27/hr
                                    </p>
                                </div>
                            </div>
                            <ul class="mt-4 space-y-1.5">
                                <li
                                    class="flex items-start gap-2 text-xs leading-5"
                                >
                                    <Check
                                        class="mt-0.5 h-3.5 w-3.5 shrink-0"
                                    />
                                    70% cost savings — $130K+ annual
                                </li>
                                <li
                                    class="flex items-start gap-2 text-xs leading-5"
                                >
                                    <Check
                                        class="mt-0.5 h-3.5 w-3.5 shrink-0"
                                    />
                                    Improved response time
                                </li>
                                <li
                                    class="flex items-start gap-2 text-xs leading-5"
                                >
                                    <Check
                                        class="mt-0.5 h-3.5 w-3.5 shrink-0"
                                    />
                                    Scalable team structure
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FAQ ACCORDION -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-12 right-8 h-28 w-28 opacity-25"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -bottom-16 -left-16 h-72 w-72 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="grid gap-10 lg:grid-cols-[1fr_1.2fr] lg:items-start"
                    >
                        <div>
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Frequently Asked Questions
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                Everything you need to know
                            </h2>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                Have a question we haven't covered? Reach out
                                and our team will respond within one business
                                day.
                            </p>
                            <img
                                :src="photos.meeting"
                                alt="CorePathBPO consultation"
                                class="mt-6 hidden h-[280px] w-full rounded-xl object-cover lg:block"
                            />
                            <div class="mt-6 hidden lg:block">
                                <Link
                                    :href="contact.url()"
                                    class="group inline-flex items-center gap-2 rounded-md bg-[#7bc043] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#69a935]"
                                >
                                    Ask a Question
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </Link>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="(item, index) in faqItems"
                                :key="item.question"
                                class="overflow-hidden rounded-xl border border-[#eceee6] bg-white"
                            >
                                <button
                                    type="button"
                                    :aria-expanded="openFaq === index"
                                    class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                                    @click="toggleFaq(index)"
                                >
                                    <span
                                        class="text-sm font-bold text-[#0b2545]"
                                    >
                                        {{ item.question }}
                                    </span>
                                    <span
                                        :class="[
                                            'grid h-7 w-7 shrink-0 place-items-center rounded-full transition',
                                            openFaq === index
                                                ? 'bg-[#7bc043] text-white'
                                                : 'bg-[#edf7e8] text-[#7bc043]',
                                        ]"
                                    >
                                        <Minus
                                            v-if="openFaq === index"
                                            class="h-4 w-4"
                                        />
                                        <Plus v-else class="h-4 w-4" />
                                    </span>
                                </button>
                                <div
                                    v-show="openFaq === index"
                                    class="px-5 pb-5 text-sm leading-6 text-[#4b6074]"
                                >
                                    {{ item.answer }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FINAL CTA -->
            <section class="bg-white py-16 lg:py-24">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div
                        class="relative overflow-hidden rounded-2xl bg-[#0b2545] px-8 py-14 text-white sm:px-10 lg:px-16 lg:py-16"
                    >
                        <DecorShape
                            variant="dots"
                            color="#7bc043"
                            class="mk-float pointer-events-none absolute top-6 right-8 h-24 w-24 opacity-30"
                        />
                        <DecorShape
                            variant="rings"
                            color="#7bc043"
                            class="mk-spin-slow pointer-events-none absolute -bottom-16 -left-16 h-56 w-56 opacity-15"
                        />
                        <div
                            class="relative flex flex-col items-start gap-10 lg:flex-row lg:items-center lg:justify-between lg:gap-16"
                        >
                            <div class="max-w-xl">
                                <h2
                                    class="text-3xl leading-tight font-black tracking-tight md:text-4xl"
                                >
                                    Build your offshore team today.
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Schedule a consultation to plan a full-time
                                    or part-time arrangement that fits your
                                    workload, and discover how you can reduce
                                    costs while scaling your operations.
                                </p>
                            </div>
                            <div
                                class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row lg:shrink-0"
                            >
                                <Link
                                    :href="contact.url()"
                                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#69a935]"
                                >
                                    Book a Free Consultation
                                    <ArrowRight
                                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                                    />
                                </Link>
                                <Link
                                    :href="contact.url()"
                                    class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-white/10"
                                >
                                    Get Started
                                    <ArrowRight class="h-4 w-4" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

<style scoped>
.ticker {
    animation: ticker-scroll 38s linear infinite;
}

.ticker-track {
    flex-shrink: 0;
}

@keyframes ticker-scroll {
    from {
        transform: translateX(0);
    }
    to {
        transform: translateX(-50%);
    }
}

.brands-marquee {
    animation: ticker-scroll var(--brands-duration, 42s) linear infinite;
}

.brands-track {
    flex-shrink: 0;
}

.brands-viewport:hover .brands-marquee {
    animation-play-state: paused;
}

.brands-viewport {
    mask-image: linear-gradient(
        to right,
        transparent,
        #000 10%,
        #000 90%,
        transparent
    );
}

.testimonial-track,
.logo-slide-track {
    scrollbar-width: none;
}

.testimonial-track::-webkit-scrollbar,
.logo-slide-track::-webkit-scrollbar {
    display: none;
}

.stats-marquee {
    animation: ticker-scroll 22s linear infinite;
}

.stats-track {
    flex-shrink: 0;
}

.stagger-grid .stagger-item {
    opacity: 0;
    transform: translateY(20px);
    transition:
        opacity 600ms cubic-bezier(0.2, 0.8, 0.2, 1),
        transform 600ms cubic-bezier(0.2, 0.8, 0.2, 1);
    transition-delay: var(--stagger-delay, 0ms);
}

.stagger-grid.is-visible .stagger-item {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    /* Marquees keep moving but slow way down — gentle ambient motion */
    .ticker {
        animation-duration: 95s;
    }
    .brands-marquee {
        animation-duration: calc(var(--brands-duration, 42s) * 2.5);
    }
    .stats-marquee {
        animation-duration: 60s;
    }
    /* Stagger items fade in (opacity only); no slide */
    .stagger-grid .stagger-item {
        transform: none !important;
        transition: opacity 600ms cubic-bezier(0.2, 0.8, 0.2, 1) !important;
        transition-delay: var(--stagger-delay, 0ms);
    }
    .stagger-grid.is-visible .stagger-item {
        transform: none !important;
    }
}
</style>

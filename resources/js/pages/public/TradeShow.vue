<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    Check,
    ExternalLink,
    Gift,
    MapPin,
    Phone,
    Store,
} from 'lucide-vue-next';
import { computed } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import TradeShowForm from '@/components/marketing/TradeShowForm.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import type { Choice } from '@/lib/forms';
import { contact, security } from '@/routes';

type Show = {
    name: string;
    short_name: string;
    website: string;
    city: string;
    /** Null until confirmed; the page leaves out whatever is not. */
    venue: string | null;
    booth: string | null;
    dates: string;
    offer: { heading: string; text: string } | null;
    hero: { eyebrow: string; headline: string; text: string };
    points: string[];
    roles: {
        heading: string;
        items: { title: string; text: string; href: string | null }[];
    };
    systems: { heading: string; items: string[]; disclaimer: string };
    form: { heading: string; text: string; submit: string };
};

const props = defineProps<{
    show: Show;
    /** Where the show stands today, which decides how the page talks. */
    phase: 'upcoming' | 'live' | 'past';
    meetingOptions: Choice[];
}>();

const where = computed(() =>
    [props.show.venue, props.show.city].filter(Boolean).join(', '),
);

const primaryCta = computed(() =>
    props.phase === 'past' ? 'Book a Call' : 'Book Time at the Show',
);

const roleTitles = computed(() =>
    props.show.roles.items.map((role) => role.title),
);
</script>

<template>
    <MarketingLayout
        :title="`Meet CorePathBPO at ${show.short_name} | ${show.name}`"
        :description="show.hero.text"
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section class="relative overflow-hidden bg-[#0b2545]">
                <div
                    class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#7bc043]/40 to-transparent"
                    aria-hidden="true"
                ></div>
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-12 right-1/4 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-12 bottom-12 hidden h-28 w-28 opacity-25 sm:block lg:right-32"
                />

                <div
                    class="relative mx-auto flex w-full max-w-7xl flex-col items-center px-5 pt-36 pb-16 text-center text-white lg:px-8 lg:pt-44 lg:pb-24"
                >
                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        {{ show.hero.eyebrow }} · {{ show.short_name }}
                    </p>
                    <h1
                        class="mt-4 max-w-4xl text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        {{ show.hero.headline }}
                    </h1>
                    <p
                        class="mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        {{ show.hero.text }}
                    </p>

                    <!-- Where and when, with the booth once it is known. -->
                    <ul
                        class="mt-7 flex flex-wrap justify-center gap-2.5 text-sm font-bold text-white/90"
                    >
                        <li
                            class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2"
                        >
                            <CalendarDays class="h-4 w-4 text-[#7bc043]" />
                            {{ show.dates }}
                        </li>
                        <li
                            class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2"
                        >
                            <MapPin class="h-4 w-4 text-[#7bc043]" />
                            {{ where }}
                        </li>
                        <li
                            v-if="show.booth && phase !== 'past'"
                            class="inline-flex items-center gap-2 rounded-full bg-[#7bc043] px-4 py-2 text-white"
                        >
                            <Store class="h-4 w-4" />
                            Booth {{ show.booth }}
                        </li>
                    </ul>

                    <div
                        class="mt-8 flex w-full flex-col items-stretch gap-3 sm:w-auto sm:flex-row sm:items-center"
                    >
                        <a
                            href="#meet"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                        >
                            {{ primaryCta }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </a>
                        <a
                            href="#roles"
                            class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 bg-white/5 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/15"
                        >
                            See the Roles
                        </a>
                    </div>

                    <ul
                        class="mt-10 grid w-fit max-w-full gap-y-3 text-left text-sm text-white/85 sm:flex sm:max-w-4xl sm:flex-wrap sm:justify-center sm:gap-x-8"
                    >
                        <li
                            v-for="point in show.points"
                            :key="point"
                            class="flex items-start gap-2.5"
                        >
                            <span
                                class="mt-px grid h-5 w-5 shrink-0 place-items-center rounded-full bg-[#7bc043]/20 text-[#7bc043]"
                            >
                                <Check class="h-3 w-3" />
                            </span>
                            {{ point }}
                        </li>
                    </ul>
                </div>
            </section>

            <!-- SHOW OFFER, only once there is one -->
            <section
                v-if="show.offer"
                class="border-b border-[#eceee6] bg-[#f7fbf3] py-10"
            >
                <div
                    class="mx-auto flex max-w-7xl flex-col gap-5 px-5 sm:flex-row sm:items-center lg:px-8"
                >
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-[#7bc043] text-white"
                    >
                        <Gift class="h-6 w-6" />
                    </span>
                    <div class="flex-1">
                        <p
                            class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            {{ show.short_name }} offer
                        </p>
                        <h2
                            class="mt-1 text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
                        >
                            {{ show.offer.heading }}
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-[#4b6074]">
                            {{ show.offer.text }}
                        </p>
                    </div>
                    <a
                        href="#meet"
                        class="inline-flex items-center justify-center gap-2 rounded-md bg-[#0b2545] px-5 py-3 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#13365f]"
                    >
                        Claim it
                        <ArrowRight class="h-4 w-4" />
                    </a>
                </div>
            </section>

            <!-- ROLES -->
            <section id="roles" class="scroll-mt-24 bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ show.roles.heading }}
                    </h2>
                    <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        <component
                            :is="role.href ? Link : 'article'"
                            v-for="role in show.roles.items"
                            :key="role.title"
                            :href="role.href ?? undefined"
                            :class="[
                                'flex flex-col rounded-xl border border-[#eceee6] bg-white p-7',
                                role.href
                                    ? 'group transition hover:-translate-y-0.5 hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5'
                                    : '',
                            ]"
                        >
                            <h3 class="text-base font-black text-[#0b2545]">
                                {{ role.title }}
                            </h3>
                            <p
                                class="mt-2 flex-1 text-sm leading-6 text-[#4b6074]"
                            >
                                {{ role.text }}
                            </p>
                            <span
                                v-if="role.href"
                                class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7bc043]"
                            >
                                Learn more
                                <ArrowRight
                                    class="h-4 w-4 transition group-hover:translate-x-0.5"
                                />
                            </span>
                        </component>
                    </div>
                </div>
            </section>

            <!-- SYSTEMS -->
            <section class="bg-[#f5f7f9] py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <h2
                        class="max-w-3xl text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        {{ show.systems.heading }}
                    </h2>
                    <div class="mt-8 flex flex-wrap gap-2.5">
                        <span
                            v-for="system in show.systems.items"
                            :key="system"
                            class="rounded-full border border-[#dfe4e9] bg-white px-4 py-2 text-sm font-bold text-[#2b415b]"
                        >
                            {{ system }}
                        </span>
                    </div>
                    <p class="mt-6 max-w-3xl text-xs leading-6 text-[#7d8a9a]">
                        {{ show.systems.disclaimer }}
                    </p>
                </div>
            </section>

            <!-- BOOK A MEETING -->
            <section id="meet" class="scroll-mt-24 bg-white py-16 lg:py-20">
                <div class="mx-auto max-w-4xl px-5 lg:px-8">
                    <TradeShowForm
                        :heading="show.form.heading"
                        :text="show.form.text"
                        :submit-label="show.form.submit"
                        :meeting-options="meetingOptions"
                        :roles="roleTitles"
                    />
                </div>
            </section>

            <!-- MORE -->
            <section class="border-t border-[#eceee6] bg-white py-14 lg:py-16">
                <div
                    class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-6 gap-y-2 px-5 text-center text-sm font-bold lg:px-8"
                >
                    <a
                        href="tel:+12815457685"
                        class="inline-flex items-center gap-2 text-[#0b2545] transition hover:text-[#7bc043]"
                    >
                        <Phone class="h-4 w-4 text-[#7bc043]" />
                        +1 (281) 545-7685
                    </a>
                    <Link
                        href="/services/construction-offshore-staffing"
                        class="text-[#7bc043] transition hover:text-[#69a935]"
                    >
                        Construction staffing
                    </Link>
                    <Link
                        :href="security.url()"
                        class="text-[#7bc043] transition hover:text-[#69a935]"
                    >
                        Security &amp; compliance
                    </Link>
                    <Link
                        :href="contact.url()"
                        class="text-[#7bc043] transition hover:text-[#69a935]"
                    >
                        Contact us
                    </Link>
                    <a
                        :href="show.website"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 text-[#7d8a9a] transition hover:text-[#0b2545]"
                    >
                        About {{ show.short_name }}
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

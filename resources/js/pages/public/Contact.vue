<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    ChevronRight,
    Clock,
    Mail,
    MapPin,
    Phone,
    Send,
} from 'lucide-vue-next';
import { store as storeContactRequest } from '@/actions/App/Http/Controllers/ContactRequestController';
import InputError from '@/components/InputError.vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import TypewriterText from '@/components/marketing/TypewriterText.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { contact, home } from '@/routes';

const rotatingTopics = ['consultation', 'pricing', 'a quote', 'staffing'];

const form = useForm({
    name: '',
    email: '',
    phone: '',
    company: '',
    position_wanted: '',
    message: '',
});

const submitForm = () => {
    form.submit(storeContactRequest(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const contactInfo = [
    {
        icon: Mail,
        label: 'Email',
        value: 'john@corepathbpo.com',
        href: 'mailto:john@corepathbpo.com',
    },
    {
        icon: Phone,
        label: 'Phone',
        value: '+1 (281) 545-7685',
        href: 'tel:+12815457685',
    },
    {
        icon: MapPin,
        label: 'Office',
        value: '2/F Pormento Bldg, Fag St, Poblacion II, 7207 Oroquieta City, Philippines',
        href: 'https://maps.google.com/maps?q=Pormento+Bldg+Poblacion+II+Oroquieta+City+Philippines',
    },
    {
        icon: Clock,
        label: 'Hours',
        value: 'Aligned to U.S. business hours · Monday – Friday',
        href: null,
    },
];

const heroPhoto = '/contact-us.jpg';

const mapSrc =
    'https://maps.google.com/maps?q=Pormento+Bldg+Poblacion+II+Oroquieta+City+Philippines&t=&z=16&ie=UTF8&iwloc=&output=embed';
</script>

<template>
    <MarketingLayout
        title="Contact | CorePathBPO"
        description="Get in touch with CorePathBPO. Schedule a consultation and discover how a dedicated offshore team can reduce your cost while scaling your operations."
        transparent-header
    >
        <main class="bg-white">
            <!-- HERO -->
            <section
                class="relative flex min-h-[50vh] items-end overflow-hidden bg-[#0b2545] bg-cover bg-no-repeat"
                :style="{
                    backgroundImage: `url(${heroPhoto})`,
                    backgroundPosition: '100% 60%',
                }"
            >
                <div
                    class="absolute inset-0 bg-gradient-to-r from-[#0b2545] via-[#0b2545]/85 via-55% to-[#0b2545]/40"
                    aria-hidden="true"
                ></div>
                <div
                    class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#7bc043]/40 to-transparent"
                    aria-hidden="true"
                ></div>
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-28 right-12 h-32 w-32 opacity-25 lg:right-32"
                />
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute right-1/4 -bottom-20 h-72 w-72 opacity-15"
                />

                <div
                    class="relative mx-auto w-full max-w-7xl px-5 pt-36 pb-16 text-white lg:px-8 lg:pt-44 lg:pb-24"
                >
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
                        <span class="text-white">Contact</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        Get in touch about
                        <span class="text-[#7bc043]">
                            <TypewriterText :words="rotatingTopics" />
                        </span>
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        Tell us what you're scaling. We'll map out an offshore
                        team that fits your business — no pressure, no pitch.
                    </p>
                </div>
            </section>

            <!-- CONTACT INFO CARDS -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-20">
                <DecorShape
                    variant="plus"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute top-10 right-8 h-24 w-24 opacity-25"
                />
                <DecorShape
                    variant="dots"
                    color="#0b2545"
                    class="mk-float-alt pointer-events-none absolute bottom-12 left-6 h-24 w-24 opacity-15"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <component
                            :is="item.href ? 'a' : 'div'"
                            v-for="item in contactInfo"
                            :key="item.label"
                            :href="item.href ?? undefined"
                            :target="
                                item.href && item.href.startsWith('http')
                                    ? '_blank'
                                    : undefined
                            "
                            :rel="
                                item.href && item.href.startsWith('http')
                                    ? 'noopener noreferrer'
                                    : undefined
                            "
                            :class="[
                                'group rounded-xl border border-[#eceee6] bg-white p-6 transition',
                                item.href
                                    ? 'hover:-translate-y-0.5 hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5'
                                    : '',
                            ]"
                        >
                            <div
                                class="grid h-11 w-11 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043] transition group-hover:bg-[#7bc043] group-hover:text-white"
                            >
                                <component :is="item.icon" class="h-5 w-5" />
                            </div>
                            <p
                                class="mt-5 text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                            >
                                {{ item.label }}
                            </p>
                            <p
                                class="mt-2 text-sm leading-6 font-bold text-[#0b2545]"
                            >
                                {{ item.value }}
                            </p>
                        </component>
                    </div>
                </div>
            </section>

            <!-- FORM + MAP -->
            <section
                class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
            >
                <DecorShape
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-16 -right-16 h-72 w-72 opacity-15"
                />
                <DecorShape
                    variant="blob"
                    color="#7bc043"
                    class="mk-pulse-soft pointer-events-none absolute -bottom-24 -left-12 h-64 w-64 opacity-10"
                />
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-6 lg:grid-cols-2 lg:gap-8">
                        <!-- FORM -->
                        <div
                            class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-10"
                        >
                            <h2
                                class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                Request a call back.
                            </h2>
                            <p class="mt-3 text-sm leading-6 text-[#4b6074]">
                                Fill out the form and our team will reach out
                                within one business day.
                            </p>

                            <form
                                class="mt-8 space-y-5"
                                @submit.prevent="submitForm"
                                novalidate
                            >
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label
                                            for="name"
                                            class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                        >
                                            Full Name
                                        </label>
                                        <input
                                            id="name"
                                            v-model="form.name"
                                            type="text"
                                            autocomplete="name"
                                            required
                                            placeholder="Jane Doe"
                                            class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                        />
                                        <InputError
                                            class="mt-2"
                                            :message="form.errors.name"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="email"
                                            class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                        >
                                            Email
                                        </label>
                                        <input
                                            id="email"
                                            v-model="form.email"
                                            type="email"
                                            autocomplete="email"
                                            required
                                            placeholder="jane@company.com"
                                            class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                        />
                                        <InputError
                                            class="mt-2"
                                            :message="form.errors.email"
                                        />
                                    </div>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label
                                            for="phone"
                                            class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                        >
                                            Phone
                                        </label>
                                        <input
                                            id="phone"
                                            v-model="form.phone"
                                            type="tel"
                                            autocomplete="tel"
                                            placeholder="+1 (555) 123-4567"
                                            class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                        />
                                        <InputError
                                            class="mt-2"
                                            :message="form.errors.phone"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="company"
                                            class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                        >
                                            Company
                                        </label>
                                        <input
                                            id="company"
                                            v-model="form.company"
                                            type="text"
                                            autocomplete="organization"
                                            placeholder="Company name"
                                            class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                        />
                                        <InputError
                                            class="mt-2"
                                            :message="form.errors.company"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="position-wanted"
                                        class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                    >
                                        Position wanted?
                                    </label>
                                    <input
                                        id="position-wanted"
                                        v-model="form.position_wanted"
                                        type="text"
                                        autocomplete="off"
                                        placeholder="Customer support, virtual assistant, sales, etc."
                                        class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.position_wanted"
                                    />
                                </div>

                                <div>
                                    <label
                                        for="message"
                                        class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                    >
                                        How can we help?
                                    </label>
                                    <textarea
                                        id="message"
                                        v-model="form.message"
                                        rows="5"
                                        required
                                        placeholder="Tell us about the roles you're looking to fill, team size, or questions you have."
                                        class="mt-2 block w-full resize-none rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.message"
                                    />
                                </div>

                                <div
                                    v-if="form.recentlySuccessful"
                                    class="rounded-lg border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-3 text-sm font-bold text-[#0b2545]"
                                >
                                    Thanks. Your request has been sent, and our
                                    team will reach out within one business day.
                                </div>

                                <div
                                    class="flex flex-col items-start gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <p class="text-xs text-[#7d8a9a]">
                                        We respect your privacy. No spam — ever.
                                    </p>
                                    <button
                                        type="submit"
                                        :disabled="form.processing"
                                        class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {{
                                            form.processing
                                                ? 'Sending…'
                                                : 'Send Message'
                                        }}
                                        <Send
                                            class="h-4 w-4 transition group-hover:translate-x-0.5"
                                        />
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- MAP + ADDRESS -->
                        <div class="flex flex-col gap-6">
                            <div
                                class="overflow-hidden rounded-2xl border border-[#eceee6] bg-white"
                            >
                                <iframe
                                    :src="mapSrc"
                                    title="CorePathBPO office location in Oroquieta City, Philippines"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    class="block h-[420px] w-full lg:h-[460px]"
                                />
                            </div>

                            <div
                                class="rounded-2xl border border-[#eceee6] bg-white p-6"
                            >
                                <div class="flex items-start gap-4">
                                    <div
                                        class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-[#edf7e8] text-[#7bc043]"
                                    >
                                        <MapPin class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <p
                                            class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                        >
                                            Visit our office
                                        </p>
                                        <p
                                            class="mt-1.5 text-base font-black text-[#0b2545]"
                                        >
                                            CorePathBPO.com Corp
                                        </p>
                                        <address
                                            class="mt-1 text-sm leading-6 text-[#4b6074] not-italic"
                                        >
                                            2/F Pormento Bldg, Fag St,<br />
                                            Poblacion II, 7207 Oroquieta
                                            City,<br />
                                            Philippines
                                        </address>
                                        <a
                                            href="https://maps.google.com/maps?q=Pormento+Bldg+Poblacion+II+Oroquieta+City+Philippines"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7bc043] transition hover:text-[#69a935]"
                                        >
                                            Get directions
                                            <ArrowRight class="h-4 w-4" />
                                        </a>
                                    </div>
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
                                    Prefer to skip the form?
                                </h2>
                                <p
                                    class="mt-4 text-base leading-7 text-white/75"
                                >
                                    Book a free consultation on your schedule
                                    and we'll walk through the roles, team
                                    model, and pricing.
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
                                <a
                                    href="tel:+12815457685"
                                    class="inline-flex items-center justify-center gap-2 rounded-md border border-white/30 px-6 py-3.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-white/10"
                                >
                                    <Phone class="h-4 w-4 text-[#7bc043]" />
                                    +1 (281) 545-7685
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

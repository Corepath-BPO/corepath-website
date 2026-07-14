<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronRight, MapPin } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { home } from '@/routes';
import * as careers from '@/routes/careers';

const props = defineProps<{
    job: {
        title: string;
        slug: string;
        location: string | null;
        employment_type: string;
        department_name: string | null;
        description: string;
        banner_path: string | null;
    };
}>();

const heroPhoto = '/hero-bg.jpg';

const form = useForm<{
    full_name: string;
    email: string;
    phone: string;
    linkedin_url: string;
    portfolio_url: string;
    expected_salary: string;
    available_from: string;
    resume: File | null;
    website: string;
}>({
    full_name: '',
    email: '',
    phone: '',
    linkedin_url: '',
    portfolio_url: '',
    expected_salary: '',
    available_from: '',
    resume: null,
    website: '',
});

const onResume = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.resume = target.files?.[0] ?? null;
};

const submit = () => {
    form.post(careers.apply(props.job.slug).url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <MarketingLayout
        :title="`${job.title} | CorePathBPO`"
        :description="`Apply for the ${job.title} role at CorePathBPO.`"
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
                    variant="rings"
                    color="#7bc043"
                    class="mk-spin-slow pointer-events-none absolute -top-10 -right-12 h-72 w-72 opacity-20"
                />
                <DecorShape
                    variant="dots"
                    color="#7bc043"
                    class="mk-float pointer-events-none absolute right-24 bottom-10 h-32 w-32 opacity-30 lg:right-44"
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
                        <Link
                            :href="careers.index.url()"
                            class="transition hover:text-white"
                        >
                            Careers
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-white">{{ job.title }}</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        {{ job.title }}
                    </h1>
                    <p
                        class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-base leading-7 text-white/75 md:text-lg"
                    >
                        <span v-if="job.department_name">
                            {{ job.department_name }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <MapPin class="h-4 w-4 text-[#7bc043]" />
                            {{ job.location ?? 'Flexible' }}
                        </span>
                        <span>{{ job.employment_type }}</span>
                    </p>
                </div>
            </section>

            <!-- JOB DETAILS + APPLY -->
            <section class="relative overflow-x-clip bg-white py-16 lg:py-24">
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="grid gap-10 lg:grid-cols-12 lg:gap-14">
                        <!-- LEFT: work details -->
                        <div class="lg:col-span-7">
                            <img
                                v-if="job.banner_path"
                                :src="job.banner_path"
                                :alt="job.title"
                                class="mb-8 w-full rounded-xl object-cover"
                            />

                            <!-- Body HTML is sanitized server-side before storage. -->
                            <div
                                class="rich-text max-w-none"
                                v-html="job.description"
                            ></div>
                        </div>

                        <!-- RIGHT: apply form -->
                        <div class="lg:col-span-5">
                            <div
                                class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:sticky lg:top-28 lg:p-8"
                            >
                                <h2
                                    class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                                >
                                    Apply for this role
                                </h2>

                                <form
                                    class="mt-8 space-y-5"
                                    @submit.prevent="submit"
                                    novalidate
                                >
                                    <div
                                        aria-hidden="true"
                                        class="pointer-events-none absolute -left-[9999px] h-0 w-0 overflow-hidden"
                                    >
                                        <label for="website">
                                            Do not fill this field
                                        </label>
                                        <input
                                            id="website"
                                            v-model="form.website"
                                            type="text"
                                            tabindex="-1"
                                            autocomplete="off"
                                        />
                                    </div>

                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div>
                                            <label
                                                for="full_name"
                                                class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                            >
                                                Full name
                                            </label>
                                            <input
                                                id="full_name"
                                                v-model="form.full_name"
                                                type="text"
                                                autocomplete="name"
                                                required
                                                placeholder="Jane Doe"
                                                class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                            />
                                            <InputError
                                                class="mt-2"
                                                :message="form.errors.full_name"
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
                                                required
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
                                                for="expected_salary"
                                                class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                            >
                                                Expected salary
                                            </label>
                                            <input
                                                id="expected_salary"
                                                v-model="form.expected_salary"
                                                type="text"
                                                autocomplete="off"
                                                placeholder="e.g. $800/mo"
                                                class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                            />
                                            <InputError
                                                class="mt-2"
                                                :message="
                                                    form.errors.expected_salary
                                                "
                                            />
                                        </div>
                                    </div>

                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div>
                                            <label
                                                for="linkedin_url"
                                                class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                            >
                                                LinkedIn URL
                                            </label>
                                            <input
                                                id="linkedin_url"
                                                v-model="form.linkedin_url"
                                                type="url"
                                                autocomplete="off"
                                                placeholder="https://linkedin.com/in/…"
                                                class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                            />
                                            <InputError
                                                class="mt-2"
                                                :message="
                                                    form.errors.linkedin_url
                                                "
                                            />
                                        </div>
                                        <div>
                                            <label
                                                for="portfolio_url"
                                                class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                            >
                                                Portfolio URL
                                            </label>
                                            <input
                                                id="portfolio_url"
                                                v-model="form.portfolio_url"
                                                type="url"
                                                autocomplete="off"
                                                placeholder="https://…"
                                                class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                            />
                                            <InputError
                                                class="mt-2"
                                                :message="
                                                    form.errors.portfolio_url
                                                "
                                            />
                                        </div>
                                    </div>

                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div>
                                            <label
                                                for="available_from"
                                                class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                            >
                                                Available from
                                            </label>
                                            <input
                                                id="available_from"
                                                v-model="form.available_from"
                                                type="date"
                                                autocomplete="off"
                                                class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                            />
                                            <InputError
                                                class="mt-2"
                                                :message="
                                                    form.errors.available_from
                                                "
                                            />
                                        </div>
                                        <div>
                                            <label
                                                for="resume"
                                                class="block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
                                            >
                                                Resume (PDF)
                                            </label>
                                            <input
                                                id="resume"
                                                type="file"
                                                accept="application/pdf"
                                                required
                                                class="mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] file:mr-3 file:rounded-md file:border-0 file:bg-[#0b2545] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-[#0b2545]/90"
                                                @change="onResume"
                                            />
                                            <InputError
                                                class="mt-2"
                                                :message="form.errors.resume"
                                            />
                                        </div>
                                    </div>

                                    <div
                                        v-if="form.recentlySuccessful"
                                        class="rounded-lg border border-[#7bc043]/30 bg-[#edf7e8] px-4 py-3 text-sm font-bold text-[#0b2545]"
                                    >
                                        Thanks for applying. Our team will
                                        review your application and reach out if
                                        there's a fit.
                                    </div>

                                    <div class="pt-2">
                                        <button
                                            type="submit"
                                            :disabled="form.processing"
                                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            {{
                                                form.processing
                                                    ? 'Submitting…'
                                                    : 'Submit application'
                                            }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

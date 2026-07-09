<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronRight, MapPin } from 'lucide-vue-next';
import DecorShape from '@/components/marketing/DecorShape.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
}>({
    full_name: '',
    email: '',
    phone: '',
    linkedin_url: '',
    portfolio_url: '',
    expected_salary: '',
    available_from: '',
    resume: null,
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

            <!-- JOB DETAILS -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-24">
                <div class="relative mx-auto max-w-3xl px-5 lg:px-8">
                    <img
                        v-if="job.banner_path"
                        :src="job.banner_path"
                        :alt="job.title"
                        class="mb-8 w-full rounded-xl object-cover"
                    />

                    <!-- Body HTML is sanitized server-side before storage. -->
                    <div
                        class="prose prose-sm max-w-none"
                        v-html="job.description"
                    ></div>

                    <div
                        class="mt-12 rounded-xl border border-[#eceee6] bg-white p-6"
                    >
                        <h2 class="text-lg font-bold text-[#0b2545]">
                            Apply for this role
                        </h2>
                        <form
                            class="mt-5 grid gap-4 sm:grid-cols-2"
                            @submit.prevent="submit"
                        >
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="full_name"
                                >
                                    Full name
                                </label>
                                <Input
                                    id="full_name"
                                    v-model="form.full_name"
                                    class="mt-2"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.full_name"
                                />
                            </div>
                            <div>
                                <label class="text-sm font-medium" for="email">
                                    Email
                                </label>
                                <Input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    class="mt-2"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.email"
                                />
                            </div>
                            <div>
                                <label class="text-sm font-medium" for="phone">
                                    Phone
                                </label>
                                <Input
                                    id="phone"
                                    v-model="form.phone"
                                    class="mt-2"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.phone"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="expected_salary"
                                >
                                    Expected salary
                                </label>
                                <Input
                                    id="expected_salary"
                                    v-model="form.expected_salary"
                                    class="mt-2"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.expected_salary"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="linkedin_url"
                                >
                                    LinkedIn URL
                                </label>
                                <Input
                                    id="linkedin_url"
                                    v-model="form.linkedin_url"
                                    type="url"
                                    class="mt-2"
                                    placeholder="https://"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.linkedin_url"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="portfolio_url"
                                >
                                    Portfolio URL
                                </label>
                                <Input
                                    id="portfolio_url"
                                    v-model="form.portfolio_url"
                                    type="url"
                                    class="mt-2"
                                    placeholder="https://"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.portfolio_url"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="available_from"
                                >
                                    Available from
                                </label>
                                <Input
                                    id="available_from"
                                    v-model="form.available_from"
                                    type="date"
                                    class="mt-2"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.available_from"
                                />
                            </div>
                            <div>
                                <label class="text-sm font-medium" for="resume">
                                    Resume (PDF)
                                </label>
                                <input
                                    id="resume"
                                    type="file"
                                    accept="application/pdf"
                                    class="mt-2 block w-full text-sm"
                                    @change="onResume"
                                />
                                <InputError
                                    class="mt-1"
                                    :message="form.errors.resume"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                >
                                    {{
                                        form.processing
                                            ? 'Submitting…'
                                            : 'Submit application'
                                    }}
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

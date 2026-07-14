<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Briefcase,
    ChevronRight,
    MapPin,
    Search,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import TypewriterText from '@/components/marketing/TypewriterText.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { home } from '@/routes';
import * as careers from '@/routes/careers';

type Job = {
    title: string;
    slug: string;
    location: string | null;
    employment_type: string;
    department_name: string | null;
    banner_path: string | null;
};

const props = defineProps<{
    jobs: Job[];
}>();

const rotatingRoles = ['support', 'operations', 'sales', 'admin'];

const heroPhoto = '/hero-bg.jpg';

const search = ref('');
const department = ref('');
const employmentType = ref('');
const location = ref('');

const locationOf = (job: Job): string => job.location ?? 'Flexible';

const uniqueSorted = (values: (string | null)[]): string[] =>
    [...new Set(values.filter((value): value is string => !!value))].sort(
        (a, b) => a.localeCompare(b),
    );

const departments = computed(() =>
    uniqueSorted(props.jobs.map((job) => job.department_name)),
);
const employmentTypes = computed(() =>
    uniqueSorted(props.jobs.map((job) => job.employment_type)),
);
const locations = computed(() =>
    uniqueSorted(props.jobs.map((job) => locationOf(job))),
);

const filteredJobs = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.jobs.filter((job) => {
        const matchesTerm =
            term === '' || job.title.toLowerCase().includes(term);
        const matchesDepartment =
            department.value === '' || job.department_name === department.value;
        const matchesType =
            employmentType.value === '' ||
            job.employment_type === employmentType.value;
        const matchesLocation =
            location.value === '' || locationOf(job) === location.value;

        return (
            matchesTerm && matchesDepartment && matchesType && matchesLocation
        );
    });
});

const hasActiveFilters = computed(
    () =>
        search.value !== '' ||
        department.value !== '' ||
        employmentType.value !== '' ||
        location.value !== '',
);

const resetFilters = (): void => {
    search.value = '';
    department.value = '';
    employmentType.value = '';
    location.value = '';
};

const selectClass =
    'w-full appearance-none rounded-lg border border-[#eceee6] bg-white px-4 py-2.5 text-sm font-medium text-[#0b2545] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none';
</script>

<template>
    <MarketingLayout
        title="Careers | CorePathBPO"
        description="Explore open roles at CorePathBPO and apply to join our offshore team."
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
                        <span class="text-white">Careers</span>
                    </nav>
                    <h1
                        class="mt-6 text-4xl leading-[1.05] font-black tracking-tight md:text-5xl lg:text-6xl"
                    >
                        Build your career in
                        <span class="text-[#7bc043]">
                            <TypewriterText :words="rotatingRoles" />
                        </span>
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-7 text-white/75 md:text-lg md:leading-8"
                    >
                        Explore our open roles and apply in minutes to join a
                        dedicated offshore team supported by enterprise-grade
                        infrastructure.
                    </p>
                </div>
            </section>

            <!-- OPEN ROLES -->
            <section class="relative overflow-hidden bg-white py-16 lg:py-24">
                <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                    <!-- Empty: no postings at all -->
                    <div
                        v-if="jobs.length === 0"
                        class="rounded-xl border border-dashed border-[#eceee6] p-12 text-center text-[#4b6074]"
                    >
                        <Briefcase class="mx-auto h-6 w-6 text-[#7bc043]" />
                        <p class="mt-3 text-sm">
                            No open positions right now. Please check back soon.
                        </p>
                    </div>

                    <template v-else>
                        <!-- FILTER BAR -->
                        <div
                            class="rounded-2xl border border-[#eceee6] bg-[#f8faf6] p-4 lg:p-5"
                        >
                            <div
                                class="grid gap-3 md:grid-cols-2 lg:grid-cols-4"
                            >
                                <div class="relative lg:col-span-1">
                                    <Search
                                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#a5b0bd]"
                                    />
                                    <input
                                        v-model="search"
                                        type="search"
                                        placeholder="Search roles…"
                                        aria-label="Search roles"
                                        class="w-full rounded-lg border border-[#eceee6] bg-white py-2.5 pr-4 pl-9 text-sm font-medium text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none"
                                    />
                                </div>

                                <select
                                    v-if="departments.length > 1"
                                    v-model="department"
                                    aria-label="Filter by department"
                                    :class="selectClass"
                                >
                                    <option value="">All departments</option>
                                    <option
                                        v-for="name in departments"
                                        :key="name"
                                        :value="name"
                                    >
                                        {{ name }}
                                    </option>
                                </select>

                                <select
                                    v-if="employmentTypes.length > 1"
                                    v-model="employmentType"
                                    aria-label="Filter by employment type"
                                    :class="selectClass"
                                >
                                    <option value="">All types</option>
                                    <option
                                        v-for="type in employmentTypes"
                                        :key="type"
                                        :value="type"
                                    >
                                        {{ type }}
                                    </option>
                                </select>

                                <select
                                    v-if="locations.length > 1"
                                    v-model="location"
                                    aria-label="Filter by location"
                                    :class="selectClass"
                                >
                                    <option value="">All locations</option>
                                    <option
                                        v-for="place in locations"
                                        :key="place"
                                        :value="place"
                                    >
                                        {{ place }}
                                    </option>
                                </select>
                            </div>

                            <div
                                class="mt-3 flex items-center justify-between gap-4"
                            >
                                <p class="text-xs font-medium text-[#7d8a9a]">
                                    {{ filteredJobs.length }}
                                    {{
                                        filteredJobs.length === 1
                                            ? 'role'
                                            : 'roles'
                                    }}
                                </p>
                                <button
                                    v-if="hasActiveFilters"
                                    type="button"
                                    class="inline-flex items-center gap-1 text-xs font-bold tracking-wide text-[#4b6074] uppercase transition hover:text-[#7bc043]"
                                    @click="resetFilters"
                                >
                                    <X class="h-3.5 w-3.5" />
                                    Clear filters
                                </button>
                            </div>
                        </div>

                        <!-- CARD GRID -->
                        <div
                            v-if="filteredJobs.length > 0"
                            class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <Link
                                v-for="job in filteredJobs"
                                :key="job.slug"
                                :href="careers.show(job.slug).url"
                                class="group flex flex-col overflow-hidden rounded-2xl border border-[#eceee6] bg-white transition hover:-translate-y-1 hover:border-[#7bc043] hover:shadow-xl hover:shadow-[#0b2545]/5"
                            >
                                <!-- Banner / placeholder -->
                                <div
                                    class="relative h-36 overflow-hidden bg-[#0b2545]"
                                >
                                    <img
                                        v-if="job.banner_path"
                                        :src="job.banner_path"
                                        :alt="job.title"
                                        class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[#0b2545] to-[#16375f]"
                                        aria-hidden="true"
                                    >
                                        <Briefcase
                                            class="h-9 w-9 text-[#7bc043]/70"
                                        />
                                    </div>
                                    <span
                                        class="absolute top-3 left-3 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold tracking-wide text-[#0b2545] uppercase"
                                    >
                                        {{ job.employment_type }}
                                    </span>
                                </div>

                                <!-- Body -->
                                <div class="flex flex-1 flex-col p-6">
                                    <p
                                        v-if="job.department_name"
                                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                                    >
                                        {{ job.department_name }}
                                    </p>
                                    <h2
                                        class="mt-1 text-lg font-black tracking-tight text-[#0b2545] group-hover:text-[#7bc043]"
                                    >
                                        {{ job.title }}
                                    </h2>
                                    <div
                                        class="mt-2 flex items-center gap-1 text-xs text-[#4b6074]"
                                    >
                                        <MapPin class="h-3.5 w-3.5" />
                                        {{ job.location ?? 'Flexible' }}
                                    </div>

                                    <div
                                        class="mt-6 flex items-center gap-1 text-sm font-bold text-[#0b2545] group-hover:text-[#7bc043]"
                                    >
                                        View role
                                        <ArrowRight
                                            class="h-4 w-4 transition group-hover:translate-x-1"
                                        />
                                    </div>
                                </div>
                            </Link>
                        </div>

                        <!-- Empty: filters exclude everything -->
                        <div
                            v-else
                            class="mt-8 rounded-xl border border-dashed border-[#eceee6] p-12 text-center text-[#4b6074]"
                        >
                            <Search class="mx-auto h-6 w-6 text-[#7bc043]" />
                            <p class="mt-3 text-sm">
                                No roles match your filters.
                            </p>
                            <button
                                type="button"
                                class="mt-4 inline-flex items-center gap-1 text-xs font-bold tracking-wide text-[#7bc043] uppercase transition hover:text-[#69a935]"
                                @click="resetFilters"
                            >
                                <X class="h-3.5 w-3.5" />
                                Clear filters
                            </button>
                        </div>
                    </template>
                </div>
            </section>
        </main>
    </MarketingLayout>
</template>

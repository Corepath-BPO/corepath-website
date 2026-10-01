<script setup lang="ts">
import {
    Award,
    Briefcase,
    CalendarClock,
    CalendarDays,
    ChartNoAxesColumn,
    Download,
    GraduationCap,
    Hourglass,
    IdCard,
    Mail,
    MapPin,
    Phone,
    ScrollText,
    Siren,
    UserRound,
} from 'lucide-vue-next';
import { computed } from 'vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import type {
    EmployeeProfileData,
    ProfileField,
    ProfileResult,
} from '@/types/employee-profile';

/**
 * HR's one-screen summary of a staff member, built only from the 201 File.
 * The PDF prints the same payload as five pages
 * (resources/views/reports/profile.blade.php).
 */
const props = defineProps<{
    profile: EmployeeProfileData;
    pdfUrl: string;
}>();

const facts = computed(() => [
    { label: 'Employee ID', value: props.profile.identity.employee_number },
    { label: 'Date Hired', value: props.profile.identity.hire_date },
    { label: 'Department', value: props.profile.identity.department },
    { label: 'Reports To', value: props.profile.identity.reports_to },
    { label: 'Status', value: props.profile.identity.employment_status },
]);

const contacts = computed(() => [
    { icon: Mail, value: props.profile.identity.email },
    { icon: Phone, value: props.profile.identity.phone },
    { icon: MapPin, value: props.profile.identity.address },
]);

const fieldGroups = computed<
    { title: string; icon: typeof UserRound; fields: ProfileField[] }[]
>(() => [
    {
        title: 'Personal Information',
        icon: UserRound,
        fields: props.profile.personal,
    },
    {
        title: 'Emergency Contact',
        icon: Siren,
        fields: props.profile.emergency_contact,
    },
    {
        title: 'Government IDs',
        icon: IdCard,
        fields: props.profile.government_ids,
    },
]);

const glance = computed(() => {
    const data = props.profile.at_a_glance;
    const result = (value: ProfileResult | null): string | null =>
        value === null
            ? null
            : `${value.score.toFixed(2)} · ${value.band} (${value.period})`;

    return [
        {
            icon: Hourglass,
            label: 'Length of Service',
            value: data.tenure,
        },
        {
            icon: CalendarClock,
            label: 'Work Schedule',
            value: data.schedule
                ? `${data.schedule.name} · ${data.schedule.window}`
                : null,
        },
        {
            icon: ChartNoAxesColumn,
            label: 'Latest KPI',
            value: result(data.latest_kpi),
        },
        {
            icon: ChartNoAxesColumn,
            label: 'Latest Appraisal',
            value: result(data.latest_evaluation),
        },
        {
            icon: CalendarDays,
            label: 'Leave Balance',
            value: `${data.leave_balance.toFixed(2)} days`,
        },
    ];
});

const joined = (parts: Array<string | number | null>): string =>
    parts.filter((part) => part !== null && part !== '').join(' · ');
</script>

<template>
    <Card
        class="grid gap-0 overflow-hidden p-0 lg:grid-cols-[300px_minmax(0,1fr)]"
    >
        <!-- Sidebar: the brand navy, as on the PDF. -->
        <aside class="flex flex-col gap-7 bg-[#0b2545] p-6 text-slate-200">
            <div class="flex flex-col items-center gap-3 text-center">
                <StaffAvatar
                    :name="profile.identity.name"
                    :photo="profile.identity.photo"
                    size="size-36 text-3xl ring-4 ring-primary/80"
                />
                <div>
                    <p class="text-lg leading-tight font-bold text-white">
                        {{ profile.identity.name }}
                    </p>
                    <p class="mt-1 text-sm text-primary">
                        {{ profile.identity.position ?? 'No position' }}
                    </p>
                </div>
            </div>

            <section>
                <h3
                    class="mb-3 border-b border-white/15 pb-1.5 text-xs font-bold tracking-wider text-white uppercase"
                >
                    Contact
                </h3>
                <ul class="flex flex-col gap-2.5 text-sm">
                    <li
                        v-for="(contact, index) in contacts"
                        :key="index"
                        class="flex min-w-0 items-start gap-2.5"
                    >
                        <component
                            :is="contact.icon"
                            class="mt-0.5 size-4 shrink-0 text-primary"
                        />
                        <span class="min-w-0 break-words">
                            {{ contact.value ?? '—' }}
                        </span>
                    </li>
                </ul>
            </section>

            <section>
                <h3
                    class="mb-3 border-b border-white/15 pb-1.5 text-xs font-bold tracking-wider text-white uppercase"
                >
                    Education
                </h3>
                <ul
                    v-if="profile.educations.length"
                    class="flex flex-col gap-4"
                >
                    <li
                        v-for="education in profile.educations"
                        :key="education.id"
                        class="flex items-start gap-3"
                    >
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/20"
                        >
                            <GraduationCap class="size-4 text-primary" />
                        </span>
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold text-white">
                                {{ education.course || education.level }}
                            </p>
                            <p>{{ education.school }}</p>
                            <p class="text-xs text-slate-400">
                                {{
                                    joined([
                                        education.level,
                                        education.period ??
                                            education.year_graduated,
                                    ])
                                }}
                            </p>
                            <p
                                v-if="education.honors"
                                class="text-xs font-medium text-primary"
                            >
                                {{ education.honors }}
                            </p>
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-slate-400 italic">
                    No education recorded yet.
                </p>
            </section>

            <section>
                <h3
                    class="mb-3 border-b border-white/15 pb-1.5 text-xs font-bold tracking-wider text-white uppercase"
                >
                    At a Glance
                </h3>
                <dl class="flex flex-col gap-3">
                    <div
                        v-for="item in glance"
                        :key="item.label"
                        class="flex items-start gap-3"
                    >
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/20"
                        >
                            <component
                                :is="item.icon"
                                class="size-4 text-primary"
                            />
                        </span>
                        <div class="min-w-0 text-sm">
                            <dt class="text-xs text-slate-400">
                                {{ item.label }}
                            </dt>
                            <dd class="font-medium break-words text-white">
                                {{ item.value ?? '—' }}
                            </dd>
                        </div>
                    </div>
                </dl>
            </section>
        </aside>

        <div class="flex min-w-0 flex-col gap-6 p-5 sm:p-7">
            <!-- Header -->
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <p
                        class="text-xs font-bold tracking-wider text-primary uppercase"
                    >
                        {{ profile.identity.employee_number ?? '—' }} · Employee
                        Profile
                    </p>
                    <h2 class="mt-1 text-2xl font-bold sm:text-3xl">
                        {{ profile.identity.name }}
                    </h2>
                    <p class="text-muted-foreground">
                        {{ profile.identity.position ?? 'No position' }}
                    </p>
                </div>
                <Button as-child size="sm">
                    <a :href="pdfUrl" target="_blank" rel="noopener">
                        <Download /> Download PDF
                    </a>
                </Button>
            </div>

            <dl
                class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl border p-4 sm:grid-cols-3 xl:grid-cols-5"
            >
                <div v-for="fact in facts" :key="fact.label" class="min-w-0">
                    <dt class="text-xs text-muted-foreground">
                        {{ fact.label }}
                    </dt>
                    <dd class="truncate text-sm font-medium">
                        {{ fact.value ?? '—' }}
                    </dd>
                </div>
            </dl>

            <!-- Personal, emergency contact, government IDs -->
            <section
                v-for="group in fieldGroups"
                :key="group.title"
                class="rounded-xl bg-muted/50 p-4 sm:p-5"
            >
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <component :is="group.icon" class="size-4 text-primary" />
                    {{ group.title }}
                </h3>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3">
                    <div
                        v-for="field in group.fields"
                        :key="field.label"
                        class="min-w-0"
                    >
                        <dt class="text-xs text-muted-foreground">
                            {{ field.label }}
                        </dt>
                        <dd class="text-sm font-medium break-words">
                            {{ field.value ?? '—' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- Skills -->
            <section class="rounded-xl bg-muted/50 p-4 sm:p-5">
                <h3 class="mb-3 text-sm font-bold tracking-wider uppercase">
                    Skills
                </h3>
                <div v-if="profile.skills.length" class="flex flex-wrap gap-2">
                    <Badge
                        v-for="skill in profile.skills"
                        :key="skill"
                        variant="secondary"
                    >
                        {{ skill }}
                    </Badge>
                </div>
                <p v-else class="text-sm text-muted-foreground italic">
                    No skills recorded yet.
                </p>
            </section>

            <!-- Work Experience -->
            <section class="rounded-xl bg-muted/50 p-4 sm:p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <Briefcase class="size-4 text-primary" /> Work Experience
                </h3>
                <ol
                    v-if="profile.work.length"
                    class="ml-1.5 flex flex-col gap-4 border-l-2 border-primary/30 pl-5"
                >
                    <li
                        v-for="job in profile.work"
                        :key="job.key"
                        class="relative"
                    >
                        <span
                            class="absolute top-1.5 -left-[27px] size-3 rounded-full bg-primary ring-4 ring-muted"
                        />
                        <p
                            class="flex flex-wrap items-center gap-2 text-sm font-semibold"
                        >
                            {{ job.title }}
                            <Badge
                                v-if="job.is_current_company"
                                variant="secondary"
                            >
                                Current
                            </Badge>
                        </p>
                        <p class="text-sm">{{ job.organization }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ joined([job.period, job.status]) }}
                        </p>
                    </li>
                </ol>
                <p v-else class="text-sm text-muted-foreground italic">
                    No work experience recorded yet.
                </p>
            </section>

            <!-- Trainings & Certificates -->
            <section class="rounded-xl bg-muted/50 p-4 sm:p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <ScrollText class="size-4 text-primary" /> Trainings &amp;
                    Certificates
                </h3>
                <div
                    v-if="
                        profile.trainings.length || profile.certificates.length
                    "
                    class="grid gap-3 md:grid-cols-2"
                >
                    <div
                        v-for="training in profile.trainings"
                        :key="`training-${training.id}`"
                        class="rounded-lg border bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">{{ training.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                joined([
                                    training.period,
                                    training.hours
                                        ? `${training.hours} hrs`
                                        : null,
                                    training.type,
                                    training.conducted_by,
                                ])
                            }}
                        </p>
                    </div>
                    <div
                        v-for="certificate in profile.certificates"
                        :key="`certificate-${certificate.id}`"
                        class="rounded-lg border bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">{{ certificate.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                joined([
                                    certificate.rating
                                        ? `Rating ${certificate.rating}`
                                        : null,
                                    certificate.license_number
                                        ? `License ${certificate.license_number}`
                                        : null,
                                    certificate.valid_until
                                        ? `Valid until ${certificate.valid_until}`
                                        : null,
                                ])
                            }}
                        </p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground italic">
                    No trainings or certificates recorded yet.
                </p>
            </section>

            <!-- Achievements -->
            <section class="rounded-xl bg-muted/50 p-4 sm:p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <Award class="size-4 text-primary" /> Achievements &amp;
                    Accomplishments
                </h3>
                <div
                    v-if="profile.awards.length || profile.honors.length"
                    class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
                >
                    <div
                        v-for="award in profile.awards"
                        :key="`award-${award.id}`"
                        class="rounded-lg border bg-card p-3 text-sm"
                    >
                        <p
                            class="flex flex-wrap items-center gap-2 font-semibold"
                        >
                            {{ award.title }}
                            <Badge v-if="!award.is_published" variant="outline">
                                Unpublished
                            </Badge>
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ award.period }}
                        </p>
                        <p v-if="award.citation" class="mt-1">
                            {{ award.citation }}
                        </p>
                    </div>
                    <div
                        v-for="honor in profile.honors"
                        :key="`honor-${honor.id}`"
                        class="rounded-lg border bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">{{ honor.honors }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ joined([honor.school, honor.year]) }}
                        </p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground italic">
                    No awards yet.
                </p>
            </section>
        </div>
    </Card>
</template>

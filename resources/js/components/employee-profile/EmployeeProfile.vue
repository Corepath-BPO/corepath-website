<script setup lang="ts">
import {
    Award,
    Briefcase,
    Download,
    GraduationCap,
    Mail,
    MapPin,
    Pencil,
    Phone,
    ScrollText,
    Sparkles,
    UserRound,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import EditProfileDialog from '@/components/employee-profile/EditProfileDialog.vue';
import SkillLevel from '@/components/employee-profile/SkillLevel.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import type {
    EmployeeProfileData,
    EmployeeProfileEndpoints,
} from '@/types/employee-profile';

/**
 * The 201 File as a designed, five-part profile: personal, education, work,
 * trainings and certificates, achievements. The PDF prints the same payload
 * (resources/views/reports/profile.blade.php), one part per page.
 */
const props = defineProps<{
    profile: EmployeeProfileData;
    endpoints: EmployeeProfileEndpoints;
    canEdit: boolean;
}>();

const editing = ref(false);

const facts = computed(() => [
    { label: 'Employee ID', value: props.profile.identity.employee_number },
    { label: 'Date Hired', value: props.profile.identity.hire_date },
    { label: 'Department', value: props.profile.identity.department },
    { label: 'Reports To', value: props.profile.identity.reports_to },
    { label: 'Status', value: props.profile.identity.employment_status },
    { label: 'Birthdate', value: props.profile.identity.birthdate },
    { label: 'Civil Status', value: props.profile.identity.civil_status },
]);

const contacts = computed(() => [
    { icon: Mail, value: props.profile.identity.email },
    { icon: Phone, value: props.profile.identity.phone },
    { icon: MapPin, value: props.profile.identity.address },
]);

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

            <section v-if="profile.interests.length">
                <h3
                    class="mb-3 border-b border-white/15 pb-1.5 text-xs font-bold tracking-wider text-white uppercase"
                >
                    Interests
                </h3>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="interest in profile.interests"
                        :key="interest"
                        class="rounded-full bg-white/10 px-3 py-1 text-xs text-white"
                    >
                        {{ interest }}
                    </span>
                </div>
            </section>

            <section v-if="profile.core_values">
                <h3
                    class="mb-3 border-b border-white/15 pb-1.5 text-xs font-bold tracking-wider text-white uppercase"
                >
                    Core Values
                </h3>
                <!-- Sanitized on save by CompanyProfileController (Purify). -->
                <div
                    class="rich-text rich-text-on-dark text-sm"
                    v-html="profile.core_values"
                />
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
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="canEdit"
                        variant="outline"
                        size="sm"
                        @click="editing = true"
                    >
                        <Pencil /> Edit profile
                    </Button>
                    <Button as-child size="sm">
                        <a :href="endpoints.pdf" target="_blank" rel="noopener">
                            <Download /> Download PDF
                        </a>
                    </Button>
                </div>
            </div>

            <dl
                class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3 xl:grid-cols-4"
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

            <blockquote
                v-if="profile.personal_quote"
                class="border-l-4 border-primary pl-4 text-lg italic"
            >
                “{{ profile.personal_quote }}”
            </blockquote>

            <!-- 1. Personal -->
            <section class="grid gap-6 md:grid-cols-2">
                <div>
                    <h3
                        class="mb-2 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                    >
                        <UserRound class="size-4 text-primary" /> About Me
                    </h3>
                    <p
                        v-if="profile.about_me"
                        class="text-sm whitespace-pre-line text-muted-foreground"
                    >
                        {{ profile.about_me }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground italic">
                        Not written yet.
                    </p>
                </div>
                <div>
                    <h3
                        class="mb-2 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                    >
                        <Sparkles class="size-4 text-primary" /> Skills
                    </h3>
                    <ul
                        v-if="profile.skills.length"
                        class="flex flex-col gap-2"
                    >
                        <li
                            v-for="skill in profile.skills"
                            :key="skill.id"
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="min-w-0 truncate">{{
                                skill.name
                            }}</span>
                            <SkillLevel :level="skill.level" />
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground italic">
                        No skills recorded yet.
                    </p>
                </div>
            </section>

            <!-- 2. Education -->
            <section class="rounded-xl bg-muted/50 p-4 sm:p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <GraduationCap class="size-4 text-primary" /> Educational
                    Background
                </h3>
                <ul
                    v-if="profile.educations.length"
                    class="grid gap-3 md:grid-cols-2"
                >
                    <li
                        v-for="education in profile.educations"
                        :key="education.id"
                        class="rounded-lg border bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">
                            {{ education.course || education.level }}
                        </p>
                        <p>{{ education.school }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                joined([
                                    education.level,
                                    education.period,
                                    education.year_graduated
                                        ? `Graduated ${education.year_graduated}`
                                        : null,
                                ])
                            }}
                        </p>
                        <p
                            v-if="education.honors"
                            class="mt-1 text-xs font-medium text-primary"
                        >
                            {{ education.honors }}
                        </p>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground italic">
                    No education recorded yet.
                </p>
            </section>

            <!-- 3. Work Experience -->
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

            <!-- 4. Trainings & Certificates -->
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

            <!-- 5. Achievements -->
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

        <!-- Mounted only while open, so the form re-seeds from fresh props. -->
        <EditProfileDialog
            v-if="canEdit && editing"
            v-model:open="editing"
            :profile="profile"
            :endpoint="endpoints.update"
        />
    </Card>
</template>

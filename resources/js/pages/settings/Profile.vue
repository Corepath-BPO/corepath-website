<script setup lang="ts">
import { Form, Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Upload } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { edit } from '@/routes/profile';
import { update as updateDetails } from '@/routes/profile/details';
import { send } from '@/routes/verification';

type Employee = {
    employee_number: string | null;
    department_name: string | null;
    position_title: string | null;
    hire_date: string | null;
    tenure: string | null;
    phone: string | null;
    birthdate: string | null;
    gender: string | null;
    civil_status: string | null;
    address: string | null;
    emergency_contact_name: string | null;
    emergency_contact_phone: string | null;
    emergency_contact_relationship: string | null;
    sss_number: string | null;
    philhealth_number: string | null;
    pagibig_number: string | null;
    tin: string | null;
};

const props = defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
    photo: string | null;
    employee: Employee | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Profile settings', href: edit() }],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const activeTab = ref<'overview' | 'edit'>('overview');

const tabClass = (tab: 'overview' | 'edit') => [
    'border-b-2 px-1 pb-3 font-medium transition',
    activeTab.value === tab
        ? 'border-primary text-foreground'
        : 'border-transparent text-muted-foreground hover:text-foreground',
];

const genderLabels: Record<string, string> = {
    male: 'Male',
    female: 'Female',
    other: 'Other',
};

const civilStatusLabels: Record<string, string> = {
    single: 'Single',
    married: 'Married',
    widowed: 'Widowed',
    separated: 'Separated',
};

const dash = (value: string | null | undefined): string =>
    value === null || value === undefined || value === '' ? '—' : value;

const formatBirthdate = (iso: string | null): string =>
    iso
        ? new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
              month: 'long',
              day: 'numeric',
              year: 'numeric',
          })
        : '—';

const formatHireDate = (iso: string | null): string =>
    iso
        ? new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
              month: 'long',
              year: 'numeric',
          })
        : '—';

const roleLine = computed(() => {
    const parts = [
        props.employee?.position_title,
        props.employee?.department_name,
    ].filter(Boolean);

    return parts.length > 0 ? parts.join(' · ') : 'Staff';
});

const detailsForm = useForm({
    photo: null as File | null,
    phone: props.employee?.phone ?? '',
    birthdate: props.employee?.birthdate ?? '',
    gender: props.employee?.gender ?? '',
    civil_status: props.employee?.civil_status ?? '',
    address: props.employee?.address ?? '',
    emergency_contact_name: props.employee?.emergency_contact_name ?? '',
    emergency_contact_phone: props.employee?.emergency_contact_phone ?? '',
    emergency_contact_relationship:
        props.employee?.emergency_contact_relationship ?? '',
    sss_number: props.employee?.sss_number ?? '',
    philhealth_number: props.employee?.philhealth_number ?? '',
    pagibig_number: props.employee?.pagibig_number ?? '',
    tin: props.employee?.tin ?? '',
});

const genderValue = computed({
    get: () => (detailsForm.gender === '' ? 'none' : detailsForm.gender),
    set: (value: string) => {
        detailsForm.gender = value === 'none' ? '' : value;
    },
});

const civilStatusValue = computed({
    get: () =>
        detailsForm.civil_status === '' ? 'none' : detailsForm.civil_status,
    set: (value: string) => {
        detailsForm.civil_status = value === 'none' ? '' : value;
    },
});

const photoPreview = ref<string | null>(props.photo);

const onPhotoChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    detailsForm.photo = file;
    photoPreview.value = file ? URL.createObjectURL(file) : props.photo;
};

const submitDetails = () => {
    detailsForm.post(updateDetails.url(), { forceFormData: true });
};

const startEditing = () => {
    activeTab.value = 'edit';
};
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="space-y-6">
        <!-- Tabs -->
        <div class="flex gap-6 border-b border-sidebar-border/60 text-sm">
            <button
                type="button"
                :class="tabClass('overview')"
                @click="activeTab = 'overview'"
            >
                Overview
            </button>
            <button
                type="button"
                :class="tabClass('edit')"
                @click="activeTab = 'edit'"
            >
                Edit
            </button>
        </div>

        <!-- OVERVIEW TAB -->
        <div v-show="activeTab === 'overview'" class="space-y-4">
            <!-- Profile header card -->
            <div
                class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
            >
                <div class="flex items-center gap-4">
                    <div
                        class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-full bg-primary/10 text-primary"
                    >
                        <img
                            v-if="photoPreview"
                            :src="photoPreview"
                            alt="Profile photo"
                            class="h-full w-full object-cover"
                        />
                        <span v-else class="text-xl font-bold">{{
                            user.name?.charAt(0)
                        }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-lg font-bold">
                            {{ user.name }}
                        </p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ roleLine }}
                        </p>
                        <span
                            v-if="employee?.employee_number"
                            class="mt-1.5 inline-block rounded-full bg-muted px-2.5 py-0.5 text-xs font-semibold text-muted-foreground"
                        >
                            {{ employee.employee_number }}
                        </span>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                        @click="startEditing"
                    >
                        <Pencil class="h-4 w-4" />
                        <span class="hidden sm:inline">Edit</span>
                    </Button>
                </div>
            </div>

            <!-- Account -->
            <section
                class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
            >
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Account
                </p>
                <dl class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted-foreground">Name</dt>
                        <dd class="mt-0.5 text-sm font-medium">
                            {{ user.name }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Email</dt>
                        <dd class="mt-0.5 text-sm font-medium break-words">
                            {{ user.email }}
                        </dd>
                    </div>
                </dl>
            </section>

            <template v-if="employee">
                <!-- Employment (HR-managed) -->
                <section
                    class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
                >
                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Employment
                    </p>
                    <dl class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Employee ID
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.employee_number) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Department
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.department_name) }}
                            </dd>
                        </div>
                        <div class="col-span-2 sm:col-span-1">
                            <dt class="text-xs text-muted-foreground">
                                Position
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.position_title) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Hired</dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ formatHireDate(employee.hire_date) }}
                            </dd>
                        </div>
                        <div class="col-span-2 sm:col-span-1">
                            <dt class="text-xs text-muted-foreground">
                                Years of Service
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium text-primary">
                                {{ dash(employee.tenure) }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Personal -->
                <section
                    class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
                >
                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Personal
                    </p>
                    <dl class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-muted-foreground">Phone</dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.phone) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Birthdate
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ formatBirthdate(employee.birthdate) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Gender
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{
                                    employee.gender
                                        ? (genderLabels[employee.gender] ??
                                          employee.gender)
                                        : '—'
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Civil Status
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{
                                    employee.civil_status
                                        ? (civilStatusLabels[
                                              employee.civil_status
                                          ] ?? employee.civil_status)
                                        : '—'
                                }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-muted-foreground">
                                Address
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium break-words">
                                {{ dash(employee.address) }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Emergency Contact -->
                <section
                    class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
                >
                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Emergency Contact
                    </p>
                    <dl class="mt-3 grid gap-4 sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-muted-foreground">Name</dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.emergency_contact_name) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Phone</dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.emergency_contact_phone) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Relationship
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{
                                    dash(
                                        employee.emergency_contact_relationship,
                                    )
                                }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Government IDs -->
                <section
                    class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
                >
                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Government IDs
                    </p>
                    <dl class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div>
                            <dt class="text-xs text-muted-foreground">SSS</dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.sss_number) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                PhilHealth
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.philhealth_number) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Pag-IBIG
                            </dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.pagibig_number) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">TIN</dt>
                            <dd class="mt-0.5 text-sm font-medium">
                                {{ dash(employee.tin) }}
                            </dd>
                        </div>
                    </dl>
                </section>
            </template>
        </div>

        <!-- EDIT TAB -->
        <div v-show="activeTab === 'edit'" class="flex flex-col space-y-10">
            <!-- Account -->
            <div class="flex flex-col space-y-6">
                <Heading
                    variant="small"
                    title="Account"
                    description="Update your name and email address"
                />

                <Form
                    v-bind="ProfileController.update.form()"
                    class="space-y-6"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            class="mt-1 block w-full"
                            name="name"
                            :default-value="user.name"
                            required
                            autocomplete="name"
                            placeholder="Full name"
                        />
                        <InputError class="mt-2" :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            name="email"
                            :default-value="user.email"
                            required
                            autocomplete="username"
                            placeholder="Email address"
                        />
                        <InputError class="mt-2" :message="errors.email" />
                    </div>

                    <div v-if="mustVerifyEmail && !user.email_verified_at">
                        <p class="-mt-4 text-sm text-muted-foreground">
                            Your email address is unverified.
                            <Link
                                :href="send()"
                                as="button"
                                class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                            >
                                Click here to resend the verification email.
                            </Link>
                        </p>

                        <div
                            v-if="status === 'verification-link-sent'"
                            class="mt-2 text-sm font-medium text-green-600"
                        >
                            A new verification link has been sent to your email
                            address.
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button
                            :disabled="processing"
                            data-test="update-profile-button"
                            >Save</Button
                        >
                    </div>
                </Form>
            </div>

            <!-- Details -->
            <div v-if="employee" class="flex flex-col space-y-6">
                <Heading
                    variant="small"
                    title="My details"
                    description="Update your photo, contact information, and government IDs"
                />

                <form class="space-y-6" @submit.prevent="submitDetails">
                    <!-- Photo -->
                    <div class="flex items-center gap-4">
                        <div
                            class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-full bg-primary/10 text-primary"
                        >
                            <img
                                v-if="photoPreview"
                                :src="photoPreview"
                                alt="Profile photo"
                                class="h-full w-full object-cover"
                            />
                            <span v-else class="text-lg font-bold">{{
                                user.name?.charAt(0)
                            }}</span>
                        </div>
                        <div>
                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm font-medium shadow-xs hover:bg-accent"
                            >
                                <Upload class="h-4 w-4" />
                                Change Photo
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="sr-only"
                                    @change="onPhotoChange"
                                />
                            </label>
                            <InputError
                                class="mt-1"
                                :message="detailsForm.errors.photo"
                            />
                        </div>
                    </div>

                    <!-- Read-only HR-managed fields -->
                    <div
                        class="rounded-lg border border-sidebar-border/60 bg-muted/40 p-4"
                    >
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Employment
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Managed by HR — contact them to make changes.
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3">
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Employee ID
                                </p>
                                <p class="mt-0.5 text-sm font-medium">
                                    {{ dash(employee.employee_number) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Department
                                </p>
                                <p class="mt-0.5 text-sm font-medium">
                                    {{ dash(employee.department_name) }}
                                </p>
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <p class="text-xs text-muted-foreground">
                                    Position
                                </p>
                                <p class="mt-0.5 text-sm font-medium">
                                    {{ dash(employee.position_title) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Personal Information
                    </p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="phone">Phone</Label>
                            <Input id="phone" v-model="detailsForm.phone" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="birthdate">Birthdate</Label>
                            <Input
                                id="birthdate"
                                v-model="detailsForm.birthdate"
                                type="date"
                            />
                            <InputError
                                :message="detailsForm.errors.birthdate"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="gender">Gender</Label>
                            <Select v-model="genderValue">
                                <SelectTrigger id="gender" class="w-full">
                                    <SelectValue placeholder="— Select —" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        — Select —
                                    </SelectItem>
                                    <SelectItem value="male">Male</SelectItem>
                                    <SelectItem value="female">
                                        Female
                                    </SelectItem>
                                    <SelectItem value="other">Other</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-2">
                            <Label for="civil_status">Civil Status</Label>
                            <Select v-model="civilStatusValue">
                                <SelectTrigger id="civil_status" class="w-full">
                                    <SelectValue placeholder="— Select —" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        — Select —
                                    </SelectItem>
                                    <SelectItem value="single">
                                        Single
                                    </SelectItem>
                                    <SelectItem value="married">
                                        Married
                                    </SelectItem>
                                    <SelectItem value="widowed">
                                        Widowed
                                    </SelectItem>
                                    <SelectItem value="separated">
                                        Separated
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="address">Address</Label>
                        <textarea
                            id="address"
                            v-model="detailsForm.address"
                            rows="2"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                    </div>

                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Emergency Contact
                    </p>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="ec_name">Name</Label>
                            <Input
                                id="ec_name"
                                v-model="detailsForm.emergency_contact_name"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="ec_phone">Phone</Label>
                            <Input
                                id="ec_phone"
                                v-model="detailsForm.emergency_contact_phone"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="ec_rel">Relationship</Label>
                            <Input
                                id="ec_rel"
                                v-model="
                                    detailsForm.emergency_contact_relationship
                                "
                            />
                        </div>
                    </div>

                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Government IDs
                    </p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="sss">SSS Number</Label>
                            <Input id="sss" v-model="detailsForm.sss_number" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="philhealth">PhilHealth Number</Label>
                            <Input
                                id="philhealth"
                                v-model="detailsForm.philhealth_number"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="pagibig">Pag-IBIG Number</Label>
                            <Input
                                id="pagibig"
                                v-model="detailsForm.pagibig_number"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="tin">TIN</Label>
                            <Input id="tin" v-model="detailsForm.tin" />
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button
                            type="submit"
                            :disabled="detailsForm.processing"
                        >
                            {{
                                detailsForm.processing
                                    ? 'Saving...'
                                    : 'Save Details'
                            }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

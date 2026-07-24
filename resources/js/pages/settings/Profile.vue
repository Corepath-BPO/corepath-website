<script setup lang="ts">
import { Form, Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Upload } from 'lucide-vue-next';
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
        breadcrumbs: [{ title: 'Account settings', href: edit() }],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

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

const submitDetails = () => {
    detailsForm.post(updateDetails.url(), {
        forceFormData: true,
        preserveScroll: true,
    });
};

const onPhotoChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (!file) {
        return;
    }
    detailsForm.photo = file;
    photoPreview.value = URL.createObjectURL(file);
    // Save the new photo immediately.
    submitDetails();
};

const dash = (value: string | null | undefined): string =>
    value === null || value === undefined || value === '' ? '—' : value;
</script>

<template>
    <Head title="Account settings" />

    <h1 class="sr-only">Account settings</h1>

    <div class="space-y-6">
        <!-- ACCOUNT -->
        <section
            class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
        >
            <Heading
                variant="small"
                title="Account"
                description="Update your photo, name, and email address"
            />

            <!-- Avatar + change photo -->
            <div class="mt-4 flex items-center gap-4">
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

            <!-- Name + Email -->
            <Form
                v-bind="ProfileController.update.form()"
                class="mt-6 space-y-6"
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
        </section>

        <!-- MY DETAILS (contact info & government IDs) -->
        <section
            v-if="employee"
            class="rounded-xl border border-sidebar-border/60 bg-card p-5 shadow-xs"
        >
            <Heading
                variant="small"
                title="My details"
                description="Update your contact information and government IDs"
            />

            <form class="mt-4 space-y-6" @submit.prevent="submitDetails">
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
                        <InputError :message="detailsForm.errors.birthdate" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="gender">Gender</Label>
                        <Select v-model="genderValue">
                            <SelectTrigger id="gender" class="w-full">
                                <SelectValue placeholder="— Select —" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">— Select —</SelectItem>
                                <SelectItem value="male">Male</SelectItem>
                                <SelectItem value="female">Female</SelectItem>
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
                                <SelectItem value="none">— Select —</SelectItem>
                                <SelectItem value="single">Single</SelectItem>
                                <SelectItem value="married">Married</SelectItem>
                                <SelectItem value="widowed">Widowed</SelectItem>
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
                            v-model="detailsForm.emergency_contact_relationship"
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
                    <Button type="submit" :disabled="detailsForm.processing">
                        {{
                            detailsForm.processing
                                ? 'Saving...'
                                : 'Save Details'
                        }}
                    </Button>
                </div>
            </form>
        </section>
    </div>
</template>

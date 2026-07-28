<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, KeyRound, Upload, UserCog } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import BirthdateInput from '@/components/BirthdateInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    password as passwordRoute,
    profile as profileRoute,
} from '@/routes/onboarding';

const props = defineProps<{
    mustChangePassword: boolean;
    needsProfile: boolean;
    profile: {
        name: string;
        email: string;
        photo: string | null;
        employee_number: string | null;
        department_name: string | null;
        position_title: string | null;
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
}>();

const page = usePage();
const appName = computed(() => page.props.name ?? 'CorePathBPO');

const step = computed(() => (props.mustChangePassword ? 1 : 2));

const passwordForm = useForm({
    password: '',
    password_confirmation: '',
});

const profileForm = useForm({
    photo: null as File | null,
    employee_number: props.profile.employee_number ?? '',
    phone: props.profile.phone ?? '',
    birthdate: props.profile.birthdate ?? '',
    gender: props.profile.gender ?? '',
    civil_status: props.profile.civil_status ?? '',
    address: props.profile.address ?? '',
    emergency_contact_name: props.profile.emergency_contact_name ?? '',
    emergency_contact_phone: props.profile.emergency_contact_phone ?? '',
    emergency_contact_relationship:
        props.profile.emergency_contact_relationship ?? '',
    sss_number: props.profile.sss_number ?? '',
    philhealth_number: props.profile.philhealth_number ?? '',
    pagibig_number: props.profile.pagibig_number ?? '',
    tin: props.profile.tin ?? '',
});

const genderValue = computed({
    get: () => (profileForm.gender === '' ? 'none' : profileForm.gender),
    set: (value: string) => {
        profileForm.gender = value === 'none' ? '' : value;
    },
});

const civilStatusValue = computed({
    get: () =>
        profileForm.civil_status === '' ? 'none' : profileForm.civil_status,
    set: (value: string) => {
        profileForm.civil_status = value === 'none' ? '' : value;
    },
});

const submitPassword = () => {
    passwordForm.put(passwordRoute.url(), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};

const photoPreview = ref<string | null>(props.profile.photo);

const onPhotoChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    profileForm.photo = file;
    photoPreview.value = file ? URL.createObjectURL(file) : props.profile.photo;
};

const submitProfile = () => {
    profileForm.post(profileRoute.url(), { forceFormData: true });
};
</script>

<template>
    <Head title="Welcome — Get Set Up" />

    <div class="min-h-svh bg-muted/30 py-10">
        <div class="mx-auto w-full max-w-3xl px-4">
            <div class="mb-8 text-center">
                <p
                    class="text-xs font-bold tracking-[0.2em] text-primary uppercase"
                >
                    {{ appName }}
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight">
                    Welcome aboard, {{ profile.name.split(' ')[0] }}!
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Let's get your account set up. This only takes a minute.
                </p>
            </div>

            <!-- Stepper -->
            <div class="mb-8 flex items-center justify-center gap-4">
                <div class="flex items-center gap-2">
                    <span
                        :class="[
                            'grid h-8 w-8 place-items-center rounded-full text-sm font-semibold',
                            step === 1
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-emerald-500 text-white',
                        ]"
                    >
                        <CheckCircle2 v-if="step > 1" class="h-4 w-4" />
                        <KeyRound v-else class="h-4 w-4" />
                    </span>
                    <span class="text-sm font-medium">Password</span>
                </div>
                <span class="h-px w-10 bg-border"></span>
                <div class="flex items-center gap-2">
                    <span
                        :class="[
                            'grid h-8 w-8 place-items-center rounded-full text-sm font-semibold',
                            step === 2
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-muted text-muted-foreground',
                        ]"
                    >
                        <UserCog class="h-4 w-4" />
                    </span>
                    <span class="text-sm font-medium">Your Profile</span>
                </div>
            </div>

            <!-- STEP 1: PASSWORD -->
            <div
                v-if="step === 1"
                class="rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-sm dark:border-sidebar-border"
            >
                <h2 class="text-lg font-semibold">Set your password</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Choose a secure password to replace your temporary one.
                </p>

                <form class="mt-6 space-y-5" @submit.prevent="submitPassword">
                    <div>
                        <label class="text-sm font-medium" for="password">
                            New Password
                        </label>
                        <Input
                            id="password"
                            v-model="passwordForm.password"
                            type="password"
                            autocomplete="new-password"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="passwordForm.errors.password"
                        />
                    </div>
                    <div>
                        <label
                            class="text-sm font-medium"
                            for="password_confirmation"
                        >
                            Confirm Password
                        </label>
                        <Input
                            id="password_confirmation"
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            class="mt-2"
                        />
                    </div>
                    <Button
                        type="submit"
                        class="w-full"
                        :disabled="passwordForm.processing"
                    >
                        {{ passwordForm.processing ? 'Saving...' : 'Continue' }}
                    </Button>
                </form>
            </div>

            <!-- STEP 2: PROFILE -->
            <div
                v-else
                class="rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-sm dark:border-sidebar-border"
            >
                <h2 class="text-lg font-semibold">Complete your profile</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Provide your personal and government details for HR records.
                </p>

                <!-- Account summary -->
                <div
                    class="mt-5 grid gap-3 rounded-lg bg-muted/40 p-4 text-sm sm:grid-cols-2"
                >
                    <div>
                        <span class="text-muted-foreground">Name:</span>
                        {{ profile.name }}
                    </div>
                    <div>
                        <span class="text-muted-foreground">Email:</span>
                        {{ profile.email }}
                    </div>
                    <div v-if="profile.department_name">
                        <span class="text-muted-foreground">Department:</span>
                        {{ profile.department_name }}
                    </div>
                    <div v-if="profile.position_title">
                        <span class="text-muted-foreground">Position:</span>
                        {{ profile.position_title }}
                    </div>
                </div>

                <form class="mt-6 space-y-6" @submit.prevent="submitProfile">
                    <!-- Profile photo -->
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
                            <UserCog v-else class="h-7 w-7" />
                        </div>
                        <div>
                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm font-medium shadow-xs hover:bg-accent"
                            >
                                <Upload class="h-4 w-4" />
                                Upload Photo
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="sr-only"
                                    @change="onPhotoChange"
                                />
                            </label>
                            <p class="mt-1 text-xs text-muted-foreground">
                                PNG, JPG or WEBP, up to 2 MB.
                            </p>
                            <InputError
                                class="mt-1"
                                :message="profileForm.errors.photo"
                            />
                        </div>
                    </div>

                    <!-- Employee number (only when not yet assigned) -->
                    <div v-if="!profile.employee_number">
                        <label
                            class="text-sm font-medium"
                            for="employee_number"
                        >
                            Employee ID
                        </label>
                        <Input
                            id="employee_number"
                            v-model="profileForm.employee_number"
                            class="mt-2"
                            placeholder="If you don't know it, ask your HR admin"
                        />
                        <p class="mt-1 text-xs text-muted-foreground">
                            Not sure of your Employee ID? Please ask your HR
                            administrator — you can leave this blank for now.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="profileForm.errors.employee_number"
                        />
                    </div>

                    <!-- Personal details -->
                    <div>
                        <h3
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Personal Details
                        </h3>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="text-sm font-medium" for="phone">
                                    Phone
                                </label>
                                <Input
                                    id="phone"
                                    v-model="profileForm.phone"
                                    class="mt-2"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="birthdate"
                                >
                                    Birthdate
                                </label>
                                <BirthdateInput
                                    id="birthdate"
                                    v-model="profileForm.birthdate"
                                    class="mt-2"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="profileForm.errors.birthdate"
                                />
                            </div>
                            <div>
                                <label class="text-sm font-medium" for="gender">
                                    Gender
                                </label>
                                <Select v-model="genderValue">
                                    <SelectTrigger
                                        id="gender"
                                        class="mt-2 w-full"
                                    >
                                        <SelectValue placeholder="— Select —" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Select —
                                        </SelectItem>
                                        <SelectItem value="male"
                                            >Male</SelectItem
                                        >
                                        <SelectItem value="female">
                                            Female
                                        </SelectItem>
                                        <SelectItem value="other">
                                            Other
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="civil_status"
                                >
                                    Civil Status
                                </label>
                                <Select v-model="civilStatusValue">
                                    <SelectTrigger
                                        id="civil_status"
                                        class="mt-2 w-full"
                                    >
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
                        <div class="mt-4">
                            <label class="text-sm font-medium" for="address">
                                Address
                            </label>
                            <textarea
                                id="address"
                                v-model="profileForm.address"
                                rows="2"
                                class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Emergency contact -->
                    <div>
                        <h3
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Emergency Contact
                        </h3>
                        <div class="mt-3 grid gap-4 sm:grid-cols-3">
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="ec_name"
                                >
                                    Name
                                </label>
                                <Input
                                    id="ec_name"
                                    v-model="profileForm.emergency_contact_name"
                                    class="mt-2"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="ec_phone"
                                >
                                    Phone
                                </label>
                                <Input
                                    id="ec_phone"
                                    v-model="
                                        profileForm.emergency_contact_phone
                                    "
                                    class="mt-2"
                                />
                            </div>
                            <div>
                                <label class="text-sm font-medium" for="ec_rel">
                                    Relationship
                                </label>
                                <Input
                                    id="ec_rel"
                                    v-model="
                                        profileForm.emergency_contact_relationship
                                    "
                                    class="mt-2"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Government IDs -->
                    <div>
                        <h3
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Government IDs
                        </h3>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="text-sm font-medium" for="sss">
                                    SSS Number
                                </label>
                                <Input
                                    id="sss"
                                    v-model="profileForm.sss_number"
                                    class="mt-2"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="philhealth"
                                >
                                    PhilHealth Number
                                </label>
                                <Input
                                    id="philhealth"
                                    v-model="profileForm.philhealth_number"
                                    class="mt-2"
                                />
                            </div>
                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="pagibig"
                                >
                                    Pag-IBIG Number
                                </label>
                                <Input
                                    id="pagibig"
                                    v-model="profileForm.pagibig_number"
                                    class="mt-2"
                                />
                            </div>
                            <div>
                                <label class="text-sm font-medium" for="tin">
                                    TIN
                                </label>
                                <Input
                                    id="tin"
                                    v-model="profileForm.tin"
                                    class="mt-2"
                                />
                            </div>
                        </div>
                    </div>

                    <Button
                        type="submit"
                        class="w-full"
                        :disabled="profileForm.processing"
                    >
                        {{
                            profileForm.processing
                                ? 'Finishing up...'
                                : 'Complete Setup'
                        }}
                    </Button>
                </form>
            </div>
        </div>
    </div>
</template>

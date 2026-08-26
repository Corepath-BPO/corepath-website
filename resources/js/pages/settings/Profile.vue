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
import { Textarea } from '@/components/ui/textarea';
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
    /** The credential shown under a blog article this user wrote. */
    authorTitle: string | null;
    authorBio: string | null;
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

                <div class="grid gap-2">
                    <Label for="author_title">Author title</Label>
                    <Input
                        id="author_title"
                        class="mt-1 block w-full"
                        name="author_title"
                        :default-value="authorTitle ?? ''"
                        maxlength="120"
                        placeholder="e.g. Head of Client Operations"
                    />
                    <p class="text-xs text-muted-foreground">
                        Shown under your name on blog articles you write. Leave
                        blank to use your position on record.
                    </p>
                    <InputError class="mt-2" :message="errors.author_title" />
                </div>

                <div class="grid gap-2">
                    <Label for="author_bio">Author bio</Label>
                    <Textarea
                        id="author_bio"
                        class="mt-1 block w-full"
                        name="author_bio"
                        :default-value="authorBio ?? ''"
                        rows="3"
                        maxlength="600"
                        placeholder="A sentence or two on what you work on and why a reader should trust you on it."
                    />
                    <InputError class="mt-2" :message="errors.author_bio" />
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
    </div>
</template>

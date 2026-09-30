<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Globe,
    ImagePlus,
    Lock,
    Pencil,
    Plus,
    Save,
    Trash2,
    Trophy,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/AwardController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminAwards from '@/routes/admin/awards';

type Award = {
    id: number;
    employee_id: number | null;
    recipient_name: string;
    recipient_title: string | null;
    type: string;
    custom_title: string | null;
    title: string;
    awarded_on: string;
    period_label: string;
    year: number;
    citation: string | null;
    photo: string | null;
    own_photo: string | null;
    consent_confirmed: boolean;
    is_published: boolean;
    status_label: string;
};

type EmployeeOption = {
    id: number;
    name: string;
    display_name: string;
    title: string | null;
    photo: string | null;
    has_left: boolean;
};

const props = defineProps<{
    awards: Award[];
    employees: EmployeeOption[];
    types: { value: string; label: string }[];
}>();

const { confirm } = useConfirm();

/** The recipient picker's value when the award is not for one staff member. */
const SOMEONE_ELSE = 'other';

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const recipientMode = ref<string>(SOMEONE_ELSE);
const photoInput = ref<HTMLInputElement | null>(null);
const pickedPhotoUrl = ref<string | null>(null);
const existingPhoto = ref<string | null>(null);

const form = useForm<{
    employee_id: number | null;
    recipient_name: string;
    recipient_title: string;
    type: string;
    custom_title: string;
    awarded_on: string;
    citation: string;
    photo: File | null;
    remove_photo: boolean;
    consent_confirmed: boolean;
    is_published: boolean;
}>({
    employee_id: null,
    recipient_name: '',
    recipient_title: '',
    type: 'employee_of_the_month',
    custom_title: '',
    awarded_on: '',
    citation: '',
    photo: null,
    remove_photo: false,
    consent_confirmed: false,
    is_published: false,
});

/** Awards grouped by the year they were given, newest year first. */
const years = computed(() => {
    const buckets = new Map<number, Award[]>();

    props.awards.forEach((award) => {
        buckets.set(award.year, [...(buckets.get(award.year) ?? []), award]);
    });

    return [...buckets.entries()]
        .sort((a, b) => b[0] - a[0])
        .map(([year, awards]) => ({ year, awards }));
});

const isCustomType = computed(() => form.type === 'other');

const selectedEmployee = computed(() =>
    props.employees.find((employee) => employee.id === form.employee_id),
);

/** The face the dialog previews: the file just picked, else what is saved. */
const photoPreview = computed(() => {
    if (pickedPhotoUrl.value) {
        return pickedPhotoUrl.value;
    }

    if (form.remove_photo) {
        return selectedEmployee.value?.photo ?? null;
    }

    return existingPhoto.value ?? selectedEmployee.value?.photo ?? null;
});

// Picking a staff member fills in their name and job title, which are then
// snapshotted onto the award. Both stay editable — a citation sometimes reads
// better with "the Accounting Team" than with one person's job title.
watch(recipientMode, (mode) => {
    if (mode === SOMEONE_ELSE) {
        form.employee_id = null;

        return;
    }

    const employee = props.employees.find(
        (candidate) => candidate.id === Number(mode),
    );

    if (employee) {
        form.employee_id = employee.id;
        form.recipient_name = employee.name;
        form.recipient_title = employee.title ?? '';
    }
});

// Withdrawing consent takes the award off the public site. The server enforces
// this too; the switch follows so the dialog never shows a state that cannot
// be saved.
watch(
    () => form.consent_confirmed,
    (confirmed) => {
        if (!confirmed) {
            form.is_published = false;
        }
    },
);

function openCreate(): void {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.type = 'employee_of_the_month';
    // Monthly awards are nearly always written for the month just gone.
    form.awarded_on = new Date().toISOString().slice(0, 8) + '01';
    recipientMode.value = SOMEONE_ELSE;
    existingPhoto.value = null;
    clearPickedPhoto();
    dialogOpen.value = true;
}

function openEdit(award: Award): void {
    editingId.value = award.id;
    form.clearErrors();
    form.employee_id = award.employee_id;
    form.recipient_name = award.recipient_name;
    form.recipient_title = award.recipient_title ?? '';
    form.type = award.type;
    form.custom_title = award.custom_title ?? '';
    form.awarded_on = award.awarded_on;
    form.citation = award.citation ?? '';
    form.photo = null;
    form.remove_photo = false;
    form.consent_confirmed = award.consent_confirmed;
    form.is_published = award.is_published;
    recipientMode.value =
        award.employee_id === null ? SOMEONE_ELSE : String(award.employee_id);
    existingPhoto.value = award.own_photo;
    clearPickedPhoto();
    dialogOpen.value = true;
}

function clearPickedPhoto(): void {
    if (pickedPhotoUrl.value) {
        URL.revokeObjectURL(pickedPhotoUrl.value);
    }

    pickedPhotoUrl.value = null;

    if (photoInput.value) {
        photoInput.value.value = '';
    }
}

function onPhotoPicked(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    if (!file) {
        return;
    }

    clearPickedPhoto();
    form.photo = file;
    form.remove_photo = false;
    pickedPhotoUrl.value = URL.createObjectURL(file);
}

function clearPhoto(): void {
    clearPickedPhoto();
    form.photo = null;
    form.remove_photo = true;
    existingPhoto.value = null;
}

function submit(): void {
    const onSuccess = () => {
        dialogOpen.value = false;
        clearPickedPhoto();
        form.reset();
    };

    if (editingId.value !== null) {
        // Method spoofing so the photo upload posts as multipart.
        form.transform((data) => ({ ...data, _method: 'put' }));
        form.post(update.url(editingId.value), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess,
        });

        return;
    }

    form.transform((data) => data);
    form.post(store.url(), { forceFormData: true, onSuccess });
}

async function remove(award: Award): Promise<void> {
    const ok = await confirm({
        title: 'Delete award?',
        message: `Delete the ${award.title} given to ${award.recipient_name}? This cannot be undone.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(award.id), { preserveScroll: true });
    }
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Awards & Recognition', href: adminAwards.index() },
        ],
    },
});
</script>

<template>
    <Head title="Awards & Recognition" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Awards & Recognition"
            description="Employee of the Month, Star of the Month, and every other award. Mark one public and it appears on the Wall of Fame; leave it internal and only staff see it."
        >
            <template #actions>
                <Button variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New award
                </Button>
            </template>
        </PageHeader>

        <div v-if="awards.length" class="space-y-6">
            <div v-for="group in years" :key="group.year" class="space-y-2">
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.year }}
                </h2>

                <Card v-for="award in group.awards" :key="award.id" class="p-4">
                    <div class="flex flex-wrap items-start gap-4">
                        <StaffAvatar
                            :name="award.recipient_name"
                            :photo="award.photo"
                            size="size-14"
                        />

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">
                                    {{ award.recipient_name }}
                                </span>
                                <Badge variant="outline">
                                    {{ award.title }}
                                </Badge>
                                <Badge
                                    :variant="
                                        award.is_published
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="gap-1"
                                >
                                    <component
                                        :is="award.is_published ? Globe : Lock"
                                        class="h-3 w-3"
                                    />
                                    {{ award.status_label }}
                                </Badge>
                                <Badge
                                    v-if="!award.consent_confirmed"
                                    variant="destructive"
                                >
                                    No consent on file
                                </Badge>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                {{ award.period_label
                                }}<template v-if="award.recipient_title">
                                    · {{ award.recipient_title }}</template
                                >
                            </p>
                            <p
                                v-if="award.citation"
                                class="mt-1 text-sm whitespace-pre-line"
                            >
                                {{ award.citation }}
                            </p>
                        </div>

                        <div class="flex items-center gap-1">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Edit"
                                @click="openEdit(award)"
                            >
                                <Pencil class="h-4 w-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Delete"
                                @click="remove(award)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </Card>
            </div>
        </div>

        <!-- EMPTY -->
        <Card v-else class="flex flex-col items-center gap-3 p-10 text-center">
            <Trophy class="h-10 w-10 text-muted-foreground" />
            <div>
                <p class="font-semibold">Nobody on the wall yet</p>
                <p class="text-sm text-muted-foreground">
                    Add the first Employee of the Month and hand it to the
                    website team to publish.
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                New award
            </Button>
        </Card>

        <!-- FORM -->
        <Dialog v-model:open="dialogOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ editingId ? 'Edit award' : 'New award' }}
                    </DialogTitle>
                    <DialogDescription>
                        Recognise someone's work. Nothing here reaches the
                        public site until the website team publishes it.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <div class="space-y-2">
                        <Label for="recipient">Who is it for?</Label>
                        <Select v-model="recipientMode">
                            <SelectTrigger id="recipient" class="w-full">
                                <SelectValue
                                    placeholder="Pick a staff member"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="SOMEONE_ELSE">
                                    Someone else or a team…
                                </SelectItem>
                                <SelectItem
                                    v-for="employee in employees"
                                    :key="employee.id"
                                    :value="String(employee.id)"
                                >
                                    {{ employee.display_name
                                    }}{{ employee.has_left ? ' (former)' : '' }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.employee_id" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="recipient_name"
                                >Name on the award</Label
                            >
                            <Input
                                id="recipient_name"
                                v-model="form.recipient_name"
                                placeholder="Juan dela Cruz"
                            />
                            <InputError :message="form.errors.recipient_name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="recipient_title">Role</Label>
                            <Input
                                id="recipient_title"
                                v-model="form.recipient_title"
                                placeholder="Accounting Associate"
                            />
                            <InputError
                                :message="form.errors.recipient_title"
                            />
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Saved with the award as written today, so a later
                        promotion never rewrites an old one.
                    </p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="type">Award</Label>
                            <Select v-model="form.type">
                                <SelectTrigger id="type" class="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in types"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.type" />
                        </div>
                        <div class="space-y-2">
                            <Label for="awarded_on">Awarded for</Label>
                            <Input
                                id="awarded_on"
                                v-model="form.awarded_on"
                                type="date"
                            />
                            <p class="text-xs text-muted-foreground">
                                Monthly awards show as the month only.
                            </p>
                            <InputError :message="form.errors.awarded_on" />
                        </div>
                    </div>

                    <div v-if="isCustomType" class="space-y-2">
                        <Label for="custom_title">Name of the award</Label>
                        <Input
                            id="custom_title"
                            v-model="form.custom_title"
                            placeholder="Top Performer, Q3"
                        />
                        <InputError :message="form.errors.custom_title" />
                    </div>

                    <div class="space-y-2">
                        <Label for="citation">Citation</Label>
                        <Textarea
                            id="citation"
                            v-model="form.citation"
                            rows="3"
                            placeholder="Why they won it — a sentence or two, in the words you would read out."
                        />
                        <InputError :message="form.errors.citation" />
                    </div>

                    <!-- PHOTO -->
                    <div class="space-y-2">
                        <Label>Photo</Label>
                        <div class="flex items-center gap-3">
                            <StaffAvatar
                                :name="form.recipient_name"
                                :photo="photoPreview"
                                size="size-16"
                            />
                            <div class="flex flex-wrap gap-2">
                                <input
                                    ref="photoInput"
                                    type="file"
                                    class="hidden"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="onPhotoPicked"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="photoInput?.click()"
                                >
                                    <ImagePlus class="h-4 w-4" />
                                    Upload
                                </Button>
                                <Button
                                    v-if="photoPreview"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="clearPhoto"
                                >
                                    <X class="h-4 w-4" />
                                    Clear
                                </Button>
                            </div>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Optional. Without one, the recipient's staff photo
                            is used.
                        </p>
                        <InputError :message="form.errors.photo" />
                    </div>

                    <!-- WHO CAN SEE IT -->
                    <div
                        class="space-y-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-3"
                    >
                        <label class="flex items-start gap-3">
                            <Checkbox
                                :model-value="form.consent_confirmed"
                                class="mt-0.5"
                                @update:model-value="
                                    form.consent_confirmed = $event === true
                                "
                            />
                            <span class="text-sm">
                                <span class="font-medium">
                                    The recipient agreed to appear publicly.
                                </span>
                                <span class="block text-muted-foreground">
                                    Their name, role, and photo would go on the
                                    open internet. Only they can agree to that.
                                </span>
                            </span>
                        </label>

                        <div
                            class="flex items-center justify-between gap-3 border-t border-amber-500/30 pt-3"
                        >
                            <div class="space-y-0.5">
                                <Label
                                    for="is_published"
                                    class="flex items-center gap-1.5"
                                >
                                    <component
                                        :is="form.is_published ? Globe : Lock"
                                        class="h-3.5 w-3.5"
                                    />
                                    Show on the public website
                                </Label>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        form.is_published
                                            ? 'Visitors see this on the Wall of Fame as soon as you save.'
                                            : 'Kept inside the company — staff see it on their dashboard.'
                                    }}
                                </p>
                            </div>
                            <Switch
                                id="is_published"
                                v-model="form.is_published"
                                :disabled="!form.consent_confirmed"
                            />
                        </div>
                        <p
                            v-if="!form.consent_confirmed && form.is_published"
                            class="text-xs text-destructive"
                        >
                            Consent has to be confirmed before this can go
                            public.
                        </p>
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        variant="ghost"
                        :disabled="form.processing"
                        @click="dialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" @click="submit">
                        <Save class="h-4 w-4" />
                        {{ editingId ? 'Save changes' : 'Add award' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>

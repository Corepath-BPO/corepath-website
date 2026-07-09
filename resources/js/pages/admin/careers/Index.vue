<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Briefcase, Pencil, Plus, Trash2, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/CareerController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';

const { confirm } = useConfirm();

type Posting = {
    id: number;
    title: string;
    slug: string;
    location: string | null;
    employment_type: string;
    department_id: number | null;
    department_name: string | null;
    description: string;
    banner_path: string | null;
    is_published: boolean;
    closes_at: string | null;
    applications_count: number;
};

defineProps<{
    postings: Posting[];
    departments: { id: number; name: string }[];
}>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm<{
    title: string;
    department_id: number | '' | null;
    location: string;
    employment_type: string;
    description: string;
    is_published: boolean;
    closes_at: string;
    banner: File | null;
}>({
    title: '',
    department_id: '',
    location: '',
    employment_type: 'Full-time',
    description: '',
    is_published: false,
    closes_at: '',
    banner: null,
});

const departmentValue = computed({
    get: () =>
        form.department_id === '' || form.department_id === null
            ? 'none'
            : String(form.department_id),
    set: (value: string) => {
        form.department_id = value === 'none' ? '' : Number(value);
    },
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.employment_type = 'Full-time';
    dialogOpen.value = true;
};

const openEdit = (posting: Posting) => {
    editingId.value = posting.id;
    form.title = posting.title;
    form.department_id = posting.department_id ?? '';
    form.location = posting.location ?? '';
    form.employment_type = posting.employment_type;
    form.description = posting.description;
    form.is_published = posting.is_published;
    form.closes_at = posting.closes_at ?? '';
    form.banner = null;
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
    form.employment_type = 'Full-time';
};

const submit = () => {
    const onSuccess = () => closeDialog();

    if (editingId.value !== null) {
        // Method spoofing so the file upload posts as multipart.
        form.transform((data) => ({ ...data, _method: 'put' }));
        form.post(update.url(editingId.value), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess,
        });

        return;
    }

    // Reset any transform left over from a prior edit submit so create
    // posts cleanly (the transform closure persists across submits and is
    // not cleared by form.reset()).
    form.transform((data) => data);
    form.post(store.url(), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess,
    });
};

const remove = async (posting: Posting) => {
    const ok = await confirm({
        title: 'Delete posting?',
        message: `Delete "${posting.title}"? Its applications will also be removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(posting.id), { preserveScroll: true });
};

const onBanner = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.banner = target.files?.[0] ?? null;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
        ],
    },
});
</script>

<template>
    <Head title="Careers" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Careers"
            description="Create job postings for the public careers page and review applicants."
        >
            <template #actions>
                <Button type="button" variant="outline" as-child>
                    <a :href="adminApplications.index().url">
                        <Users class="h-4 w-4" />
                        Applications
                    </a>
                </Button>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Posting
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="postings.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Briefcase class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No job postings yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Posting
            </Button>
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Title</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Department
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">Type</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Applicants
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Status
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="posting in postings"
                        :key="posting.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <p class="font-medium">{{ posting.title }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ posting.location ?? '—' }}
                            </p>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ posting.department_name ?? '—' }}
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ posting.employment_type }}
                        </td>
                        <td class="px-5 py-3 tabular-nums">
                            <a
                                :href="
                                    adminApplications.index({
                                        query: { posting: posting.id },
                                    }).url
                                "
                                class="text-primary hover:underline"
                            >
                                {{ posting.applications_count }}
                            </a>
                        </td>
                        <td class="px-5 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    posting.is_published
                                        ? 'bg-emerald-500/10 text-emerald-600'
                                        : 'bg-muted text-muted-foreground',
                                ]"
                            >
                                {{
                                    posting.is_published ? 'Published' : 'Draft'
                                }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="openEdit(posting)"
                                >
                                    <Pencil class="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    @click="remove(posting)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-2xl">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{
                            editingId === null ? 'New Posting' : 'Edit Posting'
                        }}</DialogTitle>
                        <DialogDescription
                            >Published postings appear on the public careers
                            page.</DialogDescription
                        >
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="title"
                            >Title</label
                        >
                        <Input id="title" v-model="form.title" class="mt-2" />
                        <InputError class="mt-2" :message="form.errors.title" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="department"
                                >Department</label
                            >
                            <Select v-model="departmentValue">
                                <SelectTrigger
                                    id="department"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue
                                        placeholder="— No department —"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none"
                                        >— No department —</SelectItem
                                    >
                                    <SelectItem
                                        v-for="d in departments"
                                        :key="d.id"
                                        :value="String(d.id)"
                                        >{{ d.name }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <InputError
                                class="mt-2"
                                :message="form.errors.department_id"
                            />
                        </div>
                        <div>
                            <label
                                class="text-sm font-medium"
                                for="employment_type"
                                >Employment type</label
                            >
                            <Select v-model="form.employment_type">
                                <SelectTrigger
                                    id="employment_type"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="Full-time"
                                        >Full-time</SelectItem
                                    >
                                    <SelectItem value="Part-time"
                                        >Part-time</SelectItem
                                    >
                                    <SelectItem value="Contract"
                                        >Contract</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="location"
                                >Location</label
                            >
                            <Input
                                id="location"
                                v-model="form.location"
                                class="mt-2"
                                placeholder="Remote / Manila"
                            />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="closes_at"
                                >Closes at (optional)</label
                            >
                            <Input
                                id="closes_at"
                                v-model="form.closes_at"
                                type="date"
                                class="mt-2"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium">Description</label>
                        <div class="mt-2">
                            <RichTextEditor v-model="form.description" />
                        </div>
                        <InputError
                            class="mt-2"
                            :message="form.errors.description"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="banner"
                            >Banner image (optional)</label
                        >
                        <input
                            id="banner"
                            type="file"
                            accept="image/*"
                            class="mt-2 block w-full text-sm"
                            @change="onBanner"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.banner"
                        />
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input
                            v-model="form.is_published"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Publish (visible on the public careers page)
                    </label>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                            >Cancel</Button
                        >
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : editingId === null
                                      ? 'Create'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

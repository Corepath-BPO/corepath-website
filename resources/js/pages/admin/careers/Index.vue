<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Briefcase,
    ExternalLink,
    Eye,
    Pencil,
    Plus,
    Search,
    Trash2,
    Users,
    X,
} from 'lucide-vue-next';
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
import * as careers from '@/routes/careers';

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

const props = defineProps<{
    postings: Posting[];
    departments: { id: number; name: string }[];
}>();

const search = ref('');
const statusFilter = ref<'' | 'published' | 'draft'>('');
const departmentFilter = ref('');
const typeFilter = ref('');

const employmentTypes = computed(() =>
    [...new Set(props.postings.map((posting) => posting.employment_type))].sort(
        (a, b) => a.localeCompare(b),
    ),
);

const filteredPostings = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.postings.filter((posting) => {
        const matchesTerm =
            term === '' ||
            posting.title.toLowerCase().includes(term) ||
            (posting.location?.toLowerCase().includes(term) ?? false);
        const matchesStatus =
            statusFilter.value === '' ||
            (statusFilter.value === 'published'
                ? posting.is_published
                : !posting.is_published);
        const matchesDepartment =
            departmentFilter.value === '' ||
            String(posting.department_id ?? '') === departmentFilter.value;
        const matchesType =
            typeFilter.value === '' ||
            posting.employment_type === typeFilter.value;

        return matchesTerm && matchesStatus && matchesDepartment && matchesType;
    });
});

const hasActiveFilters = computed(
    () =>
        search.value !== '' ||
        statusFilter.value !== '' ||
        departmentFilter.value !== '' ||
        typeFilter.value !== '',
);

const resetFilters = () => {
    search.value = '';
    statusFilter.value = '';
    departmentFilter.value = '';
    typeFilter.value = '';
};

const filterSelectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground focus:border-ring focus:ring-2 focus:ring-ring/30 focus:outline-none';

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

// Nearly every role is based at the Oroquieta City office, so it is the
// default rather than something to retype on each posting. Still editable for
// the occasional remote or Cebu-based role.
const DEFAULT_LOCATION = 'Oroquieta City, Misamis Occidental';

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
    location: DEFAULT_LOCATION,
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

        <template v-else>
            <!-- FILTER BAR -->
            <div
                class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border"
            >
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search postings…"
                            aria-label="Search postings"
                            class="h-9 w-full rounded-md border border-input bg-background pr-3 pl-9 text-sm text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="statusFilter"
                        aria-label="Filter by status"
                        :class="filterSelectClass"
                    >
                        <option value="">All statuses</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>

                    <select
                        v-if="departments.length > 0"
                        v-model="departmentFilter"
                        aria-label="Filter by department"
                        :class="filterSelectClass"
                    >
                        <option value="">All departments</option>
                        <option
                            v-for="d in departments"
                            :key="d.id"
                            :value="String(d.id)"
                        >
                            {{ d.name }}
                        </option>
                    </select>

                    <select
                        v-if="employmentTypes.length > 1"
                        v-model="typeFilter"
                        aria-label="Filter by employment type"
                        :class="filterSelectClass"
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
                </div>

                <div class="mt-3 flex items-center justify-between gap-4">
                    <p class="text-xs text-muted-foreground">
                        {{ filteredPostings.length }} of {{ postings.length }}
                        {{ postings.length === 1 ? 'posting' : 'postings' }}
                    </p>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground transition hover:text-foreground"
                        @click="resetFilters"
                    >
                        <X class="h-3.5 w-3.5" />
                        Clear filters
                    </button>
                </div>
            </div>

            <!-- TABLE -->
            <div
                v-if="filteredPostings.length > 0"
                class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
            >
                <table class="w-full text-sm">
                    <thead
                        class="border-b border-sidebar-border/60 bg-muted/30"
                    >
                        <tr class="text-xs text-muted-foreground">
                            <th class="px-5 py-3 text-left font-semibold">
                                Title
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Department
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Type
                            </th>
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
                            v-for="posting in filteredPostings"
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
                                        posting.is_published
                                            ? 'Published'
                                            : 'Draft'
                                    }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        as-child
                                    >
                                        <Link
                                            :href="
                                                adminCareers.show(posting.id)
                                                    .url
                                            "
                                            title="View posting and applicants"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                    <!-- Only for a published posting: the
                                         public route 404s on a draft, so the
                                         link would be a dead end. -->
                                    <Button
                                        v-if="posting.is_published"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        as-child
                                    >
                                        <a
                                            :href="
                                                careers.show.url(posting.slug)
                                            "
                                            target="_blank"
                                            rel="noopener"
                                            title="Open the live page"
                                        >
                                            <ExternalLink class="h-4 w-4" />
                                        </a>
                                    </Button>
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

            <!-- No postings match the active filters -->
            <div
                v-else
                class="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-16 text-center dark:border-sidebar-border"
            >
                <Search class="h-5 w-5 text-muted-foreground" />
                <p class="text-sm font-medium">
                    No postings match your filters
                </p>
                <button
                    type="button"
                    class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                    @click="resetFilters"
                >
                    <X class="h-3.5 w-3.5" />
                    Clear filters
                </button>
            </div>
        </template>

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

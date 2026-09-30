<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Download,
    Eye,
    FileText,
    Link2,
    Paperclip,
    Plus,
    Save,
    Trash2,
    Upload,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy as destroyFile,
    show as showFile,
    store as storeFiles,
} from '@/actions/App/Http/Controllers/Admin/LearningMaterialAttachmentController';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/LearningMaterialController';
import InputError from '@/components/InputError.vue';
import AudiencePicker from '@/components/learning/AudiencePicker.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { formatSize } from '@/lib/files';
import * as learning from '@/routes/learning';
import type {
    AudienceOption,
    LearningLink,
    LearningMaterialFormData,
} from '@/types/learning';

const UPLOAD_HELP =
    'Up to 20 MB per file. For larger files such as long videos or big decks, save them to OneDrive or Google Drive, set sharing to your organisation, and add the link under Links.';
const LINKS_HELP =
    'Use this for videos, big files on OneDrive/Google Drive, or any web page.';
const ACCEPT =
    '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.webp,.mp4';
const MAX_BYTES = 20 * 1024 * 1024;

const props = defineProps<{
    /** The material being edited, or null when writing a new one. */
    material?: LearningMaterialFormData | null;
    categories: string[];
    departmentOptions: AudienceOption[];
    staffOptions: AudienceOption[];
}>();

const { confirm } = useConfirm();

const isEdit = computed(() => props.material != null);

const form = useForm<{
    title: string;
    category: string;
    summary: string;
    body: string;
    is_published: boolean;
    files: File[];
    links: LearningLink[];
    audience: 'everyone' | 'specific';
    department_ids: number[];
    employee_ids: number[];
}>({
    title: props.material?.title ?? '',
    category: props.material?.category ?? '',
    summary: props.material?.summary ?? '',
    body: props.material?.body ?? '',
    is_published: props.material?.is_published ?? false,
    files: [],
    links: props.material?.links.map((link) => ({ ...link })) ?? [],
    audience: props.material?.audience ?? 'everyone',
    department_ids: [...(props.material?.department_ids ?? [])],
    employee_ids: [...(props.material?.employee_ids ?? [])],
});

const filesForm = useForm<{ files: File[] }>({ files: [] });

const fileInput = ref<HTMLInputElement | null>(null);

/** Files picked in the browser that are over the limit, named so the admin
 * knows which ones to move to OneDrive/Google Drive before uploading. */
const tooBig = ref<string[]>([]);

function submit(publish?: boolean): void {
    if (publish !== undefined) {
        form.is_published = publish;
    }

    if (props.material) {
        form.put(update.url(props.material.slug), { preserveScroll: true });

        return;
    }

    form.post(store.url(), { forceFormData: true });
}

function pickFiles(): void {
    fileInput.value?.click();
}

function onFilesPicked(event: Event): void {
    const picked = Array.from((event.target as HTMLInputElement).files ?? []);
    tooBig.value = picked
        .filter((file) => file.size > MAX_BYTES)
        .map((file) => file.name);
    const accepted = picked.filter((file) => file.size <= MAX_BYTES);

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    if (accepted.length === 0) {
        return;
    }

    if (!props.material) {
        form.files = [...form.files, ...accepted];

        return;
    }

    filesForm.files = accepted;
    filesForm.post(storeFiles.url(props.material.slug), {
        preserveScroll: true,
        forceFormData: true,
        onFinish: () => filesForm.reset(),
    });
}

function dropPendingFile(index: number): void {
    form.files = form.files.filter((_, at) => at !== index);
}

async function removeFile(id: number, name: string): Promise<void> {
    if (!props.material) {
        return;
    }

    const ok = await confirm({
        title: 'Remove file?',
        message: `Remove "${name}" from this material?`,
        confirmLabel: 'Remove',
    });

    if (ok) {
        removalError.value = null;
        router.delete(destroyFile.url([props.material.slug, id]), {
            preserveScroll: true,
            // Refused when it is the material's only content; the reason
            // arrives on the page errors, which neither form sees.
            onError: (errors) => {
                removalError.value = errors.file ?? null;
            },
        });
    }
}

function addLink(): void {
    form.links = [...form.links, { label: '', url: '' }];
}

function removeLink(index: number): void {
    form.links = form.links.filter((_, at) => at !== index);
}

function moveLink(index: number, direction: -1 | 1): void {
    const target = index + direction;

    if (target < 0 || target >= form.links.length) {
        return;
    }

    const links = [...form.links];
    [links[index], links[target]] = [links[target], links[index]];
    form.links = links;
}

/** Why the last removal was refused, if it was. */
const removalError = ref<string | null>(null);

/** Errors for the files, whichever request they came back on. */
const fileErrors = computed(() => [
    ...Object.entries({ ...form.errors, ...filesForm.errors })
        .filter(([key]) => key.startsWith('files') || key === 'file')
        .map(([, message]) => message),
    ...(removalError.value ? [removalError.value] : []),
]);

async function remove(): Promise<void> {
    if (!props.material) {
        return;
    }

    const ok = await confirm({
        title: 'Delete material?',
        message: `Delete "${props.material.title}"? Staff will no longer see it, and its files are deleted with it.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(props.material.slug));
    }
}
</script>

<template>
    <form
        class="grid gap-6 lg:grid-cols-3 lg:items-start"
        @submit.prevent="submit()"
    >
        <!-- WRITING COLUMN -->
        <div class="space-y-6 lg:col-span-2">
            <Card>
                <CardContent class="space-y-4 pt-6">
                    <div class="space-y-2">
                        <Label for="title" class="sr-only">Title</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            placeholder="Title — e.g. Excel basics for reports"
                            class="h-auto border-0 px-0 text-2xl font-bold shadow-none focus-visible:ring-0 md:text-3xl"
                        />
                        <InputError :message="form.errors.title" />
                    </div>

                    <Separator />

                    <div class="space-y-2">
                        <Label
                            for="summary"
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Summary
                        </Label>
                        <Textarea
                            id="summary"
                            v-model="form.summary"
                            rows="2"
                            placeholder="One or two lines shown on the library card."
                        />
                        <InputError :message="form.errors.summary" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="space-y-2 pt-6">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <Label
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Content
                        </Label>
                        <span class="text-xs text-muted-foreground">
                            Optional when the material is files or links.
                        </span>
                    </div>
                    <RichTextEditor
                        v-model="form.body"
                        placeholder="Write the lesson, instructions, or notes."
                        min-height="min-h-[20rem]"
                    />
                    <InputError :message="form.errors.body" />
                </CardContent>
            </Card>

            <!-- LINKS -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Link2 class="h-4 w-4" />
                        Links
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ LINKS_HELP }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="(link, index) in form.links"
                        :key="index"
                        class="flex flex-wrap items-start gap-2 rounded-md border p-2"
                    >
                        <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-2">
                            <div class="space-y-1">
                                <Input
                                    v-model="link.label"
                                    placeholder="Name — e.g. Video walkthrough"
                                />
                                <InputError
                                    :message="
                                        form.errors[`links.${index}.label`]
                                    "
                                />
                            </div>
                            <div class="space-y-1">
                                <Input
                                    v-model="link.url"
                                    type="url"
                                    placeholder="https://"
                                />
                                <InputError
                                    :message="form.errors[`links.${index}.url`]"
                                />
                            </div>
                        </div>
                        <div class="flex items-center">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Move up"
                                :disabled="index === 0"
                                @click="moveLink(index, -1)"
                            >
                                <ArrowUp class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Move down"
                                :disabled="index === form.links.length - 1"
                                @click="moveLink(index, 1)"
                            >
                                <ArrowDown class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Remove link"
                                @click="removeLink(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>

                    <Button type="button" variant="outline" @click="addLink">
                        <Plus class="h-4 w-4" />
                        Add link
                    </Button>
                    <p v-if="isEdit" class="text-xs text-muted-foreground">
                        Links are saved when you press Save.
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- SETTINGS COLUMN -->
        <div class="space-y-6">
            <Card>
                <CardContent class="space-y-4 pt-6">
                    <div
                        class="flex items-center justify-between gap-3 rounded-lg border p-3"
                    >
                        <div class="space-y-0.5">
                            <Label for="is_published">Visible to staff</Label>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    form.is_published
                                        ? 'Everyone signed in can open this.'
                                        : 'Draft — only HR can see it.'
                                }}
                            </p>
                        </div>
                        <Switch id="is_published" v-model="form.is_published" />
                    </div>

                    <div class="space-y-2">
                        <Label for="category">Category</Label>
                        <Input
                            id="category"
                            v-model="form.category"
                            list="learning-categories"
                            placeholder="e.g. Onboarding, Excel, Customer Service"
                            autocomplete="off"
                        />
                        <datalist id="learning-categories">
                            <option
                                v-for="category in categories"
                                :key="category"
                                :value="category"
                            />
                        </datalist>
                        <p class="text-xs text-muted-foreground">
                            Pick one in use or type a new one. Groups the
                            library staff browse.
                        </p>
                        <InputError :message="form.errors.category" />
                    </div>

                    <Separator />

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            :disabled="form.processing"
                            @click="submit(isEdit ? undefined : true)"
                        >
                            <Save class="h-4 w-4" />
                            {{ isEdit ? 'Save' : 'Publish' }}
                        </Button>
                        <Button
                            v-if="!isEdit"
                            type="button"
                            variant="outline"
                            :disabled="form.processing"
                            @click="submit(false)"
                        >
                            Save as draft
                        </Button>
                        <Button
                            v-if="material && material.is_published"
                            type="button"
                            variant="ghost"
                            as-child
                        >
                            <Link :href="learning.show(material.slug)">
                                <Eye class="h-4 w-4" />
                                View as staff
                            </Link>
                        </Button>
                    </div>

                    <p
                        v-if="material?.updated_at"
                        class="text-xs text-muted-foreground"
                    >
                        Last saved {{ material.updated_at }}.
                    </p>
                </CardContent>
            </Card>

            <!-- AUDIENCE -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Users class="h-4 w-4" />
                        Who can see this
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <Button
                            type="button"
                            :variant="
                                form.audience === 'everyone'
                                    ? 'default'
                                    : 'outline'
                            "
                            @click="form.audience = 'everyone'"
                        >
                            Everyone
                        </Button>
                        <Button
                            type="button"
                            :variant="
                                form.audience === 'specific'
                                    ? 'default'
                                    : 'outline'
                            "
                            @click="form.audience = 'specific'"
                        >
                            Specific
                        </Button>
                    </div>
                    <p
                        v-if="form.audience === 'everyone'"
                        class="text-xs text-muted-foreground"
                    >
                        Every staff member can open it.
                    </p>
                    <template v-else>
                        <div class="space-y-1.5">
                            <Label for="audience-departments">
                                Departments
                            </Label>
                            <AudiencePicker
                                id="audience-departments"
                                v-model="form.department_ids"
                                :options="departmentOptions"
                                placeholder="Pick departments"
                                search-placeholder="Search departments"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="audience-staff">People</Label>
                            <AudiencePicker
                                id="audience-staff"
                                v-model="form.employee_ids"
                                :options="staffOptions"
                                placeholder="Pick people"
                                search-placeholder="Search staff"
                            />
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Anyone in a chosen department, plus anyone picked by
                            name, can open it. Nobody else sees it.
                        </p>
                    </template>
                    <InputError :message="form.errors.audience" />
                </CardContent>
            </Card>

            <!-- FILES -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Paperclip class="h-4 w-4" />
                        Files
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <ul
                        v-if="material?.attachments.length || form.files.length"
                        class="space-y-2"
                    >
                        <li
                            v-for="file in material?.attachments ?? []"
                            :key="file.id"
                            class="flex items-center gap-2 rounded-md border p-2"
                        >
                            <FileText
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ file.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatSize(file.size) }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Download"
                                as-child
                            >
                                <a
                                    :href="
                                        showFile.url([material!.slug, file.id])
                                    "
                                >
                                    <Download class="h-4 w-4" />
                                </a>
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Remove"
                                @click="removeFile(file.id, file.name)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </li>
                        <li
                            v-for="(file, index) in form.files"
                            :key="`pending-${index}`"
                            class="flex items-center gap-2 rounded-md border border-dashed p-2"
                        >
                            <FileText
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ file.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatSize(file.size) }} · uploads on
                                    save
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Remove"
                                @click="dropPendingFile(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        No files yet.
                    </p>

                    <input
                        ref="fileInput"
                        type="file"
                        multiple
                        class="hidden"
                        :accept="ACCEPT"
                        @change="onFilesPicked"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        class="w-full"
                        :disabled="filesForm.processing"
                        @click="pickFiles"
                    >
                        <Upload class="h-4 w-4" />
                        {{ filesForm.processing ? 'Uploading…' : 'Add files' }}
                    </Button>

                    <p
                        v-if="tooBig.length"
                        class="rounded-md bg-amber-50 p-2 text-xs text-amber-900 dark:bg-amber-950 dark:text-amber-200"
                    >
                        Too big to upload: {{ tooBig.join(', ') }}. Save
                        {{ tooBig.length === 1 ? 'it' : 'them' }} to OneDrive or
                        Google Drive and add the share link under Links.
                    </p>
                    <InputError
                        v-for="message in fileErrors"
                        :key="message"
                        :message="message"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ UPLOAD_HELP }}
                    </p>
                </CardContent>
            </Card>

            <div
                v-if="material"
                class="flex items-center justify-between gap-2"
            >
                <Badge
                    :variant="material.is_published ? 'default' : 'secondary'"
                >
                    {{ material.is_published ? 'Published' : 'Draft' }}
                </Badge>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    @click="remove"
                >
                    <Trash2 class="h-4 w-4" />
                    Delete material
                </Button>
            </div>
        </div>
    </form>
</template>

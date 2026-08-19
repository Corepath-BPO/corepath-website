<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    Download,
    Eye,
    FileText,
    Paperclip,
    Save,
    Trash2,
    Upload,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy as destroyAttachment,
    store as storeAttachment,
} from '@/actions/App/Http/Controllers/Admin/CompanyPolicyAttachmentController';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/CompanyPolicyController';
import InputError from '@/components/InputError.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import * as companyPolicies from '@/routes/company-policies';
import * as policyAttachments from '@/routes/company-policies/attachments';

export type PolicyAttachment = {
    id: number;
    name: string;
    original_name: string;
    size: number;
};

export type PolicyFormData = {
    id: number;
    title: string;
    slug: string;
    category: string;
    summary: string | null;
    body: string;
    effective_date: string | null;
    is_published: boolean;
    updated_at: string | null;
    attachments: PolicyAttachment[];
};

const props = defineProps<{
    /** The policy being edited, or null when writing a new one. */
    policy?: PolicyFormData | null;
    categories: { value: string; label: string }[];
}>();

const { confirm } = useConfirm();

const isEdit = computed(() => props.policy != null);

const form = useForm<{
    title: string;
    category: string;
    summary: string;
    body: string;
    effective_date: string;
    is_published: boolean;
    /** The handbook itself, when it is a file rather than something typed. */
    document: File | null;
    document_title: string;
}>({
    title: props.policy?.title ?? '',
    category: props.policy?.category ?? 'general',
    summary: props.policy?.summary ?? '',
    body: props.policy?.body ?? '',
    effective_date: props.policy?.effective_date ?? '',
    is_published: props.policy?.is_published ?? false,
    document: null,
    document_title: '',
});

/** True once a file stands in for the text, which is what makes the editor
 * optional: either one is being uploaded now or the policy already has one. */
const carriedByDocument = computed(
    () => form.document !== null || (props.policy?.attachments.length ?? 0) > 0,
);

const attachmentForm = useForm<{ title: string; file: File | null }>({
    title: '',
    file: null,
});

const fileInput = ref<HTMLInputElement | null>(null);

/** Save, optionally flipping the publish switch first — that is what the
 * "Save draft" and "Publish" buttons do without touching the switch. */
function submit(publish?: boolean): void {
    if (publish !== undefined) {
        form.is_published = publish;
    }

    if (props.policy) {
        form.put(update.url(props.policy.slug), { preserveScroll: true });

        return;
    }

    // forceFormData because the policy may carry its document up with it.
    form.post(store.url(), { forceFormData: true });
}

const documentInput = ref<HTMLInputElement | null>(null);

function pickDocument(): void {
    documentInput.value?.click();
}

function onDocumentPicked(event: Event): void {
    form.document = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function clearDocument(): void {
    form.document = null;

    if (documentInput.value) {
        documentInput.value.value = '';
    }
}

function pickFile(): void {
    fileInput.value?.click();
}

function onFilePicked(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    if (!file || !props.policy) {
        return;
    }

    attachmentForm.file = file;
    attachmentForm.post(storeAttachment.url(props.policy.slug), {
        preserveScroll: true,
        forceFormData: true,
        onFinish: () => {
            attachmentForm.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

async function removeAttachment(attachment: PolicyAttachment): Promise<void> {
    if (!props.policy) {
        return;
    }

    const ok = await confirm({
        title: 'Remove file?',
        message: `Remove "${attachment.name}" from this policy?`,
        confirmLabel: 'Remove',
    });

    if (ok) {
        router.delete(
            destroyAttachment.url([props.policy.slug, attachment.id]),
            { preserveScroll: true },
        );
    }
}

async function remove(): Promise<void> {
    if (!props.policy) {
        return;
    }

    const ok = await confirm({
        title: 'Delete policy?',
        message: `Delete "${props.policy.title}"? Staff will no longer see it, and its files are deleted with it.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(props.policy.slug));
    }
}

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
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
                            placeholder="Policy title — e.g. Attendance and Punctuality"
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
                            placeholder="One or two lines, shown in the handbook list so staff can find the right policy."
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
                            Policy text
                        </Label>
                        <span class="text-xs text-muted-foreground">
                            {{
                                carriedByDocument
                                    ? 'Optional — the document you attached is the policy.'
                                    : 'Or attach the document instead, under Files.'
                            }}
                        </span>
                    </div>
                    <RichTextEditor
                        v-model="form.body"
                        placeholder="Write the policy. Use headings for sections and lists for rules."
                        min-height="min-h-[28rem]"
                        show-count
                    />
                    <InputError :message="form.errors.body" />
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
                                        ? 'Everyone signed in can read this.'
                                        : 'Draft — only admins can see it.'
                                }}
                            </p>
                        </div>
                        <Switch id="is_published" v-model="form.is_published" />
                    </div>

                    <div class="space-y-2">
                        <Label for="category">Category</Label>
                        <Select v-model="form.category">
                            <SelectTrigger id="category" class="w-full">
                                <SelectValue placeholder="Pick a category" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="category in categories"
                                    :key="category.value"
                                    :value="category.value"
                                >
                                    {{ category.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="text-xs text-muted-foreground">
                            Groups the policy in the handbook staff read.
                        </p>
                        <InputError :message="form.errors.category" />
                    </div>

                    <div class="space-y-2">
                        <Label
                            for="effective_date"
                            class="flex items-center gap-2"
                        >
                            <CalendarDays class="h-3.5 w-3.5" />
                            Effective date
                        </Label>
                        <Input
                            id="effective_date"
                            v-model="form.effective_date"
                            type="date"
                        />
                        <p class="text-xs text-muted-foreground">
                            Printed next to the policy. A future date does not
                            hide it — staff are told before a change lands.
                        </p>
                        <InputError :message="form.errors.effective_date" />
                    </div>

                    <Separator />

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            :disabled="form.processing"
                            @click="submit(true)"
                        >
                            <Save class="h-4 w-4" />
                            {{ isEdit ? 'Save' : 'Publish' }}
                        </Button>
                        <Button
                            v-if="!isEdit || !form.is_published"
                            type="button"
                            variant="outline"
                            :disabled="form.processing"
                            @click="submit(false)"
                        >
                            Save as draft
                        </Button>
                        <Button
                            v-if="policy && policy.is_published"
                            type="button"
                            variant="ghost"
                            as-child
                        >
                            <Link :href="companyPolicies.show(policy.slug)">
                                <Eye class="h-4 w-4" />
                                View as staff
                            </Link>
                        </Button>
                    </div>

                    <p
                        v-if="policy?.updated_at"
                        class="text-xs text-muted-foreground"
                    >
                        Last saved {{ policy.updated_at }}.
                    </p>
                </CardContent>
            </Card>

            <!-- ATTACHMENTS -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Paperclip class="h-4 w-4" />
                        Files
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div v-if="!policy" class="space-y-2">
                        <p class="text-sm text-muted-foreground">
                            Already written in Word or signed as a PDF? Attach
                            it here and leave the editor empty — the file
                            becomes the policy.
                        </p>

                        <div
                            v-if="form.document"
                            class="flex items-center gap-2 rounded-md border p-2"
                        >
                            <FileText
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ form.document.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatSize(form.document.size) }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Remove"
                                @click="clearDocument"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>

                        <Input
                            v-model="form.document_title"
                            placeholder="Label (optional) — e.g. Signed handbook"
                        />
                        <input
                            ref="documentInput"
                            type="file"
                            class="hidden"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                            @change="onDocumentPicked"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            class="w-full"
                            @click="pickDocument"
                        >
                            <Upload class="h-4 w-4" />
                            {{
                                form.document
                                    ? 'Choose a different file'
                                    : 'Attach the document'
                            }}
                        </Button>
                        <InputError :message="form.errors.document" />
                        <p class="text-xs text-muted-foreground">
                            PDF, Word, Excel, PowerPoint, or an image. Up to 20
                            MB. Only signed-in staff can download it. More files
                            can be added once it is saved.
                        </p>
                    </div>

                    <template v-else>
                        <ul v-if="policy.attachments.length" class="space-y-2">
                            <li
                                v-for="attachment in policy.attachments"
                                :key="attachment.id"
                                class="flex items-center gap-2 rounded-md border p-2"
                            >
                                <FileText
                                    class="h-4 w-4 shrink-0 text-muted-foreground"
                                />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">
                                        {{ attachment.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ formatSize(attachment.size) }}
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
                                            policyAttachments.show.url([
                                                policy.slug,
                                                attachment.id,
                                            ])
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
                                    @click="removeAttachment(attachment)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-muted-foreground">
                            No files attached yet.
                        </p>

                        <div class="space-y-2">
                            <Input
                                v-model="attachmentForm.title"
                                placeholder="Label (optional) — e.g. Signed handbook"
                            />
                            <input
                                ref="fileInput"
                                type="file"
                                class="hidden"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                                @change="onFilePicked"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                class="w-full"
                                :disabled="attachmentForm.processing"
                                @click="pickFile"
                            >
                                <Upload class="h-4 w-4" />
                                {{
                                    attachmentForm.processing
                                        ? 'Uploading…'
                                        : 'Attach a file'
                                }}
                            </Button>
                            <InputError :message="attachmentForm.errors.file" />
                            <p class="text-xs text-muted-foreground">
                                PDF, Word, Excel, PowerPoint, or an image. Up to
                                20 MB. Only signed-in staff can download it.
                            </p>
                        </div>
                    </template>
                </CardContent>
            </Card>

            <div v-if="policy" class="flex items-center justify-between gap-2">
                <Badge :variant="policy.is_published ? 'default' : 'secondary'">
                    {{ policy.is_published ? 'Published' : 'Draft' }}
                </Badge>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    @click="remove"
                >
                    <Trash2 class="h-4 w-4" />
                    Delete policy
                </Button>
            </div>
        </div>
    </form>
</template>

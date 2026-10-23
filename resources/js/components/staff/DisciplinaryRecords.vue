<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import {
    ClipboardCheck,
    Download,
    Eye,
    FileText,
    Paperclip,
    Pencil,
    Plus,
    ShieldAlert,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import DisciplinaryFilePreview from '@/components/staff/DisciplinaryFilePreview.vue';
import type { PreviewableFile } from '@/components/staff/DisciplinaryFilePreview.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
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
import { useConfirm } from '@/composables/useConfirm';
import * as disciplinaryAttachments from '@/routes/disciplinary-records/attachments';

export type DisciplinaryRecordRow = {
    id: number;
    incident_date: string;
    offense: string;
    offense_level: string;
    action: string;
    tone: string;
    description: string | null;
    corrective_action: string | null;
    effective_on: string | null;
    issued_by: string | null;
    issued_on: string | null;
    acknowledged_at: string | null;
    is_acknowledged: boolean;
    /** Whether the employee is asked to answer it in writing. */
    expects_reply: boolean;
    /** The employee's explanation as sent; null until it is. */
    reply: {
        sent_at: string;
        files: {
            id: number;
            name: string;
            size: number;
            preview_kind: string;
        }[];
    } | null;
    /** Whether this viewer may edit, delete or attach files to it. */
    can_edit: boolean;
    /** Whether this viewer (HR) may conclude on the employee's reply now. */
    can_review: boolean;
    /** HR's conclusion on the reply; null until given. */
    review: {
        outcome: string;
        outcome_label: string;
        note: string | null;
        reviewed_at: string;
        reviewed_by: string | null;
    } | null;
    attachments: {
        id: number;
        name: string;
        original_name: string;
        size: number;
        preview_kind: string;
    }[];
    /** The values behind the labels, for the edit form. Editable rows only. */
    form?: {
        incident_date: string;
        offense: string;
        offense_level: string;
        action: string;
        suspension_length: string | null;
        description: string | null;
        corrective_action: string | null;
        effective_on: string | null;
    };
};

type Option = { value: string; label: string };

const props = withDefaults(
    defineProps<{
        records: DisciplinaryRecordRow[];
        options: {
            offenses: Option[];
            levels: Option[];
            actions: Option[];
            /** The brackets a suspension is served in. */
            suspension_lengths: Option[];
            /** Who the filing email copies unless an admin changes it. */
            cc_emails: string[];
            /** The standard "what is expected now" per action value. */
            expectations: Record<string, string>;
            /** What HR may conclude on an employee's reply. */
            outcomes: Option[];
        };
        /** admin/staff/{employee}/disciplinary-records, or team/{employee}/... */
        baseUrl: string;
        /** Whether this viewer may file a new record against the employee. */
        canFile?: boolean;
        /** The team screen titles each list with the employee's name. */
        heading?: string;
    }>(),
    { canFile: true, heading: 'Disciplinary Records' },
);

const { confirm } = useConfirm();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const uploadingFor = ref<number | null>(null);
const attachmentTitle = ref('');
const attachmentFile = ref<File | null>(null);

const form = useForm({
    incident_date: '',
    offense: 'attendance',
    offense_level: 'first',
    action: 'written_warning',
    suspension_length: '',
    description: '',
    corrective_action: '',
    effective_on: '',
    files: [] as File[],
    cc_emails: [...props.options.cc_emails],
});

/**
 * HR and admins may change who is copied for a filing; a supervisor sees the
 * list read-only. The server holds to the same rule.
 */
const page = usePage();
const canEditCc = computed(() => page.props.auth?.user?.is_admin === true);

/** The first per-address error Laravel keyed as cc_emails.N, if any. */
const ccError = computed(
    () =>
        form.errors.cc_emails ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('cc_emails.'),
        )?.[1],
);

/** Bumped to clear the native file input, which v-model cannot reset. */
const fileInputKey = ref(0);

/** A length only belongs to a suspension; the server refuses it on anything else. */
const isSuspension = computed(() => form.action === 'suspension');

/**
 * Picking another action swaps in its standard message -- but only while the
 * box still holds the previous standard message (or nothing), so wording
 * someone has typed is never thrown away.
 */
watch(
    () => form.action,
    (action, previous) => {
        const current = form.corrective_action.trim();
        const previousDefault = previous
            ? (props.options.expectations[previous] ?? '')
            : '';

        if (current === '' || current === previousDefault.trim()) {
            form.corrective_action = props.options.expectations[action] ?? '';
        }
    },
);

/**
 * The summary may be left out once a document backs the record: a file picked
 * for a new one, or one already on the record being edited. The server applies
 * the same test.
 */
const isDocumented = computed(() =>
    editingId.value === null
        ? form.files.length > 0
        : (props.records.find((record) => record.id === editingId.value)
              ?.attachments.length ?? 0) > 0,
);

function openCreate(): void {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.corrective_action = props.options.expectations[form.action] ?? '';
    fileInputKey.value++;
    dialogOpen.value = true;
}

function openEdit(record: DisciplinaryRecordRow): void {
    if (!record.form) {
        return;
    }

    editingId.value = record.id;
    form.clearErrors();
    form.incident_date = record.form.incident_date;
    form.effective_on = record.form.effective_on ?? '';
    form.offense = record.form.offense;
    form.offense_level = record.form.offense_level;
    form.action = record.form.action;
    form.suspension_length = record.form.suspension_length ?? '';
    form.description = record.form.description ?? '';
    form.corrective_action = record.form.corrective_action ?? '';
    dialogOpen.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            form.reset();
        },
    };

    // The length is left out entirely rather than sent empty: the server
    // prohibits the field on anything that is not a suspension.
    form.transform((data) => ({
        ...data,
        suspension_length: isSuspension.value ? data.suspension_length : null,
        // Files only go up with a new record; an edit attaches them per record.
        files: editingId.value === null ? data.files : [],
        // Only an admin's list is sent. An emptied list goes up as one blank
        // row, which the server drops: an empty array would vanish from the
        // multipart body when files are attached and read as "use defaults".
        ...(editingId.value === null && canEditCc.value
            ? { cc_emails: data.cc_emails.length ? data.cc_emails : [''] }
            : { cc_emails: undefined }),
    }));

    if (editingId.value === null) {
        form.post(props.baseUrl, options);

        return;
    }

    form.put(`${props.baseUrl}/${editingId.value}`, options);
}

async function remove(record: DisciplinaryRecordRow): Promise<void> {
    const ok = await confirm({
        title: 'Delete this record?',
        message: `The ${record.action.toLowerCase()} dated ${record.incident_date} will be removed, along with any files attached to it. This cannot be undone.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(`${props.baseUrl}/${record.id}`, {
            preserveScroll: true,
        });
    }
}

function onRecordFilesPicked(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.files = Array.from(input.files ?? []);
}

/** The first message among the files[] rules, keyed per index by Laravel. */
const recordFilesError = computed(
    () =>
        form.errors.files ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('files.'),
        )?.[1],
);

const reviewingFor = ref<number | null>(null);
const reviewForm = useForm({ outcome: '', note: '' });

function startReview(recordId: number): void {
    reviewForm.reset();
    reviewForm.clearErrors();
    reviewingFor.value = recordId;
}

async function saveReview(recordId: number): Promise<void> {
    const ok = await confirm({
        title: 'Save this review?',
        message:
            'The outcome cannot be changed once saved. The employee will be told there is an outcome to read.',
        confirmLabel: 'Save review',
    });

    if (!ok) {
        return;
    }

    reviewForm.post(`${props.baseUrl}/${recordId}/review`, {
        preserveScroll: true,
        onSuccess: () => {
            reviewingFor.value = null;
        },
    });
}

function onFilePicked(event: Event): void {
    const input = event.target as HTMLInputElement;
    attachmentFile.value = input.files?.[0] ?? null;
}

function uploadAttachment(recordId: number): void {
    if (attachmentFile.value === null) {
        return;
    }

    router.post(
        `${props.baseUrl}/${recordId}/attachments`,
        { title: attachmentTitle.value, file: attachmentFile.value },
        {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                uploadingFor.value = null;
                attachmentTitle.value = '';
                attachmentFile.value = null;
            },
        },
    );
}

async function removeAttachment(
    recordId: number,
    attachmentId: number,
    name: string,
): Promise<void> {
    const ok = await confirm({
        title: 'Remove this file?',
        message: `"${name}" will be deleted from the record.`,
        confirmLabel: 'Remove',
    });

    if (ok) {
        router.delete(
            `${props.baseUrl}/${recordId}/attachments/${attachmentId}`,
            {
                preserveScroll: true,
            },
        );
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

const previewOpen = ref(false);
const previewRecordId = ref(0);
const previewFile = ref<PreviewableFile | null>(null);

/**
 * PDFs and images open in the preview window; anything else downloads, which
 * is all a browser can do with it anyway.
 */
function openFile(
    event: MouseEvent,
    recordId: number,
    file: PreviewableFile,
): void {
    if (file.preview_kind === 'none') {
        return;
    }

    event.preventDefault();
    previewRecordId.value = recordId;
    previewFile.value = file;
    previewOpen.value = true;
}
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    {{ heading }}
                </h2>
                <!--
                    Said plainly on the screen where the records are written, so
                    nobody has to guess how far this travels.
                -->
                <p class="mt-1 text-xs text-muted-foreground">
                    Visible to this employee, their supervisor, HR and admins.
                </p>
            </div>
            <Button
                v-if="canFile"
                type="button"
                size="sm"
                variant="outline"
                @click="openCreate"
            >
                <Plus class="h-4 w-4" />
                File a record
            </Button>
        </div>

        <div
            v-if="records.length === 0"
            class="mt-6 flex flex-col items-center gap-2 py-10 text-center"
        >
            <ShieldAlert class="h-8 w-8 text-muted-foreground" />
            <p class="text-sm text-muted-foreground">
                Nothing on file for this employee.
            </p>
        </div>

        <ul v-else class="mt-4 divide-y divide-sidebar-border/60">
            <li v-for="record in records" :key="record.id" class="py-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <Badge
                                :class="
                                    record.tone === 'severe'
                                        ? 'bg-destructive/10 text-destructive'
                                        : record.tone === 'notice'
                                          ? 'bg-sky-500/10 text-sky-600'
                                          : 'bg-amber-500/10 text-amber-600'
                                "
                            >
                                {{ record.action }}
                            </Badge>
                            <span class="text-sm font-medium">
                                {{ record.offense }}
                            </span>
                            <Badge variant="outline">
                                {{ record.offense_level }}
                            </Badge>
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Incident {{ record.incident_date }}
                            <template v-if="record.effective_on">
                                · effective {{ record.effective_on }}
                            </template>
                            <template v-if="record.issued_by">
                                · filed by {{ record.issued_by }}
                            </template>
                        </p>
                    </div>
                    <div class="flex items-center gap-1">
                        <!--
                            Whether the employee has seen it. The reason the
                            column exists: an unacknowledged sanction is one
                            nobody can prove was received.
                        -->
                        <Badge
                            v-if="record.is_acknowledged"
                            variant="secondary"
                            class="bg-emerald-500/10 text-emerald-600"
                        >
                            Acknowledged {{ record.acknowledged_at }}
                        </Badge>
                        <Badge v-else variant="outline">
                            Not yet acknowledged
                        </Badge>
                        <Badge
                            v-if="record.expects_reply && !record.reply"
                            variant="outline"
                            class="border-amber-500/40 text-amber-600"
                        >
                            Awaiting reply
                        </Badge>
                        <Button
                            v-if="record.can_edit"
                            type="button"
                            variant="ghost"
                            size="icon"
                            title="Edit"
                            aria-label="Edit record"
                            @click="openEdit(record)"
                        >
                            <Pencil class="h-4 w-4" />
                        </Button>
                        <Button
                            v-if="record.can_edit"
                            type="button"
                            variant="ghost"
                            size="icon"
                            title="Delete"
                            aria-label="Delete record"
                            @click="remove(record)"
                        >
                            <Trash2 class="h-4 w-4 text-destructive" />
                        </Button>
                    </div>
                </div>

                <p
                    v-if="record.description"
                    class="mt-2 text-sm whitespace-pre-line"
                >
                    {{ record.description }}
                </p>
                <p
                    v-if="record.corrective_action"
                    class="mt-2 rounded-md bg-muted/60 p-2 text-sm whitespace-pre-line"
                >
                    <span class="font-medium">Expected: </span>
                    {{ record.corrective_action }}
                </p>

                <!--
                    THE EMPLOYEE'S REPLY. Read-only for everyone: once sent it
                    is evidence, so there is no remove button here.
                -->
                <div
                    v-if="record.reply"
                    class="mt-3 space-y-2 rounded-md border border-emerald-500/30 bg-emerald-500/5 p-3"
                >
                    <p class="text-xs font-semibold text-emerald-700">
                        Employee's reply · sent {{ record.reply.sent_at }}
                    </p>
                    <a
                        v-for="file in record.reply.files"
                        :key="file.id"
                        :href="
                            disciplinaryAttachments.show.url([
                                record.id,
                                file.id,
                            ])
                        "
                        @click="openFile($event, record.id, file)"
                        class="flex items-center gap-3 rounded-md border bg-background p-2 transition hover:bg-muted/60"
                    >
                        <FileText
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                        <span class="min-w-0 flex-1 truncate text-sm">
                            {{ file.name }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ formatSize(file.size) }}
                        </span>
                        <Eye
                            v-if="file.preview_kind !== 'none'"
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                        <Download
                            v-else
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                    </a>

                    <!-- HR'S CONCLUSION -->
                    <div
                        v-if="record.review"
                        class="rounded-md border bg-background p-2 text-sm"
                    >
                        <p>
                            <span class="font-medium">
                                {{ record.review.outcome_label }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                · reviewed {{ record.review.reviewed_at }}
                                <template v-if="record.review.reviewed_by">
                                    by {{ record.review.reviewed_by }}
                                </template>
                            </span>
                        </p>
                        <p
                            v-if="record.review.note"
                            class="mt-1 whitespace-pre-line text-muted-foreground"
                        >
                            {{ record.review.note }}
                        </p>
                    </div>

                    <form
                        v-else-if="reviewingFor === record.id"
                        class="grid gap-2 rounded-md border bg-background p-3"
                        @submit.prevent="saveReview(record.id)"
                    >
                        <div class="grid gap-1.5">
                            <Label :for="`outcome-${record.id}`">Outcome</Label>
                            <Select v-model="reviewForm.outcome">
                                <SelectTrigger :id="`outcome-${record.id}`">
                                    <SelectValue
                                        placeholder="Choose an outcome"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in options.outcomes"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="reviewForm.errors.outcome" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label :for="`review-note-${record.id}`">
                                Note to the employee (optional)
                            </Label>
                            <textarea
                                :id="`review-note-${record.id}`"
                                v-model="reviewForm.note"
                                rows="2"
                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            />
                            <InputError :message="reviewForm.errors.note" />
                        </div>
                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="
                                    reviewForm.processing || !reviewForm.outcome
                                "
                            >
                                Save review
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                @click="reviewingFor = null"
                            >
                                Cancel
                            </Button>
                        </div>
                    </form>

                    <Button
                        v-else-if="record.can_review"
                        type="button"
                        size="sm"
                        variant="outline"
                        @click="startReview(record.id)"
                    >
                        <ClipboardCheck class="h-4 w-4" />
                        Review reply
                    </Button>
                    <p v-else class="text-xs text-muted-foreground">
                        Awaiting HR's review.
                    </p>
                </div>

                <!-- FILES -->
                <div class="mt-3 space-y-2">
                    <a
                        v-for="attachment in record.attachments"
                        :key="attachment.id"
                        :href="
                            disciplinaryAttachments.show.url([
                                record.id,
                                attachment.id,
                            ])
                        "
                        @click="openFile($event, record.id, attachment)"
                        class="flex items-center gap-3 rounded-md border p-2 transition hover:bg-muted/60"
                    >
                        <FileText
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm">
                                {{ attachment.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ attachment.original_name }} ·
                                {{ formatSize(attachment.size) }}
                            </p>
                        </div>
                        <Eye
                            v-if="attachment.preview_kind !== 'none'"
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                        <Download
                            v-else
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                        <Button
                            v-if="record.can_edit"
                            type="button"
                            variant="ghost"
                            size="icon"
                            title="Remove file"
                            aria-label="Remove file"
                            @click.prevent.stop="
                                removeAttachment(
                                    record.id,
                                    attachment.id,
                                    attachment.name,
                                )
                            "
                        >
                            <Trash2 class="h-4 w-4 text-destructive" />
                        </Button>
                    </a>

                    <div
                        v-if="uploadingFor === record.id"
                        class="flex flex-wrap items-end gap-2 rounded-md border border-dashed p-3"
                    >
                        <div class="grid gap-1.5">
                            <Label class="text-xs">Label (optional)</Label>
                            <Input
                                v-model="attachmentTitle"
                                class="w-56"
                                placeholder="Signed Notice to Explain"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label class="text-xs">File</Label>
                            <Input
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                class="w-72"
                                @change="onFilePicked"
                            />
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            :disabled="!attachmentFile"
                            @click="uploadAttachment(record.id)"
                        >
                            Upload
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            @click="uploadingFor = null"
                        >
                            Cancel
                        </Button>
                    </div>
                    <Button
                        v-else-if="record.can_edit"
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="uploadingFor = record.id"
                    >
                        <Paperclip class="h-4 w-4" />
                        Attach a scanned copy
                    </Button>
                </div>
            </li>
        </ul>

        <!-- FILE / EDIT -->
        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingId === null
                                ? 'File a disciplinary record'
                                : 'Edit disciplinary record'
                        }}
                    </DialogTitle>
                </DialogHeader>

                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="incident_date">Incident date</Label>
                            <Input
                                id="incident_date"
                                v-model="form.incident_date"
                                type="date"
                            />
                            <InputError :message="form.errors.incident_date" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="effective_on">
                                Effective (optional)
                            </Label>
                            <Input
                                id="effective_on"
                                v-model="form.effective_on"
                                type="date"
                            />
                            <InputError :message="form.errors.effective_on" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="offense">Offense</Label>
                            <Select v-model="form.offense">
                                <SelectTrigger id="offense">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in options.offenses"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.offense" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="offense_level">Which offense</Label>
                            <Select v-model="form.offense_level">
                                <SelectTrigger id="offense_level">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in options.levels"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.offense_level" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="action">Action taken</Label>
                            <Select v-model="form.action">
                                <SelectTrigger id="action">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in options.actions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.action" />
                        </div>
                        <div v-if="isSuspension" class="grid gap-1.5">
                            <Label for="suspension_length">Length</Label>
                            <Select v-model="form.suspension_length">
                                <SelectTrigger id="suspension_length">
                                    <SelectValue
                                        placeholder="Choose a length"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in options.suspension_lengths"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="form.errors.suspension_length"
                            />
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="description">
                            Summary
                            <span
                                v-if="isDocumented"
                                class="font-normal text-muted-foreground"
                            >
                                (optional, a document is attached)
                            </span>
                        </Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            placeholder="One line is enough, e.g. Late six times in July."
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="corrective_action">
                            What is expected now (optional)
                        </Label>
                        <textarea
                            id="corrective_action"
                            v-model="form.corrective_action"
                            rows="3"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                        <InputError :message="form.errors.corrective_action" />
                    </div>

                    <div v-if="editingId === null" class="grid gap-1.5">
                        <Label for="record_files">
                            Attach files (optional)
                        </Label>
                        <Input
                            id="record_files"
                            :key="fileInputKey"
                            type="file"
                            multiple
                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            @change="onRecordFilesPicked"
                        />
                        <p class="text-xs text-muted-foreground">
                            Signed notices or scans. PDF, JPG, PNG or Word, up
                            to 5 files, 10 MB each.
                        </p>
                        <InputError :message="recordFilesError" />
                    </div>

                    <div v-if="editingId === null" class="grid gap-1.5">
                        <Label>Email CC</Label>
                        <p class="text-xs text-muted-foreground">
                            The employee is emailed that a record was filed,
                            with these addresses copied. The email names the
                            action and date only.
                        </p>
                        <template v-if="canEditCc">
                            <div
                                v-for="(_, index) in form.cc_emails"
                                :key="index"
                                class="flex items-center gap-2"
                            >
                                <Input
                                    v-model="form.cc_emails[index]"
                                    type="email"
                                    placeholder="name@corepathbpo.com"
                                    :aria-label="`CC address ${index + 1}`"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    title="Remove"
                                    aria-label="Remove address"
                                    @click="form.cc_emails.splice(index, 1)"
                                >
                                    <X class="h-4 w-4" />
                                </Button>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                class="w-fit"
                                @click="form.cc_emails.push('')"
                            >
                                <Plus class="h-4 w-4" />
                                Add address
                            </Button>
                        </template>
                        <p v-else class="text-sm">
                            {{
                                form.cc_emails.length
                                    ? form.cc_emails.join(', ')
                                    : 'Nobody is copied.'
                            }}
                        </p>
                        <InputError :message="ccError" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="dialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ editingId === null ? 'File record' : 'Save' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>
        <DisciplinaryFilePreview
            v-model:open="previewOpen"
            :record-id="previewRecordId"
            :file="previewFile"
        />
    </div>
</template>

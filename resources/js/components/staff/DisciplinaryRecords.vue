<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import {
    Download,
    FileText,
    Paperclip,
    Pencil,
    Plus,
    ShieldAlert,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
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
    suspension_days: number | null;
    description: string;
    corrective_action: string | null;
    effective_on: string | null;
    issued_by: string | null;
    issued_on: string | null;
    acknowledged_at: string | null;
    is_acknowledged: boolean;
    attachments: {
        id: number;
        name: string;
        original_name: string;
        size: number;
    }[];
    /** The values behind the labels, for the edit form. HR's payload only. */
    form: {
        incident_date: string;
        offense: string;
        offense_level: string;
        action: string;
        suspension_days: number | null;
        description: string;
        corrective_action: string | null;
        effective_on: string | null;
    };
};

type Option = { value: string; label: string };

const props = defineProps<{
    records: DisciplinaryRecordRow[];
    options: { offenses: Option[]; levels: Option[]; actions: Option[] };
    /** admin/staff/{employee}/disciplinary-records */
    baseUrl: string;
}>();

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
    suspension_days: '' as string | number,
    description: '',
    corrective_action: '',
    effective_on: '',
    files: [] as File[],
});

/** Bumped to clear the native file input, which v-model cannot reset. */
const fileInputKey = ref(0);

/** Days only belong to a suspension; the server refuses them on anything else. */
const isSuspension = computed(() => form.action === 'suspension');

function openCreate(): void {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    fileInputKey.value++;
    dialogOpen.value = true;
}

function openEdit(record: DisciplinaryRecordRow): void {
    editingId.value = record.id;
    form.clearErrors();
    form.incident_date = record.form.incident_date;
    form.effective_on = record.form.effective_on ?? '';
    form.offense = record.form.offense;
    form.offense_level = record.form.offense_level;
    form.action = record.form.action;
    form.suspension_days = record.form.suspension_days ?? '';
    form.description = record.form.description;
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

    // Days are left out entirely rather than sent empty: the server prohibits
    // the field on anything that is not a suspension.
    form.transform((data) => ({
        ...data,
        suspension_days: isSuspension.value ? data.suspension_days : null,
        // Files only go up with a new record; an edit attaches them per record.
        files: editingId.value === null ? data.files : [],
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
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Disciplinary Records
                </h2>
                <!--
                    Said plainly on the screen where the records are written, so
                    nobody has to guess how far this travels.
                -->
                <p class="mt-1 text-xs text-muted-foreground">
                    Visible to this employee and to HR only.
                </p>
            </div>
            <Button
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
                        <Button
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

                <p class="mt-2 text-sm whitespace-pre-line">
                    {{ record.description }}
                </p>
                <p
                    v-if="record.corrective_action"
                    class="mt-2 rounded-md bg-muted/60 p-2 text-sm whitespace-pre-line"
                >
                    <span class="font-medium">Expected: </span>
                    {{ record.corrective_action }}
                </p>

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
                        <Download
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            title="Remove file"
                            aria-label="Remove file"
                            @click.prevent="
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
                        v-else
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
                            <Label for="suspension_days">Days</Label>
                            <Input
                                id="suspension_days"
                                v-model="form.suspension_days"
                                type="number"
                                min="1"
                            />
                            <InputError
                                :message="form.errors.suspension_days"
                            />
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="description">What happened</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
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
                            rows="2"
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
    </div>
</template>

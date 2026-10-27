<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    Download,
    Eye,
    FileText,
    Printer,
    Send,
    ShieldAlert,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import DisciplinaryFilePreview from '@/components/staff/DisciplinaryFilePreview.vue';
import type { PreviewableFile } from '@/components/staff/DisciplinaryFilePreview.vue';
import DisciplinaryNoticeDetails from '@/components/staff/DisciplinaryNoticeDetails.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as disciplinaryRecords from '@/routes/disciplinary-records';
import * as disciplinaryAttachments from '@/routes/disciplinary-records/attachments';

type Attachment = {
    id: number;
    name: string;
    original_name: string;
    size: number;
    preview_kind: string;
    /** When the employee confirmed receiving it; HR's files only. */
    acknowledged_at?: string | null;
};

type Record = {
    id: number;
    incident_date: string;
    /** The Notice to Explain's sections, as labels; empty when not filled. */
    control_number: string | null;
    incident_location: string | null;
    evidence: string[];
    reference_details: string | null;
    probable_violations: string[];
    policy_provisions: string | null;
    probable_penalty: string | null;
    offense: string;
    action: string;
    tone: string;
    description: string | null;
    corrective_action: string | null;
    effective_on: string | null;
    issued_by: string | null;
    issued_on: string | null;
    acknowledged_at: string | null;
    is_acknowledged: boolean;
    /** HR has decided and the employee has not yet confirmed receiving it. */
    awaits_decision_acknowledgement: boolean;
    /** HR's files the employee has not yet confirmed receiving. */
    unacknowledged_files: number;
    attachments: Attachment[];
    /** Whether this record asks for a written explanation. */
    expects_reply: boolean;
    /** The explanation as sent; null until it is. */
    reply: {
        sent_at: string;
        files: Attachment[];
    } | null;
    /** HR's conclusion on the reply; null until given. */
    review: {
        outcome: string;
        outcome_label: string;
        note: string | null;
        reviewed_at: string;
        reviewed_by: string | null;
        /** When the employee confirmed receiving the decision. */
        acknowledged_at: string | null;
    } | null;
};

const props = defineProps<{
    records: Record[];
    unacknowledged: number;
}>();

const { confirm } = useConfirm();

const readingId = ref<number | null>(null);
const dialogOpen = ref(false);

/** Read from props so the dialog shows the reply the moment it is saved. */
const reading = computed<Record | null>(
    () => props.records.find((record) => record.id === readingId.value) ?? null,
);

const awaitingReply = computed(
    () =>
        props.records.filter((record) => record.expects_reply && !record.reply)
            .length,
);

const replyForm = useForm({
    files: [] as File[],
});

/** Bumped to clear the native file input, which v-model cannot reset. */
const fileInputKey = ref(0);

function open(record: Record): void {
    readingId.value = record.id;
    replyForm.reset();
    replyForm.clearErrors();
    fileInputKey.value++;
    dialogOpen.value = true;
}

/**
 * Confirming they have seen it.
 *
 * A button rather than something that happens on opening: unlike an
 * announcement, this is evidence that a decision was received, and evidence
 * should be something the person actually did.
 */
function acknowledge(record: Record): void {
    router.post(
        disciplinaryRecords.acknowledge.url(record.id),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        },
    );
}

/**
 * Confirming they have received HR's decision -- the second of the twin
 * notices, asked for the same way as the first.
 */
function acknowledgeDecision(record: Record): void {
    router.post(
        disciplinaryRecords.acknowledgeDecision.url(record.id),
        {},
        { preserveScroll: true, preserveState: true },
    );
}

/**
 * Confirming they have received a file HR added after the notice was
 * acknowledged: a signed decision, a scanned copy.
 */
function acknowledgeFile(record: Record, attachment: Attachment): void {
    router.post(
        disciplinaryAttachments.acknowledge.url([record.id, attachment.id]),
        {},
        { preserveScroll: true, preserveState: true },
    );
}

function onReplyFilesPicked(event: Event): void {
    const input = event.target as HTMLInputElement;
    replyForm.files = Array.from(input.files ?? []);
}

/** The first message among the files[] rules, keyed per index by Laravel. */
const replyFilesError = computed(
    () =>
        replyForm.errors.files ??
        Object.entries(replyForm.errors).find(([key]) =>
            key.startsWith('files.'),
        )?.[1],
);

async function sendReply(record: Record): Promise<void> {
    const ok = await confirm({
        title: 'Send your reply?',
        message:
            'Your reply cannot be changed once it is sent. Your supervisor and HR will be told it has arrived.',
        confirmLabel: 'Send reply',
    });

    if (!ok) {
        return;
    }

    // Failures are said out loud: a reply that silently does not arrive leaves
    // the employee unable to tell whether they have answered.
    replyForm.post(disciplinaryRecords.reply.url(record.id), {
        preserveScroll: true,
        preserveState: true,
        forceFormData: true,
        onHttpException: (response) => {
            toast.error(
                response.status === 413
                    ? 'Your files are too large to send. Please send smaller files.'
                    : 'Your reply could not be sent. Please try again, or tell HR if it keeps failing.',
            );

            return false;
        },
        onNetworkError: () => {
            toast.error(
                'Your reply could not be sent. Check your connection and try again.',
            );
        },
    });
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

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Disciplinary Records',
                href: disciplinaryRecords.index(),
            },
        ],
    },
});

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
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head title="Disciplinary Records" />

        <PageHeader
            title="Disciplinary Records"
            description="Records kept on your conduct. Only you, your supervisor, HR and admins can see these."
        />

        <!--
            Said once at the top rather than on every record: what needs doing,
            if anything does.
        -->
        <Card
            v-if="unacknowledged > 0 || awaitingReply > 0"
            class="border-amber-500/40 bg-amber-500/5"
        >
            <CardContent class="flex flex-wrap items-center gap-3 py-4">
                <ShieldAlert class="h-5 w-5 shrink-0 text-amber-600" />
                <div class="space-y-1 text-sm">
                    <p v-if="awaitingReply > 0">
                        {{ awaitingReply }}
                        {{
                            awaitingReply === 1
                                ? 'record needs'
                                : 'records need'
                        }}
                        your written explanation. Open each one to send it.
                    </p>
                    <p v-if="unacknowledged > 0">
                        {{ unacknowledged }}
                        {{
                            unacknowledged === 1
                                ? 'record needs'
                                : 'records need'
                        }}
                        your acknowledgement. Open each one and confirm you have
                        read it, or read HR's decision on it.
                    </p>
                </div>
            </CardContent>
        </Card>

        <Card v-if="records.length === 0">
            <CardContent class="flex flex-col items-center gap-2 py-16">
                <ShieldAlert class="h-8 w-8 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">
                    You have no disciplinary records.
                </p>
            </CardContent>
        </Card>

        <!-- One card per record. -->
        <button
            v-for="record in records"
            :key="record.id"
            type="button"
            class="w-full cursor-pointer text-left"
            @click="open(record)"
        >
            <Card class="gap-0 transition hover:bg-muted/40">
                <CardContent class="flex flex-col gap-2 py-5">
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
                        <span class="font-medium">{{ record.offense }}</span>
                        <Badge
                            v-if="record.expects_reply && !record.reply"
                            class="bg-primary/10 text-primary"
                        >
                            Reply needed
                        </Badge>
                        <Badge
                            v-else-if="record.reply"
                            variant="secondary"
                            class="bg-emerald-500/10 text-emerald-600"
                        >
                            Replied {{ record.reply.sent_at }}
                        </Badge>
                        <Badge v-if="record.review" variant="outline">
                            {{ record.review.outcome_label }}
                        </Badge>
                        <Badge
                            v-if="!record.is_acknowledged"
                            class="bg-primary/10 text-primary"
                        >
                            Needs your acknowledgement
                        </Badge>
                        <Badge
                            v-else-if="record.awaits_decision_acknowledgement"
                            class="bg-primary/10 text-primary"
                        >
                            Acknowledge the decision
                        </Badge>
                        <Badge
                            v-else-if="record.unacknowledged_files > 0"
                            class="bg-primary/10 text-primary"
                        >
                            New
                            {{
                                record.unacknowledged_files === 1
                                    ? 'document'
                                    : 'documents'
                            }}
                            to acknowledge
                        </Badge>
                    </div>
                    <p
                        v-if="record.description"
                        class="line-clamp-2 text-sm text-muted-foreground"
                    >
                        {{ record.description }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Incident {{ record.incident_date }}
                        <template v-if="record.issued_by">
                            · filed by {{ record.issued_by }}
                        </template>
                        <template v-if="record.attachments.length">
                            · {{ record.attachments.length }}
                            {{
                                record.attachments.length === 1
                                    ? 'document'
                                    : 'documents'
                            }}
                        </template>
                    </p>
                </CardContent>
            </Card>
        </button>

        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent v-if="reading" class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="text-left">
                        {{ reading.action }} — {{ reading.offense }}
                    </DialogTitle>
                    <DialogDescription class="text-left">
                        Incident
                        {{ reading.incident_date }}
                        <template v-if="reading.effective_on">
                            · effective {{ reading.effective_on }}
                        </template>
                        <template v-if="reading.issued_by">
                            · filed by {{ reading.issued_by }}
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <DisciplinaryNoticeDetails :record="reading" />

                <div
                    v-if="reading.description"
                    class="text-sm leading-7 break-words whitespace-pre-line"
                >
                    {{ reading.description }}
                </div>

                <div
                    v-if="reading.corrective_action"
                    class="rounded-md bg-muted/60 p-3 text-sm whitespace-pre-line"
                >
                    <p class="mb-1 font-medium">What is expected now</p>
                    {{ reading.corrective_action }}
                </div>

                <!-- THE NOTICE, printed from the record, ready to sign -->
                <Button as-child variant="outline" class="w-fit">
                    <a
                        :href="disciplinaryRecords.notice.url(reading.id)"
                        target="_blank"
                        rel="noopener"
                    >
                        <Printer class="h-4 w-4" />
                        Notice PDF
                    </a>
                </Button>

                <!-- HR'S DOCUMENTS -->
                <section v-if="reading.attachments.length" class="space-y-2">
                    <h2 class="text-sm font-semibold">Documents</h2>
                    <a
                        v-for="attachment in reading.attachments"
                        :key="attachment.id"
                        :href="
                            disciplinaryAttachments.show.url([
                                reading.id,
                                attachment.id,
                            ])
                        "
                        @click="openFile($event, reading.id, attachment)"
                        class="flex items-center gap-3 rounded-md border p-3 transition hover:bg-muted/60"
                    >
                        <FileText
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">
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
                        <!--
                            A file added after the notice was acknowledged asks
                            for its own receipt. Before then, the footer's
                            button covers every file listed here.
                        -->
                        <Button
                            v-if="
                                reading.is_acknowledged &&
                                !attachment.acknowledged_at
                            "
                            type="button"
                            size="sm"
                            class="shrink-0"
                            @click.prevent.stop="
                                acknowledgeFile(reading, attachment)
                            "
                        >
                            <Check class="h-4 w-4" />
                            Acknowledge
                        </Button>
                    </a>
                </section>

                <!-- YOUR REPLY, AS SENT -->
                <section v-if="reading.reply" class="space-y-2">
                    <h2 class="text-sm font-semibold">
                        Your reply · sent {{ reading.reply.sent_at }}
                    </h2>
                    <a
                        v-for="file in reading.reply.files"
                        :key="file.id"
                        :href="
                            disciplinaryAttachments.show.url([
                                reading.id,
                                file.id,
                            ])
                        "
                        @click="openFile($event, reading.id, file)"
                        class="flex items-center gap-3 rounded-md border p-3 transition hover:bg-muted/60"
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
                        v-if="reading.review"
                        class="rounded-md bg-muted/60 p-3 text-sm"
                    >
                        <p>
                            <span class="font-medium">
                                {{ reading.review.outcome_label }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                · reviewed {{ reading.review.reviewed_at }}
                                <template v-if="reading.review.reviewed_by">
                                    by {{ reading.review.reviewed_by }}
                                </template>
                            </span>
                        </p>
                        <p
                            v-if="reading.review.note"
                            class="mt-1 whitespace-pre-line"
                        >
                            {{ reading.review.note }}
                        </p>
                        <!--
                            The Notice of Decision's receipt. Asked for here,
                            beside the decision, rather than in the footer,
                            which stays the notice's own.
                        -->
                        <p
                            v-if="reading.review.acknowledged_at"
                            class="mt-2 text-xs text-muted-foreground"
                        >
                            Decision acknowledged
                            {{ reading.review.acknowledged_at }}.
                        </p>
                        <div
                            v-else
                            class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-500/40 bg-amber-500/10 p-3"
                        >
                            <p class="text-xs text-muted-foreground">
                                Acknowledging confirms you have received HR's
                                decision. It is not agreement.
                            </p>
                            <Button
                                type="button"
                                class="shrink-0 font-semibold"
                                @click="acknowledgeDecision(reading)"
                            >
                                <Check class="h-4 w-4" />
                                I have received this decision
                            </Button>
                        </div>
                    </div>
                    <p v-else class="text-xs text-muted-foreground">
                        HR has not reviewed your reply yet.
                    </p>
                </section>

                <!-- YOUR REPLY, TO SEND -->
                <form
                    v-else-if="reading.expects_reply"
                    class="space-y-4 rounded-md border border-dashed p-4"
                    @submit.prevent="sendReply(reading)"
                >
                    <!--
                        What the explanation must cover, and by when, is on the
                        Notice to Explain itself; it is not repeated here so the
                        two cannot disagree when the notice changes.
                    -->
                    <h2 class="text-sm font-semibold">Your reply</h2>

                    <div class="grid gap-1.5">
                        <Label for="reply_files">
                            Explanation and supporting documents
                        </Label>
                        <Input
                            id="reply_files"
                            :key="fileInputKey"
                            type="file"
                            multiple
                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            @change="onReplyFilesPicked"
                        />
                        <p class="text-xs text-muted-foreground">
                            Your signed explanation plus any evidence. PDF, JPG,
                            PNG or Word, up to 10 files, 10 MB each.
                        </p>
                        <InputError :message="replyFilesError" />
                    </div>

                    <Button
                        type="submit"
                        :disabled="
                            replyForm.processing || replyForm.files.length === 0
                        "
                    >
                        <template v-if="replyForm.processing">
                            <Spinner />
                            Sending…
                            <template v-if="replyForm.progress">
                                {{ replyForm.progress.percentage }}%
                            </template>
                        </template>
                        <template v-else>
                            <Send class="h-4 w-4" />
                            Send reply
                        </template>
                    </Button>
                </form>

                <!--
                    Until acknowledged, the footer is an amber call to action
                    with a solid button, so it cannot be scrolled past unseen.
                -->
                <DialogFooter
                    class="sm:items-center sm:justify-between"
                    :class="
                        reading.is_acknowledged
                            ? ''
                            : 'rounded-lg border border-amber-500/40 bg-amber-500/10 p-4'
                    "
                >
                    <!--
                        Acknowledging says it was received and read. It is not
                        agreement, and saying so here stops the button being
                        read as a confession.
                    -->
                    <p
                        v-if="reading.is_acknowledged"
                        class="text-sm text-muted-foreground"
                    >
                        Acknowledged {{ reading.acknowledged_at }}.
                    </p>
                    <div v-else class="space-y-1">
                        <p class="text-sm font-medium">
                            Please confirm you have read this record.
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Acknowledging confirms you have read this record. It
                            is not an admission.
                        </p>
                    </div>
                    <Button
                        v-if="!reading.is_acknowledged"
                        type="button"
                        size="lg"
                        class="shrink-0 font-semibold"
                        @click="acknowledge(reading)"
                    >
                        <Check class="h-5 w-5" />
                        I have read this
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>
        <DisciplinaryFilePreview
            v-model:open="previewOpen"
            :record-id="previewRecordId"
            :file="previewFile"
        />
    </div>
</template>

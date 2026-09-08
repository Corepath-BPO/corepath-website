<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    Download,
    ExternalLink,
    FileText,
    MailOpen,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import {
    destroy,
    storeNote,
    update,
} from '@/actions/App/Http/Controllers/Admin/JobApplicationController';
import DocumentFrame from '@/components/DocumentFrame.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import * as applicationDocuments from '@/routes/admin/applications/documents';
import * as adminCareers from '@/routes/admin/careers';

type Note = {
    id: number;
    body: string;
    author: string | null;
    created_at: string | null;
};

type Activity = {
    id: number;
    description: string;
    actor: string;
    notified_applicant: boolean;
    /** Set only on entries that actually sent mail. */
    email_url: string | null;
    happened_at: string | null;
    happened_at_exact: string | null;
};

type SupportingDocument = {
    id: number;
    type: string;
    original_name: string;
    size_kb: number;
    preview: 'pdf' | 'image' | 'none';
};

type ProfessionalReference = {
    id: number;
    name: string;
    relationship: string;
    company: string | null;
    email: string | null;
    phone: string | null;
};

type Application = {
    id: number;
    full_name: string;
    email: string;
    phone: string;
    current_address: string | null;
    preferred_contact: string | null;
    source: string | null;
    source_detail: string | null;
    linkedin_url: string | null;
    portfolio_url: string | null;
    expected_salary: string | null;
    available_from: string | null;
    status: string;
    posting_title: string | null;
    applied_at: string | null;
    fit_score: number | null;
    fit_summary: string | null;
    screening_status: string;
    signature_name: string | null;
    signed_at: string | null;
    declarations: { label: string; accepted: boolean }[];
    documents: SupportingDocument[];
    references: ProfessionalReference[];
    notes: Note[];
    activities: Activity[];
};

const props = defineProps<{
    application: Application;
    statuses: {
        value: string;
        label: string;
        notifies_applicant: boolean;
    }[];
}>();

/**
 * One dialog serves the resume and every supporting document. Word files have
 * no inline preview in any browser, so those keep a download-only link rather
 * than opening an empty frame.
 */
type Preview = {
    title: string;
    subtitle: string;
    url: string;
    kind: 'pdf' | 'image' | 'email';
};

const preview = ref<Preview | null>(null);

/**
 * Browsers open a PDF at its natural page size and letterbox the rest, so a
 * wide frame shows the document as a narrow column in a grey surround. `FitH`
 * is the PDF open parameter for "fit the page to the frame width".
 */
const fitToWidth = (url: string): string => `${url}#view=FitH&toolbar=1`;

const previewResume = (): void => {
    preview.value = {
        title: `${props.application.full_name} — resume`,
        subtitle: [
            `Applied for ${props.application.posting_title ?? 'a role'}`,
            props.application.applied_at,
        ]
            .filter(Boolean)
            .join(' · '),
        url: adminApplications.resume(props.application.id).url,
        kind: 'pdf',
    };
};

const documentUrl = (document: SupportingDocument): string =>
    applicationDocuments.show({
        jobApplication: props.application.id,
        document: document.id,
    }).url;

const { confirm } = useConfirm();

const remove = async (): Promise<void> => {
    const ok = await confirm({
        title: 'Delete this application?',
        // Says what is actually lost: the record and the uploads go together,
        // and neither comes back.
        message: `Delete ${props.application.full_name}'s application? Their resume, supporting documents, references, and notes will be permanently removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy(props.application.id).url);
};

/**
 * Shows the mail exactly as the applicant got it. The server renders it as a
 * bare HTML document and the iframe keeps it that way -- the admin theme has
 * no way into it, so what is on screen is what was sent.
 */
const previewEmail = (activity: Activity): void => {
    if (activity.email_url === null) {
        return;
    }

    preview.value = {
        title: activity.description,
        subtitle: `Sent to ${props.application.email} · ${activity.happened_at_exact ?? ''}`,
        url: activity.email_url,
        kind: 'email',
    };
};

const previewDocument = (document: SupportingDocument): void => {
    if (document.preview === 'none') {
        return;
    }

    preview.value = {
        title: document.type,
        subtitle: `${document.original_name} · ${document.size_kb} KB`,
        url: documentUrl(document),
        kind: document.preview,
    };
};

/**
 * Mirrors the persisted status so a cancelled confirmation snaps the control
 * back to what the record actually says, instead of leaving the select showing
 * a status nobody saved.
 */
const selectedStatus = ref(props.application.status);

watch(
    () => props.application.status,
    (status) => (selectedStatus.value = status),
);

const selectedStatusLabel = computed(
    () =>
        props.statuses.find((s) => s.value === selectedStatus.value)?.label ??
        selectedStatus.value,
);

const changeStatus = async (value: unknown): Promise<void> => {
    if (typeof value !== 'string' || value === props.application.status) {
        return;
    }

    const target = props.statuses.find((s) => s.value === value);

    // Emailing an applicant cannot be taken back, so the reviewer is told
    // exactly who is about to be written to before a mis-click sends it.
    if (target?.notifies_applicant) {
        const ok = await confirm({
            title: `Email the applicant?`,
            message: `Marking ${props.application.full_name} as ${target.label} emails them at ${props.application.email} right away. This cannot be undone.`,
            confirmLabel: `Mark as ${target.label}`,
            destructive: value === 'rejected',
        });

        if (!ok) {
            return;
        }
    }

    selectedStatus.value = value;

    router.put(
        update(props.application.id).url,
        { status: value },
        { preserveScroll: true },
    );
};

const fitScoreClasses = (score: number) => {
    if (score >= 75) {
        return 'text-emerald-600';
    }

    if (score >= 50) {
        return 'text-amber-600';
    }

    return 'text-rose-600';
};

const noteForm = useForm({ body: '' });

const addNote = () => {
    noteForm.post(storeNote(props.application.id).url, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
            { title: 'Applications', href: adminApplications.index() },
        ],
    },
});
</script>

<template>
    <Head :title="application.full_name" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="application.full_name"
            :description="`Applied for ${application.posting_title ?? 'a role'} · ${application.applied_at ?? ''}`"
        >
            <template #actions>
                <!-- The resume card now sits below references, documents, and
                     declarations, so the quickest way to it stays up here. -->
                <Button type="button" @click="previewResume">
                    <FileText class="h-4 w-4" />
                    Preview resume
                </Button>
                <Button type="button" variant="destructive" @click="remove">
                    <Trash2 class="h-4 w-4" />
                    Delete
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">AI fit assessment</h2>
                    <div
                        v-if="
                            application.screening_status === 'completed' &&
                            application.fit_score !== null
                        "
                        class="mt-3 flex items-start gap-4"
                    >
                        <p
                            :class="[
                                'text-3xl font-bold',
                                fitScoreClasses(application.fit_score),
                            ]"
                        >
                            {{ application.fit_score }}%
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ application.fit_summary }}
                        </p>
                    </div>
                    <p
                        v-else-if="
                            application.screening_status === 'pending' ||
                            application.screening_status === 'processing'
                        "
                        class="mt-3 text-sm text-muted-foreground"
                    >
                        Screening in progress…
                    </p>
                    <p v-else class="mt-3 text-sm text-muted-foreground">
                        Automated screening unavailable
                    </p>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Contact</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Email</dt>
                            <dd>{{ application.email }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Phone</dt>
                            <dd>{{ application.phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">LinkedIn</dt>
                            <dd>
                                <a
                                    v-if="application.linkedin_url"
                                    :href="application.linkedin_url"
                                    class="text-primary hover:underline"
                                    target="_blank"
                                    rel="noopener"
                                    >Profile</a
                                ><span v-else>—</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Portfolio</dt>
                            <dd>
                                <a
                                    v-if="application.portfolio_url"
                                    :href="application.portfolio_url"
                                    class="text-primary hover:underline"
                                    target="_blank"
                                    rel="noopener"
                                    >Link</a
                                ><span v-else>—</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Expected salary
                            </dt>
                            <dd>{{ application.expected_salary ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Available from
                            </dt>
                            <dd>{{ application.available_from ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Preferred contact
                            </dt>
                            <dd>{{ application.preferred_contact ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Source</dt>
                            <dd>
                                {{ application.source ?? '—'
                                }}<template v-if="application.source_detail">
                                    — {{ application.source_detail }}
                                </template>
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-muted-foreground">
                                Current address
                            </dt>
                            <dd class="whitespace-pre-line">
                                {{ application.current_address ?? '—' }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">
                        Professional references
                    </h2>
                    <p
                        v-if="application.references.length === 0"
                        class="mt-3 text-sm text-muted-foreground"
                    >
                        No references on file. This application predates the
                        Electronic Employment Application form.
                    </p>
                    <ul v-else class="mt-3 grid gap-3 sm:grid-cols-2">
                        <li
                            v-for="reference in application.references"
                            :key="reference.id"
                            class="rounded-lg border border-sidebar-border/70 p-3 text-sm"
                        >
                            <p class="font-semibold">{{ reference.name }}</p>
                            <p class="text-muted-foreground">
                                {{ reference.relationship
                                }}<template v-if="reference.company">
                                    · {{ reference.company }}
                                </template>
                            </p>
                            <p v-if="reference.email" class="mt-1">
                                <a
                                    :href="`mailto:${reference.email}`"
                                    class="text-primary hover:underline"
                                >
                                    {{ reference.email }}
                                </a>
                            </p>
                            <p
                                v-if="reference.phone"
                                class="text-muted-foreground"
                            >
                                {{ reference.phone }}
                            </p>
                        </li>
                    </ul>
                </div>

                <div
                    v-if="application.documents.length > 0"
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Supporting documents</h2>
                    <ul class="mt-3 space-y-2">
                        <li
                            v-for="document in application.documents"
                            :key="document.id"
                            class="flex items-center justify-between gap-4 rounded-lg border border-sidebar-border/70 px-3 py-2 text-sm"
                        >
                            <span class="min-w-0">
                                <span class="block font-semibold">
                                    {{ document.type }}
                                </span>
                                <span
                                    class="block truncate text-muted-foreground"
                                >
                                    {{ document.original_name }} ·
                                    {{ document.size_kb }} KB
                                </span>
                            </span>
                            <span class="flex shrink-0 gap-2">
                                <!-- Word files have no inline preview in any
                                     browser, so those offer download only
                                     rather than an empty frame. -->
                                <Button
                                    v-if="document.preview !== 'none'"
                                    type="button"
                                    size="sm"
                                    @click="previewDocument(document)"
                                >
                                    <FileText class="h-4 w-4" />
                                    Preview
                                </Button>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    as-child
                                >
                                    <a
                                        :href="documentUrl(document)"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <Download class="h-4 w-4" />
                                        Open
                                    </a>
                                </Button>
                            </span>
                        </li>
                    </ul>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">
                        Declarations and signature
                    </h2>
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                        <li
                            v-for="declaration in application.declarations"
                            :key="declaration.label"
                            class="flex items-center gap-2 text-sm"
                        >
                            <component
                                :is="declaration.accepted ? Check : X"
                                :class="[
                                    'h-4 w-4 shrink-0',
                                    declaration.accepted
                                        ? 'text-emerald-600'
                                        : 'text-muted-foreground',
                                ]"
                            />
                            {{ declaration.label }}
                        </li>
                    </ul>
                    <p
                        v-if="application.signature_name"
                        class="mt-4 border-t border-sidebar-border/70 pt-3 text-sm"
                    >
                        Signed
                        <span class="font-semibold">
                            {{ application.signature_name }}
                        </span>
                        <span class="text-muted-foreground">
                            · {{ application.signed_at }}
                        </span>
                    </p>
                    <p v-else class="mt-4 text-sm text-muted-foreground">
                        Not electronically signed — this application predates
                        the Electronic Employment Application form.
                    </p>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Resume</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <Button type="button" @click="previewResume">
                            <FileText class="h-4 w-4" />
                            Preview resume
                        </Button>
                        <Button type="button" variant="secondary" as-child>
                            <a
                                :href="
                                    adminApplications.resume(application.id).url
                                "
                                target="_blank"
                                rel="noopener"
                            >
                                <ExternalLink class="h-4 w-4" />
                                Open in new tab
                            </a>
                        </Button>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Status</h2>
                    <Select
                        :model-value="selectedStatus"
                        @update:model-value="changeStatus"
                    >
                        <!-- The trigger renders its own label. Left to itself
                             it mirrors the selected item's whole text, which
                             would drag the "emails applicant" badge along with
                             it and read "Shortlistedemails applicant". -->
                        <SelectTrigger class="mt-3 w-full">
                            <SelectValue>{{ selectedStatusLabel }}</SelectValue>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="s in statuses"
                                :key="s.value"
                                :value="s.value"
                                >{{ s.label
                                }}<span
                                    v-if="s.notifies_applicant"
                                    class="ml-2 text-xs text-muted-foreground"
                                    >emails applicant</span
                                ></SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <p class="mt-3 text-xs text-muted-foreground">
                        Reviewing, Shortlisted, Interviewing, and Rejected email
                        the applicant as soon as you set them. Interviewing does
                        not name a time — you still arrange that with them.
                        Hired does not email at all: make that offer yourself.
                    </p>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Internal notes</h2>
                    <form class="mt-3 space-y-2" @submit.prevent="addNote">
                        <textarea
                            v-model="noteForm.body"
                            rows="3"
                            placeholder="Add a private note…"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError :message="noteForm.errors.body" />
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="noteForm.processing"
                            >Add note</Button
                        >
                    </form>
                    <ul class="mt-4 space-y-3">
                        <li
                            v-for="note in application.notes"
                            :key="note.id"
                            class="rounded-lg bg-muted/40 p-3 text-sm"
                        >
                            <p class="whitespace-pre-wrap">{{ note.body }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ note.author ?? 'Someone' }} ·
                                {{ note.created_at }}
                            </p>
                        </li>
                    </ul>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Activity history</h2>
                    <p
                        v-if="application.activities.length === 0"
                        class="mt-3 text-sm text-muted-foreground"
                    >
                        Nothing recorded yet. History starts from the
                        application's next change.
                    </p>
                    <ol v-else class="mt-4 space-y-4">
                        <li
                            v-for="activity in application.activities"
                            :key="activity.id"
                            class="relative pl-5 text-sm"
                        >
                            <!-- Timeline rail: a dot per entry, joined by a
                                 line that stops at the last one. -->
                            <span
                                class="absolute top-1.5 left-0 h-2 w-2 rounded-full"
                                :class="
                                    activity.notified_applicant
                                        ? 'bg-[#7bc043]'
                                        : 'bg-muted-foreground/40'
                                "
                            />
                            <span
                                class="absolute top-4 bottom-[-1rem] left-[3px] w-px bg-border last:hidden"
                            />
                            <p class="leading-snug">
                                {{ activity.description }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ activity.actor }} ·
                                <span
                                    :title="
                                        activity.happened_at_exact ?? undefined
                                    "
                                >
                                    {{ activity.happened_at }}
                                </span>
                                <span
                                    v-if="activity.notified_applicant"
                                    class="text-[#59922f]"
                                >
                                    · applicant emailed
                                </span>
                            </p>
                            <!-- Only on entries that actually sent something,
                                 so the button never offers a mail that never
                                 left. -->
                            <Button
                                v-if="activity.email_url"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="mt-2 h-7"
                                @click="previewEmail(activity)"
                            >
                                <MailOpen class="h-3.5 w-3.5" />
                                View email
                            </Button>
                        </li>
                    </ol>
                </div>
            </div>
        </div>

        <Dialog
            :open="preview !== null"
            @update:open="(open) => (open ? null : (preview = null))"
        >
            <!-- Roughly a page of A4 on screen: the dialog's own `sm:max-w-lg`
                 renders a document as an unreadable column, but stretching to
                 the viewport makes for uncomfortably long lines. Both
                 breakpoints need overriding to change it at all. -->
            <DialogContent
                v-if="preview"
                class="h-[90vh] w-[92vw] max-w-3xl sm:max-w-3xl"
            >
                <div class="flex h-full min-h-0 flex-col gap-4">
                    <DialogHeader>
                        <DialogTitle>{{ preview.title }}</DialogTitle>
                        <DialogDescription>
                            {{ preview.subtitle }}
                        </DialogDescription>
                    </DialogHeader>

                    <!-- Rendered only while open, so a heavy PDF is fetched
                         when a reviewer asks for it rather than on every visit
                         to the page, and released again on close. -->
                    <DocumentFrame
                        v-if="preview.kind === 'pdf'"
                        :src="fitToWidth(preview.url)"
                        :title="preview.title"
                        class="min-h-0 w-full flex-1 rounded-lg border border-sidebar-border/70"
                    />
                    <!-- The mail brings its own background, so the frame gets
                         no styling of its own beyond a border. -->
                    <DocumentFrame
                        v-else-if="preview.kind === 'email'"
                        :src="preview.url"
                        :title="preview.title"
                        :frame-width="640"
                        class="min-h-0 w-full flex-1 rounded-lg border border-sidebar-border/70 bg-white"
                    />
                    <div
                        v-else
                        class="flex min-h-0 flex-1 items-center justify-center overflow-auto rounded-lg border border-sidebar-border/70 bg-muted/30 p-4"
                    >
                        <img
                            :src="preview.url"
                            :alt="preview.title"
                            class="max-h-full max-w-full object-contain"
                        />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="secondary" as-child>
                            <a
                                :href="preview.url"
                                target="_blank"
                                rel="noopener"
                            >
                                <ExternalLink class="h-4 w-4" />
                                Open in new tab
                            </a>
                        </Button>
                    </DialogFooter>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>

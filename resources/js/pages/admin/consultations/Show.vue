<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, MailOpen, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import {
    destroy,
    storeNote,
    update,
} from '@/actions/App/Http/Controllers/Admin/ConsultationController';
import DocumentFrame from '@/components/DocumentFrame.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminConsultations from '@/routes/admin/consultations';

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
    notified_client: boolean;
    /** Set only on entries that actually sent mail. */
    email_url: string | null;
    happened_at: string | null;
    happened_at_exact: string | null;
};

type Consultation = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    company: string | null;
    company_website: string | null;
    industry: string | null;
    employee_count: number | null;
    position_wanted: string | null;
    headcount_wanted: number | null;
    hiring_timeline: string | null;
    preferred_contact_method: string | null;
    preferred_meeting_at: string | null;
    heard_about_us: string | null;
    years_experience: number | null;
    required_skills: string | null;
    required_systems: string | null;
    preferred_schedule: string | null;
    target_start_date: string | null;
    budget_note: string | null;
    attachment_name: string | null;
    request_type: string;
    request_type_label: string;
    message: string;
    status: string;
    owner: string | null;
    assigned_to: number | null;
    follow_up_at: string | null;
    follow_up_label: string | null;
    is_overdue: boolean;
    is_due_today: boolean;
    created_at: string;
    ip_address: string | null;
    requested_at_exact: string | null;
    notes: Note[];
    activities: Activity[];
    booking: {
        starts_at: string;
        minutes: number;
        client_timezone: string;
        client_local: string;
        host: string | null;
        status: string;
        status_label: string;
        join_url: string | null;
        meeting_method: string;
        meeting_method_label: string;
        in_outlook: boolean;
        cancellation_reason: string | null;
    } | null;
};

const props = defineProps<{
    consultation: Consultation;
    statuses: { value: string; label: string }[];
    owners: { id: number; name: string }[];
}>();

const { confirm } = useConfirm();

/**
 * Mirrors the persisted record, so a request still in flight leaves each
 * control showing what the lead actually says rather than what someone hoped
 * it would say.
 */
const selectedStatus = ref(props.consultation.status);
const selectedOwner = ref(
    props.consultation.assigned_to
        ? String(props.consultation.assigned_to)
        : 'unassigned',
);
const followUpAt = ref(props.consultation.follow_up_at ?? '');

watch(
    () => props.consultation,
    (consultation) => {
        selectedStatus.value = consultation.status;
        selectedOwner.value = consultation.assigned_to
            ? String(consultation.assigned_to)
            : 'unassigned';
        followUpAt.value = consultation.follow_up_at ?? '';
    },
);

/** The three fields this page can set, each optional and each nullable. */
type Change = {
    status?: string;
    assigned_to?: number | null;
    follow_up_at?: string | null;
};

const patch = (payload: Change) =>
    router.put(update(props.consultation.id).url, payload, {
        preserveScroll: true,
    });

const changeStatus = (value: unknown): void => {
    if (typeof value !== 'string' || value === props.consultation.status) {
        return;
    }

    selectedStatus.value = value;
    patch({ status: value });
};

const changeOwner = (value: unknown): void => {
    if (typeof value !== 'string') {
        return;
    }

    const ownerId = value === 'unassigned' ? null : Number(value);

    if (ownerId === props.consultation.assigned_to) {
        return;
    }

    selectedOwner.value = value;
    patch({ assigned_to: ownerId });
};

const changeFollowUp = (): void => {
    patch({ follow_up_at: followUpAt.value === '' ? null : followUpAt.value });
};

const statusLabel = (status: string): string =>
    props.statuses.find((s) => s.value === status)?.label ?? status;

/**
 * Shows the mail exactly as the client got it. The server renders it as a bare
 * HTML document and the iframe keeps it that way -- the admin theme has no way
 * into it, so what is on screen is what was sent.
 */
const emailPreview = ref<Activity | null>(null);

const previewEmail = (activity: Activity): void => {
    if (activity.email_url !== null) {
        emailPreview.value = activity;
    }
};

const noteForm = useForm({ body: '' });

const addNote = (): void => {
    noteForm.post(storeNote(props.consultation.id).url, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
};

const remove = async (): Promise<void> => {
    const ok = await confirm({
        title: 'Delete consultation?',
        message: `Delete ${props.consultation.name}'s request? Their message, notes, and history will be permanently removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(props.consultation.id));
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Consultations', href: adminConsultations.index() },
        ],
    },
});
</script>

<template>
    <Head :title="consultation.name" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="consultation.name"
            :description="`Requested a consultation · ${consultation.created_at}`"
        >
            <template #actions>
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
                    <h2 class="text-sm font-semibold">What they asked for</h2>
                    <p class="mt-3 text-sm leading-6 whitespace-pre-line">
                        {{ consultation.message || '—' }}
                    </p>
                </div>

                <div
                    v-if="consultation.booking"
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold">Booked call</h2>
                        <Badge
                            :variant="
                                consultation.booking.status === 'cancelled'
                                    ? 'destructive'
                                    : 'default'
                            "
                        >
                            {{ consultation.booking.status_label }}
                        </Badge>
                    </div>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">When</dt>
                            <dd>
                                {{ consultation.booking.starts_at }} ·
                                {{ consultation.booking.minutes }} min
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Their local time
                            </dt>
                            <dd>
                                {{ consultation.booking.client_local }}
                                <span class="text-muted-foreground">
                                    ({{ consultation.booking.client_timezone }})
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Host</dt>
                            <dd>{{ consultation.booking.host ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Meeting</dt>
                            <dd
                                v-if="
                                    consultation.booking.meeting_method ===
                                    'phone'
                                "
                            >
                                Phone call — call
                                <a
                                    :href="`tel:${consultation.phone}`"
                                    class="text-primary hover:underline"
                                    >{{ consultation.phone }}</a
                                >
                            </dd>
                            <dd v-else>
                                <a
                                    v-if="consultation.booking.join_url"
                                    :href="consultation.booking.join_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="text-primary hover:underline"
                                    >Join Teams meeting</a
                                >
                                <span v-else class="text-muted-foreground">
                                    {{
                                        consultation.booking.in_outlook
                                            ? 'In the host’s Outlook calendar'
                                            : 'Invite sent by email (.ics)'
                                    }}
                                </span>
                            </dd>
                        </div>
                        <div
                            v-if="consultation.booking.cancellation_reason"
                            class="sm:col-span-2"
                        >
                            <dt class="text-muted-foreground">Reason given</dt>
                            <dd class="whitespace-pre-line">
                                {{ consultation.booking.cancellation_reason }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Contact</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Email</dt>
                            <dd>
                                <a
                                    :href="`mailto:${consultation.email}`"
                                    class="text-primary hover:underline"
                                    >{{ consultation.email }}</a
                                >
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Phone</dt>
                            <dd>{{ consultation.phone ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Company</dt>
                            <dd>{{ consultation.company ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Roles they asked about
                            </dt>
                            <dd>{{ consultation.position_wanted ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Asked for</dt>
                            <dd>{{ consultation.request_type_label }}</dd>
                        </div>
                        <div v-if="consultation.company_website">
                            <dt class="text-muted-foreground">Website</dt>
                            <dd>{{ consultation.company_website }}</dd>
                        </div>
                        <div v-if="consultation.industry">
                            <dt class="text-muted-foreground">Industry</dt>
                            <dd>{{ consultation.industry }}</dd>
                        </div>
                        <div v-if="consultation.employee_count">
                            <dt class="text-muted-foreground">Company size</dt>
                            <dd>{{ consultation.employee_count }} employees</dd>
                        </div>
                        <div v-if="consultation.headcount_wanted">
                            <dt class="text-muted-foreground">Seats wanted</dt>
                            <dd>{{ consultation.headcount_wanted }}</dd>
                        </div>
                        <div v-if="consultation.hiring_timeline">
                            <dt class="text-muted-foreground">
                                Wants to start
                            </dt>
                            <dd>{{ consultation.hiring_timeline }}</dd>
                        </div>
                        <div v-if="consultation.years_experience !== null">
                            <dt class="text-muted-foreground">Experience</dt>
                            <dd>{{ consultation.years_experience }} years</dd>
                        </div>
                        <div v-if="consultation.preferred_schedule">
                            <dt class="text-muted-foreground">Schedule</dt>
                            <dd>{{ consultation.preferred_schedule }}</dd>
                        </div>
                        <div v-if="consultation.target_start_date">
                            <dt class="text-muted-foreground">Target start</dt>
                            <dd>{{ consultation.target_start_date }}</dd>
                        </div>
                        <div v-if="consultation.budget_note">
                            <dt class="text-muted-foreground">Budget</dt>
                            <dd>{{ consultation.budget_note }}</dd>
                        </div>
                        <div v-if="consultation.required_skills">
                            <dt class="text-muted-foreground">Skills needed</dt>
                            <dd>{{ consultation.required_skills }}</dd>
                        </div>
                        <div v-if="consultation.required_systems">
                            <dt class="text-muted-foreground">Systems</dt>
                            <dd>{{ consultation.required_systems }}</dd>
                        </div>
                        <div v-if="consultation.preferred_contact_method">
                            <dt class="text-muted-foreground">
                                Prefers to be reached by
                            </dt>
                            <dd>
                                {{ consultation.preferred_contact_method }}
                            </dd>
                        </div>
                        <div
                            v-if="
                                consultation.preferred_meeting_at &&
                                !consultation.booking
                            "
                        >
                            <dt class="text-muted-foreground">Wants to meet</dt>
                            <dd>{{ consultation.preferred_meeting_at }}</dd>
                        </div>
                        <div v-if="consultation.heard_about_us">
                            <dt class="text-muted-foreground">
                                Heard about us via
                            </dt>
                            <dd>{{ consultation.heard_about_us }}</dd>
                        </div>
                        <div v-if="consultation.attachment_name">
                            <dt class="text-muted-foreground">Attached</dt>
                            <dd>{{ consultation.attachment_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Received</dt>
                            <dd>
                                {{ consultation.requested_at_exact ?? '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Submitted from
                            </dt>
                            <dd>{{ consultation.ip_address ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Internal notes</h2>
                    <form class="mt-3 space-y-2" @submit.prevent="addNote">
                        <Textarea
                            v-model="noteForm.body"
                            rows="3"
                            placeholder="What was said on the call, what they actually need…"
                        />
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
                            v-for="note in consultation.notes"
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
            </div>

            <div class="space-y-6">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Pipeline</h2>

                    <Label class="mt-4 block text-xs text-muted-foreground"
                        >Status</Label
                    >
                    <Select
                        :model-value="selectedStatus"
                        @update:model-value="changeStatus"
                    >
                        <SelectTrigger class="mt-1 w-full">
                            <SelectValue>{{
                                statusLabel(selectedStatus)
                            }}</SelectValue>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="s in statuses"
                                :key="s.value"
                                :value="s.value"
                                >{{ s.label }}</SelectItem
                            >
                        </SelectContent>
                    </Select>

                    <Label class="mt-4 block text-xs text-muted-foreground"
                        >Owner</Label
                    >
                    <Select
                        :model-value="selectedOwner"
                        @update:model-value="changeOwner"
                    >
                        <SelectTrigger class="mt-1 w-full">
                            <SelectValue>{{
                                consultation.owner ?? 'Unassigned'
                            }}</SelectValue>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="unassigned"
                                >Unassigned</SelectItem
                            >
                            <SelectItem
                                v-for="owner in owners"
                                :key="owner.id"
                                :value="String(owner.id)"
                                >{{ owner.name }}</SelectItem
                            >
                        </SelectContent>
                    </Select>

                    <Label
                        for="follow-up"
                        class="mt-4 block text-xs text-muted-foreground"
                        >Next follow-up</Label
                    >
                    <Input
                        id="follow-up"
                        v-model="followUpAt"
                        type="date"
                        class="mt-1"
                        @change="changeFollowUp"
                    />
                    <Badge
                        v-if="consultation.is_overdue"
                        variant="destructive"
                        class="mt-2"
                        >Overdue</Badge
                    >
                    <Badge
                        v-else-if="consultation.is_due_today"
                        variant="secondary"
                        class="mt-2"
                        >Due today</Badge
                    >

                    <p class="mt-4 text-xs text-muted-foreground">
                        Status and owner are internal. Nothing on this page
                        emails the client — reply to them yourself and record
                        what you said in the notes.
                    </p>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Activity history</h2>
                    <p
                        v-if="consultation.activities.length === 0"
                        class="mt-3 text-sm text-muted-foreground"
                    >
                        Nothing recorded yet. History starts from this lead's
                        next change.
                    </p>
                    <ol v-else class="mt-4 space-y-4">
                        <li
                            v-for="activity in consultation.activities"
                            :key="activity.id"
                            class="relative pl-5 text-sm"
                        >
                            <!-- Timeline rail: a dot per entry, joined by a
                                 line that stops at the last one. Entries that
                                 reached the client are marked, because those
                                 are the ones that cannot be taken back. -->
                            <span
                                class="absolute top-1.5 left-0 h-2 w-2 rounded-full"
                                :class="
                                    activity.notified_client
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
                                    v-if="activity.notified_client"
                                    class="text-[#59922f]"
                                >
                                    · client emailed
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
            :open="emailPreview !== null"
            @update:open="(open) => (open ? null : (emailPreview = null))"
        >
            <!-- Roughly a page on screen: the dialog's own `sm:max-w-lg` renders
                 an email as an unreadable column, but stretching to the viewport
                 makes for uncomfortably long lines. Both breakpoints need
                 overriding to change it at all. -->
            <DialogContent
                v-if="emailPreview"
                class="h-[90vh] w-[92vw] max-w-3xl sm:max-w-3xl"
            >
                <div class="flex h-full min-h-0 flex-col gap-4">
                    <DialogHeader>
                        <DialogTitle>{{
                            emailPreview.description
                        }}</DialogTitle>
                        <DialogDescription>
                            Sent to {{ consultation.email }} ·
                            {{ emailPreview.happened_at_exact }}
                        </DialogDescription>
                    </DialogHeader>

                    <!-- The mail brings its own background, so the frame gets
                         no styling of its own beyond a border. Rendered only
                         while open, so it is fetched when someone asks for it
                         rather than on every visit to the page. -->
                    <DocumentFrame
                        :src="emailPreview.email_url ?? undefined"
                        :title="emailPreview.description"
                        :frame-width="640"
                        class="min-h-0 w-full flex-1 rounded-lg border border-sidebar-border/70 bg-white"
                    />

                    <DialogFooter>
                        <Button type="button" variant="secondary" as-child>
                            <a
                                :href="emailPreview.email_url ?? undefined"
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

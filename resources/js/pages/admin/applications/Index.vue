<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { FileText, Trash2, Users } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import {
    destroy,
    update,
} from '@/actions/App/Http/Controllers/Admin/JobApplicationController';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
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

type Application = {
    id: number;
    full_name: string;
    email: string;
    posting_title: string | null;
    status: string;
    applied_at: string | null;
    fit_score: number | null;
    screening_status: string;
};

const props = defineProps<{
    applications: Application[];
    postings: { id: number; title: string }[];
    statuses: {
        value: string;
        label: string;
        notifies_applicant: boolean;
    }[];
    filters: { status: string | null; posting: number | null };
}>();

const statusFilter = ref(props.filters.status ?? 'all');
const postingFilter = ref(
    props.filters.posting ? String(props.filters.posting) : 'all',
);

const applyFilters = () => {
    router.get(
        adminApplications.index().url,
        {
            status:
                statusFilter.value === 'all' ? undefined : statusFilter.value,
            posting:
                postingFilter.value === 'all' ? undefined : postingFilter.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const { confirm } = useConfirm();

const remove = async (application: Application): Promise<void> => {
    const ok = await confirm({
        title: 'Delete this application?',
        // Names what goes with it, so nobody discovers afterwards that the
        // uploads went too.
        message: `Delete ${application.full_name}'s application? Their resume, supporting documents, references, and notes will be permanently removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy(application.id).url, { preserveScroll: true });
};

/**
 * Mirrors each row's persisted status, so a cancelled confirmation snaps that
 * row's select back to what the record actually says rather than leaving it
 * showing a status nobody saved.
 */
const selectedStatuses = ref<Record<number, string>>({});

watch(
    () => props.applications,
    (applications) => {
        selectedStatuses.value = Object.fromEntries(
            applications.map((a) => [a.id, a.status]),
        );
    },
    { immediate: true },
);

const statusLabel = (status: string): string =>
    props.statuses.find((s) => s.value === status)?.label ?? status;

const changeStatus = async (
    application: Application,
    value: unknown,
): Promise<void> => {
    if (typeof value !== 'string' || value === application.status) {
        return;
    }

    const target = props.statuses.find((s) => s.value === value);

    // Emailing an applicant cannot be taken back, so the reviewer is told
    // exactly who is about to be written to before a mis-click sends it.
    if (target?.notifies_applicant) {
        const ok = await confirm({
            title: 'Email the applicant?',
            message: `Marking ${application.full_name} as ${target.label} emails them at ${application.email} right away. This cannot be undone.`,
            confirmLabel: `Mark as ${target.label}`,
            destructive: value === 'rejected',
        });

        if (!ok) {
            selectedStatuses.value[application.id] = application.status;

            return;
        }
    }

    selectedStatuses.value[application.id] = value;

    router.put(
        update(application.id).url,
        { status: value },
        { preserveScroll: true },
    );
};

const statusClasses = (status: string) =>
    ({
        new: 'bg-blue-500/10 text-blue-600',
        reviewing: 'bg-amber-500/10 text-amber-600',
        shortlisted: 'bg-emerald-500/10 text-emerald-600',
        interviewing: 'bg-teal-500/10 text-teal-600',
        rejected: 'bg-rose-500/10 text-rose-600',
        hired: 'bg-violet-500/10 text-violet-600',
    })[status] ?? 'bg-muted text-muted-foreground';

const fitScoreClasses = (score: number) => {
    if (score >= 75) {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (score >= 50) {
        return 'bg-amber-500/10 text-amber-600';
    }

    return 'bg-rose-500/10 text-rose-600';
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
    <Head title="Applications" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Applications"
            description="Review and track job applicants. Setting Reviewing, Shortlisted, or Rejected emails the applicant straight away."
        />

        <div class="flex flex-wrap gap-3">
            <Select v-model="statusFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-44"
                    ><SelectValue placeholder="All statuses"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All statuses</SelectItem>
                    <SelectItem
                        v-for="s in statuses"
                        :key="s.value"
                        :value="s.value"
                        >{{ s.label }}</SelectItem
                    >
                </SelectContent>
            </Select>
            <Select v-model="postingFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-56"
                    ><SelectValue placeholder="All postings"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All postings</SelectItem>
                    <SelectItem
                        v-for="p in postings"
                        :key="p.id"
                        :value="String(p.id)"
                        >{{ p.title }}</SelectItem
                    >
                </SelectContent>
            </Select>
        </div>

        <div
            v-if="applications.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Users class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">
                No applications match these filters
            </p>
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">
                            Applicant
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Posting
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Status
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">Fit</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Applied
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="a in applications"
                        :key="a.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <p class="font-medium">{{ a.full_name }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ a.email }}
                            </p>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ a.posting_title ?? '—' }}
                        </td>
                        <td class="px-5 py-3">
                            <Select
                                :model-value="selectedStatuses[a.id]"
                                @update:model-value="
                                    (value) => changeStatus(a, value)
                                "
                            >
                                <!-- The trigger renders its own label. Left to
                                     itself it mirrors the selected item's whole
                                     text, which would drag the "emails
                                     applicant" badge along with it and read
                                     "Shortlistedemails applicant". -->
                                <SelectTrigger
                                    :class="[
                                        'h-8 w-36 border-transparent text-xs font-medium',
                                        statusClasses(a.status),
                                    ]"
                                >
                                    <SelectValue>{{
                                        statusLabel(a.status)
                                    }}</SelectValue>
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
                        </td>
                        <td class="px-5 py-3">
                            <span
                                v-if="
                                    a.screening_status === 'completed' &&
                                    a.fit_score !== null
                                "
                                :class="[
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    fitScoreClasses(a.fit_score),
                                ]"
                                >{{ a.fit_score }}%</span
                            >
                            <span
                                v-else-if="
                                    a.screening_status === 'processing' ||
                                    a.screening_status === 'pending'
                                "
                                class="text-xs text-muted-foreground"
                                >Screening…</span
                            >
                            <span v-else class="text-xs text-muted-foreground"
                                >—</span
                            >
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ a.applied_at ?? '—' }}
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    as-child
                                >
                                    <a :href="adminApplications.show(a.id).url">
                                        <FileText class="h-4 w-4" />
                                        View
                                    </a>
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    :title="`Delete ${a.full_name}'s application`"
                                    @click="remove(a)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

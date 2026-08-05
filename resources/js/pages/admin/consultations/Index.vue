<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    CalendarClock,
    Columns3,
    LayoutList,
    Mail,
    Search,
    Table2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    update,
} from '@/actions/App/Http/Controllers/Admin/ConsultationController';
import ConsultationBoard from '@/components/consultations/ConsultationBoard.vue';
import ConsultationGroups from '@/components/consultations/ConsultationGroups.vue';
import ConsultationTable from '@/components/consultations/ConsultationTable.vue';
import type {
    Change,
    Consultation,
    OwnerOption,
    StatusOption,
} from '@/components/consultations/types';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useConfirm } from '@/composables/useConfirm';
import {
    isConsultationView,
    useConsultationView,
} from '@/composables/useConsultationView';
import type { ConsultationView } from '@/composables/useConsultationView';
import { dashboard } from '@/routes';
import * as adminConsultations from '@/routes/admin/consultations';

const props = defineProps<{
    requests: Consultation[];
    statuses: StatusOption[];
    owners: OwnerOption[];
    filters: { status: string | null; owner: string | null; due: boolean };
    dueCount: number;
}>();

const { confirm } = useConfirm();
const { view, setView } = useConsultationView();

const VIEW_TABS = [
    { value: 'table', label: 'Table', icon: Table2 },
    { value: 'grouped', label: 'By status', icon: LayoutList },
    { value: 'board', label: 'Board', icon: Columns3 },
] as const;

const search = ref('');
const statusFilter = ref(props.filters.status ?? 'all');
const ownerFilter = ref(props.filters.owner ?? 'all');
const dueOnly = ref(props.filters.due);

/**
 * The grouped and board layouts already lay leads out along the status axis, so
 * a status filter there hides most of the layout's own point. It stays in the
 * table, and switching away clears it rather than leaving five empty columns
 * with no visible reason.
 */
const showsEveryStatus = computed(() => view.value !== 'table');

/**
 * Status, owner, and due-only narrow the queue on the server, because a lead
 * the filter hid still has to be counted and ordered against every other one.
 * Search stays on the client -- it reads the message body, which is already
 * here.
 */
const applyFilters = (): void => {
    router.get(
        adminConsultations.index().url,
        {
            status:
                statusFilter.value === 'all' ? undefined : statusFilter.value,
            owner: ownerFilter.value === 'all' ? undefined : ownerFilter.value,
            due: dueOnly.value ? 1 : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const changeView = (value: unknown): void => {
    if (!isConsultationView(value)) {
        return;
    }

    setView(value as ConsultationView);

    if (showsEveryStatus.value && statusFilter.value !== 'all') {
        statusFilter.value = 'all';
        applyFilters();
    }
};

const toggleDueOnly = (): void => {
    dueOnly.value = !dueOnly.value;
    applyFilters();
};

const filteredRequests = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.requests;
    }

    return props.requests.filter((request) =>
        [
            request.name,
            request.email,
            request.phone,
            request.company,
            request.position_wanted,
            request.message,
            request.owner,
        ]
            .filter(Boolean)
            .some((value) => value!.toLowerCase().includes(term)),
    );
});

const change = (consultation: Consultation, payload: Change): void => {
    router.put(update(consultation.id).url, payload, { preserveScroll: true });
};

const remove = async (consultation: Consultation): Promise<void> => {
    const ok = await confirm({
        title: 'Delete consultation?',
        message: `Delete ${consultation.name}'s request? Their message, notes, and history will be permanently removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(consultation.id), { preserveScroll: true });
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
    <Head title="Consultations" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Consultations"
            description="Leads from the contact form. Status and owner are internal — nothing here emails the client."
        />

        <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
            <Tabs :model-value="view" @update:model-value="changeView">
                <TabsList>
                    <TabsTrigger
                        v-for="tab in VIEW_TABS"
                        :key="tab.value"
                        :value="tab.value"
                    >
                        <component :is="tab.icon" class="h-4 w-4" />
                        {{ tab.label }}
                    </TabsTrigger>
                </TabsList>
            </Tabs>

            <div class="flex flex-wrap gap-3">
                <Select
                    v-if="!showsEveryStatus"
                    v-model="statusFilter"
                    @update:model-value="applyFilters"
                >
                    <SelectTrigger class="w-44">
                        <SelectValue placeholder="All statuses" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All statuses</SelectItem>
                        <SelectItem
                            v-for="s in statuses"
                            :key="s.value"
                            :value="s.value"
                        >
                            {{ s.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select
                    v-model="ownerFilter"
                    @update:model-value="applyFilters"
                >
                    <SelectTrigger class="w-48">
                        <SelectValue placeholder="Anyone" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Anyone</SelectItem>
                        <SelectItem value="unassigned">Unassigned</SelectItem>
                        <SelectItem
                            v-for="owner in owners"
                            :key="owner.id"
                            :value="String(owner.id)"
                        >
                            {{ owner.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <!-- The count is of the whole queue, not this page, because the
                     point of it is to be noticed while looking at something
                     else. -->
                <Button
                    type="button"
                    :variant="dueOnly ? 'default' : 'outline'"
                    @click="toggleDueOnly"
                >
                    <CalendarClock class="h-4 w-4" />
                    Follow-ups due
                    <span
                        v-if="dueCount > 0"
                        class="ml-1 rounded-full bg-rose-500/15 px-1.5 py-0.5 text-xs font-semibold text-rose-600"
                    >
                        {{ dueCount }}
                    </span>
                </Button>
            </div>

            <div class="relative w-full xl:ml-auto xl:max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    placeholder="Search leads..."
                    class="pl-9"
                />
            </div>
        </div>

        <!-- The board keeps its columns even with nothing in them: an empty
             pipeline is a shape worth seeing, not a message to replace it. -->
        <div
            v-if="filteredRequests.length === 0 && view !== 'board'"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Mail class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No consultations match</p>
            <p class="max-w-sm text-xs text-muted-foreground">
                {{
                    search ||
                    statusFilter !== 'all' ||
                    ownerFilter !== 'all' ||
                    dueOnly
                        ? 'Nothing here matches these filters.'
                        : 'When visitors submit the contact form on your website, leads will appear here.'
                }}
            </p>
        </div>

        <ConsultationTable
            v-else-if="view === 'table'"
            :consultations="filteredRequests"
            :statuses="statuses"
            :owners="owners"
            @change="change"
            @remove="remove"
        />

        <ConsultationGroups
            v-else-if="view === 'grouped'"
            :consultations="filteredRequests"
            :statuses="statuses"
            :owners="owners"
            @change="change"
            @remove="remove"
        />

        <ConsultationBoard
            v-else
            :consultations="filteredRequests"
            :statuses="statuses"
            :owners="owners"
            @change="change"
            @remove="remove"
        />
    </div>
</template>

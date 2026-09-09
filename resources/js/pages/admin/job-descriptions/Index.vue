<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { FileText, Paperclip, PenLine, Search } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffIdentity from '@/components/StaffIdentity.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import * as adminJobDescriptions from '@/routes/admin/job-descriptions';
import * as adminStaff from '@/routes/admin/staff';

type Row = {
    id: number;
    name: string | null;
    photo_path: string | null;
    department: string | null;
    position: string | null;
    has_written: boolean;
    has_file: boolean;
    file_name: string | null;
    updated_at: string | null;
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    employees: Paginated<Row>;
    filters: { search: string; missing: boolean };
    counts: { total: number; documented: number };
}>();

const search = ref(props.filters.search);
let timer: ReturnType<typeof setTimeout> | null = null;

// Debounced so a search fires once the typing stops rather than per keystroke.
watch(search, (value) => {
    if (timer) {
        clearTimeout(timer);
    }

    timer = setTimeout(() => {
        router.get(
            adminJobDescriptions.index().url,
            // The filter survives a search: someone narrowing down within the
            // dashboard's queue is still working that queue.
            {
                search: value || undefined,
                missing: props.filters.missing ? 1 : undefined,
            },
            { preserveState: true, replace: true },
        );
    }, 350);
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Job Descriptions', href: adminJobDescriptions.index() },
        ],
    },
});
</script>

<template>
    <Head title="Job Descriptions" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Job Descriptions"
            :description="`${counts.documented} of ${counts.total} staff have a job description on file. Pick someone to write or upload theirs.`"
        />

        <div
            v-if="filters.missing"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm"
        >
            <p>
                Showing only staff with
                <span class="font-semibold">no job description</span>
                written or uploaded.
            </p>
            <Button as-child variant="outline" size="sm">
                <Link :href="adminJobDescriptions.index().url">
                    Show all staff
                </Link>
            </Button>
        </div>

        <div class="relative max-w-sm">
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                v-model="search"
                class="pl-9"
                placeholder="Search staff…"
                aria-label="Search staff"
            />
        </div>

        <EmptyState
            v-if="employees.data.length === 0"
            :icon="FileText"
            :title="
                filters.missing
                    ? 'Everyone has a job description'
                    : 'No staff match that search'
            "
            :description="
                filters.missing
                    ? 'Nothing is missing in this queue.'
                    : 'Clear the search to see everyone who can have a job description written for them.'
            "
        />

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Staff</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Position
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Job description
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Action
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="employee in employees.data"
                        :key="employee.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <StaffIdentity
                                :name="employee.name"
                                :photo="employee.photo_path"
                                :secondary="employee.department"
                                :href="adminStaff.show(employee.id).url"
                            />
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ employee.position ?? '—' }}
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="employee.has_written"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                                >
                                    <PenLine class="size-3" />
                                    Written
                                </span>
                                <span
                                    v-if="employee.has_file"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                                >
                                    <Paperclip class="size-3" />
                                    Uploaded
                                </span>
                                <span
                                    v-if="
                                        !employee.has_written &&
                                        !employee.has_file
                                    "
                                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                >
                                    Not started
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <Button variant="secondary" size="sm" as-child>
                                <Link
                                    :href="
                                        adminJobDescriptions.edit(employee.id)
                                    "
                                >
                                    <FileText class="size-4" />
                                    {{
                                        employee.has_written ||
                                        employee.has_file
                                            ? 'Open'
                                            : 'Write'
                                    }}
                                </Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>

        <div
            v-if="employees.last_page > 1"
            class="flex items-center justify-between gap-4"
        >
            <p class="text-sm text-muted-foreground">
                Page {{ employees.current_page }} of {{ employees.last_page }} ·
                {{ employees.total }} staff
            </p>
            <div class="flex gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!employees.prev_page_url"
                    as-child
                >
                    <Link
                        v-if="employees.prev_page_url"
                        :href="employees.prev_page_url"
                        preserve-scroll
                    >
                        Previous
                    </Link>
                    <span v-else>Previous</span>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!employees.next_page_url"
                    as-child
                >
                    <Link
                        v-if="employees.next_page_url"
                        :href="employees.next_page_url"
                        preserve-scroll
                    >
                        Next
                    </Link>
                    <span v-else>Next</span>
                </Button>
            </div>
        </div>
    </div>
</template>

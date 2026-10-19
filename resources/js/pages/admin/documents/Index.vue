<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Check,
    CircleDashed,
    Download,
    Eye,
    FileStack,
    Settings2,
    Upload,
} from 'lucide-vue-next';
import { ref } from 'vue';
import DocumentUploadDialog from '@/components/employee-201/DocumentUploadDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilePreviewDialog from '@/components/FilePreviewDialog.vue';
import type { ViewableFile } from '@/components/FilePreviewDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Switch } from '@/components/ui/switch';
import { dashboard } from '@/routes';
import * as adminDocumentTypes from '@/routes/admin/document-types';
import * as adminDocuments from '@/routes/admin/documents';
import * as adminStaff from '@/routes/admin/staff';

type Status = 'uploaded' | 'received' | 'not_applicable' | 'missing';
type Cell = {
    status: Status;
    marked_by: string | null;
    marked_at: string | null;
    files: ViewableFile[];
    mark_url: string;
};
type Row = {
    id: number;
    display_name: string;
    submitted: number;
    applicable: number;
    upload_url: string;
    cells: Record<number, Cell>;
};

defineProps<{
    types: { id: number; name: string }[];
    uploadTypes: { value: string; label: string }[];
    rows: Row[];
    onlyMissing: boolean;
}>();

const viewing = ref<ViewableFile | null>(null);
const viewerOpen = ref(false);

function view(file: ViewableFile): void {
    viewing.value = file;
    viewerOpen.value = true;
}

const uploadOpen = ref(false);
const uploadUrl = ref('');
const uploadTypeId = ref<string | undefined>();

function openUpload(row: Row, typeId: number): void {
    uploadUrl.value = row.upload_url;
    uploadTypeId.value = String(typeId);
    uploadOpen.value = true;
}

function mark(cell: Cell, kind: 'received' | 'not_applicable'): void {
    router.put(
        cell.mark_url,
        { kind },
        { preserveScroll: true, preserveState: true },
    );
}

function unmark(cell: Cell): void {
    router.delete(cell.mark_url, {
        preserveScroll: true,
        preserveState: true,
    });
}

function setOnlyMissing(value: boolean): void {
    router.get(
        adminDocuments.index.url({ query: value ? { missing: 1 } : {} }),
        {},
        { preserveScroll: true },
    );
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Documents', href: adminDocuments.index() },
        ],
    },
});
</script>

<template>
    <Head title="Documents" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Documents"
            description="Which required documents each employee has handed in. A file on the Information Sheet ticks the box; HR can also mark a paper original received, or a document not applicable to someone."
        >
            <template #actions>
                <Button as-child variant="outline">
                    <Link :href="adminDocumentTypes.index().url">
                        <Settings2 class="h-4 w-4" /> Manage types
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <label class="flex items-center gap-2 text-sm">
            <Switch
                :model-value="onlyMissing"
                @update:model-value="setOnlyMissing"
            />
            Only people missing something
        </label>

        <EmptyState
            v-if="types.length === 0"
            :icon="FileStack"
            title="No document is required yet"
            description="Switch Required on for the documents everyone must hand in."
        />
        <EmptyState
            v-else-if="rows.length === 0"
            :icon="FileStack"
            :title="onlyMissing ? 'Everyone is complete' : 'No current staff'"
        />

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th
                            class="sticky left-0 z-10 bg-card px-5 py-3 text-left font-semibold"
                        >
                            Employee
                        </th>
                        <th
                            v-for="type in types"
                            :key="type.id"
                            class="px-2 py-3 text-center font-semibold"
                        >
                            {{ type.name }}
                        </th>
                        <th class="px-4 py-3 text-right font-semibold">
                            Complete
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="row in rows"
                        :key="row.id"
                        class="hover:bg-muted/20"
                    >
                        <td
                            class="sticky left-0 z-10 bg-card px-5 py-2 whitespace-nowrap"
                        >
                            <Link
                                :href="adminStaff.show(row.id).url"
                                class="font-medium hover:underline"
                            >
                                {{ row.display_name }}
                            </Link>
                        </td>
                        <td
                            v-for="type in types"
                            :key="type.id"
                            class="px-2 py-2 text-center"
                        >
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-md hover:bg-accent"
                                        :aria-label="`${type.name} for ${row.display_name}`"
                                    >
                                        <Check
                                            v-if="
                                                row.cells[type.id].status ===
                                                'uploaded'
                                            "
                                            class="size-4 text-emerald-600"
                                        />
                                        <Check
                                            v-else-if="
                                                row.cells[type.id].status ===
                                                'received'
                                            "
                                            class="size-4 rounded-sm text-emerald-600/60 ring-1 ring-emerald-600/40"
                                        />
                                        <span
                                            v-else-if="
                                                row.cells[type.id].status ===
                                                'not_applicable'
                                            "
                                            class="text-xs text-muted-foreground"
                                            >N/A</span
                                        >
                                        <CircleDashed
                                            v-else
                                            class="size-4 text-muted-foreground/60"
                                        />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="center">
                                    <DropdownMenuLabel class="text-xs">
                                        {{ type.name }}
                                        <span
                                            v-if="row.cells[type.id].marked_by"
                                            class="block font-normal text-muted-foreground"
                                        >
                                            Marked by
                                            {{ row.cells[type.id].marked_by }},
                                            {{ row.cells[type.id].marked_at }}
                                        </span>
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    <template
                                        v-for="file in row.cells[type.id].files"
                                        :key="file.download_url"
                                    >
                                        <DropdownMenuItem
                                            v-if="file.preview_kind !== 'none'"
                                            @select="view(file)"
                                        >
                                            <Eye class="size-4" />
                                            {{ file.name }}
                                        </DropdownMenuItem>
                                        <DropdownMenuItem v-else as-child>
                                            <a :href="file.download_url"
                                                ><Download class="size-4" />
                                                {{ file.name }}</a
                                            >
                                        </DropdownMenuItem>
                                    </template>
                                    <DropdownMenuItem
                                        v-if="
                                            row.cells[type.id].status !==
                                            'not_applicable'
                                        "
                                        @select="openUpload(row, type.id)"
                                    >
                                        <Upload class="size-4" /> Upload
                                    </DropdownMenuItem>
                                    <template
                                        v-if="
                                            row.cells[type.id].status ===
                                            'missing'
                                        "
                                    >
                                        <DropdownMenuItem
                                            @select="
                                                mark(
                                                    row.cells[type.id],
                                                    'received',
                                                )
                                            "
                                            >Mark received</DropdownMenuItem
                                        >
                                        <DropdownMenuItem
                                            @select="
                                                mark(
                                                    row.cells[type.id],
                                                    'not_applicable',
                                                )
                                            "
                                            >Mark N/A</DropdownMenuItem
                                        >
                                    </template>
                                    <DropdownMenuItem
                                        v-if="
                                            row.cells[type.id].status ===
                                                'received' ||
                                            row.cells[type.id].status ===
                                                'not_applicable'
                                        "
                                        @select="unmark(row.cells[type.id])"
                                    >
                                        Undo
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </td>
                        <td
                            class="px-4 py-2 text-right tabular-nums"
                            :class="
                                row.submitted < row.applicable
                                    ? 'text-amber-600'
                                    : 'text-emerald-600'
                            "
                        >
                            {{ row.submitted }} / {{ row.applicable }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>

        <FilePreviewDialog v-model:open="viewerOpen" :file="viewing" />

        <DocumentUploadDialog
            v-model:open="uploadOpen"
            :store-url="uploadUrl"
            :types="uploadTypes"
            :preset-type-id="uploadTypeId"
        />
    </div>
</template>

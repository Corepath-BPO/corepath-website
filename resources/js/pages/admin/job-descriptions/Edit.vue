<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Copy } from 'lucide-vue-next';
import { ref } from 'vue';
import { copyJobDescriptionFromPosition } from '@/actions/App/Http/Controllers/Admin/StaffController';
import JobDescriptionEditor from '@/components/JobDescriptionEditor.vue';
import JobDescriptionFileCard from '@/components/JobDescriptionFileCard.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffIdentity from '@/components/StaffIdentity.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { dashboard } from '@/routes';
import * as adminJobDescriptions from '@/routes/admin/job-descriptions';
import * as adminJobDescriptionFile from '@/routes/admin/job-descriptions/file';
import * as positionKpis from '@/routes/admin/positions/kpis';
import * as adminStaff from '@/routes/admin/staff';

const props = defineProps<{
    employee: {
        id: number;
        name: string | null;
        email: string | null;
        photo_path: string | null;
        department: string | null;
        position: string | null;
        position_id: number | null;
        job_description: { title: string; body: string }[];
        position_has_job_description: boolean;
        file: { name: string | null; uploaded_at: string | null } | null;
    };
    kpis: KpiRow[];
}>();

const copying = ref(false);

function copyFromPosition(): void {
    copying.value = true;

    router.post(
        copyJobDescriptionFromPosition.url(props.employee.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                copying.value = false;
            },
        },
    );
}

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
    <Head :title="`Job Description — ${employee.name ?? 'Staff'}`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Job Description"
            :description="`What ${employee.name ?? 'this employee'} is accountable for. Write it out, upload the signed document, or both.`"
        >
            <template #actions>
                <Button variant="ghost" size="sm" as-child>
                    <Link :href="adminJobDescriptions.index()">
                        <ArrowLeft class="size-4" />
                        All staff
                    </Link>
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="adminStaff.show(employee.id)">
                        Open 201 file
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <!-- WHO THIS IS FOR -->
        <Card class="py-4">
            <CardContent>
                <StaffIdentity
                    :name="employee.name"
                    :photo="employee.photo_path"
                    :secondary="
                        [
                            employee.position ?? 'No position',
                            employee.department,
                        ]
                            .filter(Boolean)
                            .join(' · ')
                    "
                    :href="adminStaff.show(employee.id).url"
                />
            </CardContent>
        </Card>

        <!-- WRITTEN SECTIONS -->
        <JobDescriptionEditor
            :model-value="employee.job_description"
            :can-edit="true"
            :endpoint="adminStaff.jobDescription(employee.id).url"
            :kpis="kpis"
            :kpis-manage-url="
                employee.position_id
                    ? positionKpis.index(employee.position_id).url
                    : ''
            "
            :leading-sections="[
                { id: 'uploaded-document', title: 'Uploaded Document' },
            ]"
        >
            <!--
                The signed copy opens the document, ahead of the sections HR
                writes. Same card and scroll-margin as those, so the navigator
                lands on it identically.
            -->
            <template #leading>
                <section
                    id="uploaded-document"
                    class="scroll-mt-4 rounded-xl border bg-card p-5"
                >
                    <JobDescriptionFileCard
                        bare
                        :file="employee.file"
                        :upload-url="
                            adminJobDescriptions.upload.url(employee.id)
                        "
                        :download-url="
                            adminJobDescriptions.download.url(employee.id)
                        "
                        :destroy-url="
                            adminJobDescriptionFile.destroy.url(employee.id)
                        "
                    />
                </section>
            </template>
            <template #action>
                <TooltipProvider
                    v-if="employee.position_has_job_description"
                    :delay-duration="200"
                >
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                variant="link"
                                size="icon"
                                class="size-6"
                                :disabled="copying"
                                @click="copyFromPosition"
                            >
                                <Copy class="size-4" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Copy from position</TooltipContent>
                    </Tooltip>
                </TooltipProvider>
            </template>
        </JobDescriptionEditor>
    </div>
</template>

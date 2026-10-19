<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import JobDescriptionEditor from '@/components/JobDescriptionEditor.vue';
import JobDescriptionFileCard from '@/components/JobDescriptionFileCard.vue';
import type { JobDescriptionFile } from '@/components/JobDescriptionFileCard.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import PageHeader from '@/components/PageHeader.vue';
import { dashboard } from '@/routes';
import * as adminPositions from '@/routes/admin/positions';
import * as positionJobDescription from '@/routes/admin/positions/job-description';
import * as positionJobDescriptionFiles from '@/routes/admin/positions/job-description/files';
import * as positionKpis from '@/routes/admin/positions/kpis';

defineProps<{
    position: { id: number; title: string; department_name: string | null };
    jobDescription: { title: string; body: string }[];
    files: JobDescriptionFile[];
    kpis: KpiRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Positions', href: adminPositions.index() },
        ],
    },
});
</script>

<template>
    <Head :title="`${position.title} — Job Description`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="`${position.title} — Job Description`"
            :description="
                position.department_name
                    ? `${position.department_name} · Template shared by everyone in this position`
                    : 'Template shared by everyone in this position'
            "
        />

        <JobDescriptionEditor
            :model-value="jobDescription"
            :can-edit="true"
            :endpoint="positionJobDescription.update(position.id).url"
            :kpis="kpis"
            :kpis-manage-url="positionKpis.index(position.id).url"
            :leading-sections="[
                { id: 'uploaded-documents', title: 'Uploaded Documents' },
            ]"
        >
            <!--
                The documents open the page, ahead of the sections HR writes.
                Same card and scroll-margin as those, so the navigator lands on
                them identically.
            -->
            <template #leading>
                <section
                    id="uploaded-documents"
                    class="scroll-mt-4 rounded-xl border bg-card p-5"
                >
                    <JobDescriptionFileCard
                        bare
                        :files="files"
                        :upload-url="
                            positionJobDescriptionFiles.store.url(position.id)
                        "
                        description="The signed job description, SOPs, or anything else that belongs with it. Everyone in this position sees them. PDF or Word, up to 5 MB each, up to 10 at a time."
                    />
                </section>
            </template>
        </JobDescriptionEditor>
    </div>
</template>

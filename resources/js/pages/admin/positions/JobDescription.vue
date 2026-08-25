<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import JobDescriptionEditor from '@/components/JobDescriptionEditor.vue';
import JobDescriptionFileCard from '@/components/JobDescriptionFileCard.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import PageHeader from '@/components/PageHeader.vue';
import { dashboard } from '@/routes';
import * as adminPositions from '@/routes/admin/positions';
import * as positionJobDescription from '@/routes/admin/positions/job-description';
import * as positionJobDescriptionFile from '@/routes/admin/positions/job-description/file';
import * as positionKpis from '@/routes/admin/positions/kpis';

defineProps<{
    position: { id: number; title: string; department_name: string | null };
    jobDescription: { title: string; body: string }[];
    file: { name: string | null; uploaded_at: string | null } | null;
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
                        :file="file"
                        :upload-url="
                            positionJobDescription.upload.url(position.id)
                        "
                        :download-url="
                            positionJobDescription.download.url(position.id)
                        "
                        :destroy-url="
                            positionJobDescriptionFile.destroy.url(position.id)
                        "
                        subject="job description for this position"
                    />
                </section>
            </template>
        </JobDescriptionEditor>
    </div>
</template>

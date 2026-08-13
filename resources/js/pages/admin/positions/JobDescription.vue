<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import JobDescriptionEditor from '@/components/JobDescriptionEditor.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import PageHeader from '@/components/PageHeader.vue';
import { dashboard } from '@/routes';
import * as adminPositions from '@/routes/admin/positions';
import * as positionJobDescription from '@/routes/admin/positions/job-description';
import * as positionKpis from '@/routes/admin/positions/kpis';

defineProps<{
    position: { id: number; title: string; department_name: string | null };
    jobDescription: { title: string; body: string }[];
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
        <Link
            :href="adminPositions.index().url"
            class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to positions
        </Link>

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
        />
    </div>
</template>

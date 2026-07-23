<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FileDown } from 'lucide-vue-next';
import Employee201Form from '@/components/employee-201/Employee201Form.vue';
import PageHeader from '@/components/PageHeader.vue';
import {
    pdf as pdsPdf,
    show as my201File,
} from '@/actions/App/Http/Controllers/Employee/My201FileController';
import { dashboard } from '@/routes';

type Option = { value: string; label: string };
type Row = Record<string, unknown> & { id: number };

defineProps<{
    canEdit: boolean;
    employee: { id: number; name: string | null };
    pds: Record<string, any>;
    educations: Row[];
    workExperiences: Row[];
    trainings: Row[];
    eligibilities: Row[];
    voluntaryWorks: Row[];
    children: Row[];
    references: Row[];
    skills: Row[];
    options: {
        educationLevels: Option[];
        appointmentStatuses: Option[];
        ldTypes: Option[];
    };
    endpoints: {
        pds: string;
        educations: string;
        workExperiences: string;
        trainings: string;
        eligibilities: string;
        voluntaryWorks: string;
        children: string;
        references: string;
        skills: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'My 201 File', href: my201File.url() },
        ],
    },
});
</script>

<template>
    <Head title="My 201 File" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <PageHeader
                title="My 201 File"
                :description="`Personal Data Sheet — ${employee.name ?? 'Employee'}`"
            />
            <a
                :href="pdsPdf.url()"
                target="_blank"
                rel="noopener"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-input bg-transparent px-3 py-1.5 text-sm font-medium shadow-xs transition hover:bg-accent"
            >
                <FileDown class="h-4 w-4" />
                Download PDF
            </a>
        </div>

        <Employee201Form
            :can-edit="canEdit"
            :pds="pds"
            :educations="educations"
            :work-experiences="workExperiences"
            :trainings="trainings"
            :eligibilities="eligibilities"
            :voluntary-works="voluntaryWorks"
            :children="children"
            :references="references"
            :skills="skills"
            :options="options"
            :endpoints="endpoints"
        />
    </div>
</template>

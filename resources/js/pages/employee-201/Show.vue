<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';
import ChangeRequestCard from '@/components/employee-201/ChangeRequestCard.vue';
import DeclarationCard from '@/components/employee-201/DeclarationCard.vue';
import Employee201Form from '@/components/employee-201/Employee201Form.vue';
import FileHistory from '@/components/employee-201/FileHistory.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { show as my201File } from '@/actions/App/Http/Controllers/Employee/My201FileController';
import { dashboard } from '@/routes';

type Option = { value: string; label: string };
type Row = Record<string, unknown> & { id: number };

// Documents carry a fixed shape the form relies on, unlike the other repeating
// sections. Typing them as Row[] made the prop fail to type-check.
type DocumentRow = {
    id: number;
    category: string;
    category_label: string;
    title: string | null;
    original_name: string;
    size: number;
    uploaded_at: string | null;
    download_url: string;
    delete_url: string;
};

const props = defineProps<{
    canEdit: boolean;
    submission: {
        submittedAt: string | null;
        isSubmitted: boolean;
        declaredVersion: string | null;
        declaredAt: string | null;
    };
    declaration: {
        version: string;
        blocks: Record<
            string,
            { title: string; body: string; confirm: string }
        >;
        acknowledgment: { title: string; intro: string; points: string[] };
    };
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
    documents: DocumentRow[];
    history: Array<{
        id: number;
        section: string;
        action: string;
        subject: string | null;
        changes: Record<string, any> | null;
        by: string | null;
        at: string | null;
    }>;
    changeRequests: Array<{
        id: number;
        section: string | null;
        body: string;
        status: string;
        statusLabel: string;
        reviewNote: string | null;
        reviewedBy: string | null;
        attachmentName: string | null;
        createdAt: string | null;
    }>;
    options: {
        educationLevels: Option[];
        appointmentStatuses: Option[];
        ldTypes: Option[];
        documentCategories: Option[];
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
        documents: string;
    };
}>();

const formattedSubmittedAt = () =>
    props.submission.submittedAt
        ? new Date(props.submission.submittedAt).toLocaleString()
        : null;

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Employee Information Sheet', href: my201File.url() },
        ],
    },
});
</script>

<template>
    <Head title="Employee Information Sheet" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Employee Information Sheet"
            :description="employee.name ?? 'Employee'"
        />

        <Alert v-if="submission.isSubmitted">
            <CheckCircle2 class="h-4 w-4" />
            <AlertTitle>Certified and submitted</AlertTitle>
            <AlertDescription>
                You certified this Information Sheet on
                {{ formattedSubmittedAt() }}. It is now read-only — ask HR below
                if anything needs correcting.
            </AlertDescription>
        </Alert>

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
            :documents="documents"
            :options="options"
            :endpoints="endpoints"
        />

        <!-- Mirrors the form's own grid so these line up with its cards rather
             than spanning the full page width. The first column is the space
             the form's section navigator occupies. -->
        <div
            class="lg:grid lg:grid-cols-[210px_minmax(0,1fr)] lg:items-start lg:gap-8"
        >
            <div class="hidden lg:block" aria-hidden="true"></div>

            <div class="flex min-w-0 flex-col gap-6">
                <!-- Only while the file is still being filled in. Once submitted,
                     or for staff who predate the declaration, there is nothing
                     left to certify. -->
                <DeclarationCard
                    v-if="canEdit && !submission.isSubmitted"
                    :declaration="declaration"
                />

                <!-- Always available. Even an editable 201 File has fields only HR
                     can change -- employee number, department, position, hire
                     date -- so hiding this while the file is unlocked leaves
                     no way to ask about them. -->
                <ChangeRequestCard
                    :requests="changeRequests"
                    :locked="!canEdit"
                />

                <FileHistory :history="history" />
            </div>
        </div>
    </div>
</template>

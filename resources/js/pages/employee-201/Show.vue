<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';
import { show as my201File } from '@/actions/App/Http/Controllers/Employee/My201FileController';
import ChangeRequestCard from '@/components/employee-201/ChangeRequestCard.vue';
import DeclarationCard from '@/components/employee-201/DeclarationCard.vue';
import Employee201Form from '@/components/employee-201/Employee201Form.vue';
import FileHistory from '@/components/employee-201/FileHistory.vue';
import type { ChecklistEntry } from '@/components/employee-201/RequiredDocuments.vue';
import EvaluationHistory from '@/components/evaluations/EvaluationHistory.vue';
import type { EvaluationRow } from '@/components/evaluations/EvaluationHistory.vue';
import JobDescriptionEditor from '@/components/JobDescriptionEditor.vue';
import JobDescriptionFileCard from '@/components/JobDescriptionFileCard.vue';
import type { JobDescriptionFile } from '@/components/JobDescriptionFileCard.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import KpiReviewHistory from '@/components/kpis/KpiReviewHistory.vue';
import type { KpiReviewRow } from '@/components/kpis/KpiReviewHistory.vue';
import PageHeader from '@/components/PageHeader.vue';
import SalaryHistory from '@/components/staff/SalaryHistory.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { dashboard } from '@/routes';
// Aliased: the prop of the same name holds the rows, this holds the routes.
import * as myKpiReviews from '@/routes/kpi-reviews';
import * as myEvaluations from '@/routes/performance-evaluations';

type Option = { value: string; label: string };
type Row = Record<string, unknown> & { id: number };

// Documents carry a fixed shape the form relies on, unlike the other repeating
// sections. Typing them as Row[] made the prop fail to type-check.
type DocumentRow = {
    id: number;
    document_type_id: number;
    type_name: string;
    title: string | null;
    original_name: string;
    size: number;
    uploaded_at: string | null;
    download_url: string;
    preview_url: string;
    preview_kind: string;
    delete_url: string;
    update_url: string | null;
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
    checklist: ChecklistEntry[];
    employment: { label: string; value: string | null }[];
    jobDescription: { title: string; body: string }[];
    /** Filed with their own job description by HR. Read and save only. */
    jobDescriptionFiles: JobDescriptionFile[];
    /** Changes to it made since. Newest first. */
    jobDescriptionAddenda: JobDescriptionFile[];
    /** Shared by everyone who holds their position. */
    positionJobDescriptionFiles: JobDescriptionFile[];
    /** What they are measured on, read from their position. */
    kpis: KpiRow[];
    /** Their own monthly results. A draft's HR ratings are absent. */
    kpiReviews: KpiReviewRow[];
    /** Their own half-yearly appraisals. Same rule. */
    evaluations: EvaluationRow[];
    salaries: {
        id: number;
        effective_date: string;
        amount: number;
        change_type: string;
        change_type_label: string;
        note: string | null;
        recorded_by: string | null;
    }[];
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
        documentTypes: Option[];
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

        <Tabs default-value="201" class="w-full">
            <TabsList
                class="mb-6 w-fit max-w-full justify-start overflow-x-auto"
            >
                <TabsTrigger value="201" class="cursor-pointer">
                    Information Sheet
                </TabsTrigger>
                <TabsTrigger value="employment" class="cursor-pointer">
                    Employment
                </TabsTrigger>
                <TabsTrigger value="kpi-reviews" class="cursor-pointer">
                    KPI Reviews
                </TabsTrigger>
                <TabsTrigger value="evaluations" class="cursor-pointer">
                    Performance
                </TabsTrigger>
            </TabsList>

            <TabsContent value="201" class="flex flex-col gap-6">
                <Alert v-if="submission.isSubmitted">
                    <CheckCircle2 class="h-4 w-4" />
                    <AlertTitle>Certified and submitted</AlertTitle>
                    <AlertDescription>
                        You certified this Information Sheet on
                        {{ formattedSubmittedAt() }}. It is now read-only — ask
                        HR below if anything needs correcting.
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
                    :checklist="checklist"
                    :options="options"
                    :endpoints="endpoints"
                />

                <!-- Mirrors the form's own grid so these line up with its cards rather
                 than spanning the full page width. The first column is the space
                 the form's section navigator occupies. -->
                <div
                    class="lg:grid lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start lg:gap-8"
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
            </TabsContent>

            <!--
                Read-only throughout: no section edit toggles, no salary
                actions. Employment facts are HR-owned, and corrections go
                through the change-request flow on the Information Sheet.
            -->
            <TabsContent value="employment">
                <JobDescriptionEditor
                    :model-value="jobDescription"
                    :can-edit="false"
                    endpoint=""
                    :kpis="kpis"
                    :leading-sections="[
                        {
                            id: 'job-description-file',
                            title: 'Uploaded Documents',
                        },
                        {
                            id: 'employment-details',
                            title: 'Employment Details',
                        },
                        { id: 'salary-history', title: 'Salary History' },
                    ]"
                >
                    <template #leading>
                        <!--
                            What HR filed with the job description: the signed
                            copy, an addendum, SOPs. Theirs first, then the
                            ones every holder of the position shares.
                        -->
                        <section
                            id="job-description-file"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <h3 class="mb-3 font-semibold">
                                Uploaded Documents
                            </h3>
                            <JobDescriptionFileCard
                                bare
                                :files="jobDescriptionFiles"
                                title=""
                                description=""
                            />
                            <template v-if="jobDescriptionAddenda.length">
                                <h4
                                    class="mt-5 mb-3 text-sm font-medium text-muted-foreground"
                                >
                                    Addenda
                                </h4>
                                <JobDescriptionFileCard
                                    bare
                                    :files="jobDescriptionAddenda"
                                    title=""
                                    description=""
                                />
                            </template>
                            <template v-if="positionJobDescriptionFiles.length">
                                <h4
                                    class="mt-5 mb-3 text-sm font-medium text-muted-foreground"
                                >
                                    Shared by everyone in your position
                                </h4>
                                <JobDescriptionFileCard
                                    bare
                                    :files="positionJobDescriptionFiles"
                                    title=""
                                    description=""
                                />
                            </template>
                        </section>

                        <section
                            id="employment-details"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <h3 class="mb-3 font-semibold">
                                Employment Details
                            </h3>
                            <dl
                                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                <div
                                    v-for="item in employment"
                                    :key="item.label"
                                >
                                    <dt class="text-xs text-muted-foreground">
                                        {{ item.label }}
                                    </dt>
                                    <dd class="mt-0.5 text-sm font-medium">
                                        {{ item.value ?? '—' }}
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        <section
                            id="salary-history"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <SalaryHistory
                                :salaries="salaries"
                                :can-edit="false"
                            />
                        </section>
                    </template>
                </JobDescriptionEditor>
            </TabsContent>

            <TabsContent value="kpi-reviews">
                <Card class="gap-0 p-5">
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Monthly KPI Reviews
                        </h2>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="myKpiReviews.index.url()">
                                Open my reviews
                            </Link>
                        </Button>
                    </div>
                    <!-- History only. Rating yourself and acknowledging a
                         released review both happen on the reviews page. -->
                    <KpiReviewHistory
                        :reviews="kpiReviews"
                        empty-label="No reviews yet. They appear here once HR opens them."
                    />
                </Card>
            </TabsContent>

            <TabsContent value="evaluations">
                <Card class="gap-0 p-5">
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Semi-Annual Evaluations
                        </h2>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="myEvaluations.index.url()">
                                Open my evaluations
                            </Link>
                        </Button>
                    </div>
                    <!-- History only. Rating yourself and acknowledging a
                         released appraisal both happen on the evaluations page. -->
                    <EvaluationHistory
                        :evaluations="evaluations"
                        empty-label="No appraisals yet. They appear here once HR opens them."
                    />
                </Card>
            </TabsContent>
        </Tabs>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Copy } from 'lucide-vue-next';
import { ref } from 'vue';
import { copyJobDescriptionFromPosition } from '@/actions/App/Http/Controllers/Admin/StaffController';
import JobDescriptionEditor from '@/components/JobDescriptionEditor.vue';
import JobDescriptionFileCard from '@/components/JobDescriptionFileCard.vue';
import type { JobDescriptionFile } from '@/components/JobDescriptionFileCard.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffIdentity from '@/components/StaffIdentity.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import * as adminJobDescriptions from '@/routes/admin/job-descriptions';
import * as adminJobDescriptionFiles from '@/routes/admin/job-descriptions/files';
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
        files: JobDescriptionFile[];
        /** Changes made after the job description was written. */
        addenda: JobDescriptionFile[];
        position_files: JobDescriptionFile[];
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
                { id: 'uploaded-documents', title: 'Uploaded Documents' },
                { id: 'addenda', title: 'Addenda' },
                ...(employee.position_files.length
                    ? [
                          {
                              id: 'position-documents',
                              title: 'Position Documents',
                          },
                      ]
                    : []),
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
                        :files="employee.files"
                        :upload-url="
                            adminJobDescriptionFiles.store.url(employee.id)
                        "
                    />
                </section>
                <!--
                    Apart from the documents above on purpose: an addendum
                    changes the job after it was written and signed, and the
                    latest one has to be findable without reading file names.
                -->
                <section
                    id="addenda"
                    class="scroll-mt-4 rounded-xl border bg-card p-5"
                >
                    <JobDescriptionFileCard
                        bare
                        :files="employee.addenda"
                        :upload-url="
                            adminJobDescriptionFiles.store.url(employee.id)
                        "
                        upload-kind="addendum"
                        title="Addenda"
                        description="Changes to this job description made after it was written: added duties, a new reporting line. Newest first. PDF or Word, up to 5 MB each."
                        empty-text="No addenda. Upload one when this employee's duties change."
                    />
                </section>
                <section
                    v-if="employee.position_files.length"
                    id="position-documents"
                    class="scroll-mt-4 rounded-xl border bg-card p-5"
                >
                    <JobDescriptionFileCard
                        bare
                        :files="employee.position_files"
                        title="From the position template"
                        :description="`Shared by everyone in ${employee.position ?? 'this position'}. Managed on the position's job description.`"
                    />
                </section>
            </template>
            <template #action>
                <!--
                    Fills in the sections the position's template has written;
                    sections the template leaves blank keep what is here.
                -->
                <Button
                    v-if="employee.position_has_job_description"
                    variant="outline"
                    size="sm"
                    :disabled="copying"
                    @click="copyFromPosition"
                >
                    <Copy class="size-4" />
                    Copy from position template
                </Button>
            </template>
        </JobDescriptionEditor>
    </div>
</template>

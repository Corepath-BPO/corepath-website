<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';
import PageHeader from '@/components/PageHeader.vue';
import DisciplinaryRecords from '@/components/staff/DisciplinaryRecords.vue';
import type { DisciplinaryRecordRow } from '@/components/staff/DisciplinaryRecords.vue';
import { Card } from '@/components/ui/card';
import { dashboard } from '@/routes';
import * as disciplinaryReviews from '@/routes/admin/disciplinary-reviews';
import * as staffDiscipline from '@/routes/admin/staff/disciplinary-records';

type Option = { value: string; label: string };

defineProps<{
    /** Only the records still waiting on HR, grouped by employee. */
    employees: {
        id: number;
        name: string;
        records: DisciplinaryRecordRow[];
    }[];
    options: {
        offenses: Option[];
        actions: Option[];
        suspension_lengths: Option[];
        evidence_sources: Option[];
        probable_violations: Option[];
        violation_types: Option[];
        probable_penalties: Option[];
        next_control_number: string;
        cc_emails: string[];
        expectations: Record<string, string>;
        outcomes: Option[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Discipline Replies',
                href: disciplinaryReviews.index(),
            },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head title="Discipline Replies" />

        <PageHeader
            title="Discipline Replies"
            description="Employees who have replied to a disciplinary record. Read each reply and record the outcome; it leaves this list once concluded."
        />

        <Card
            v-for="employee in employees"
            :key="employee.id"
            class="gap-0 p-5"
        >
            <DisciplinaryRecords
                :heading="employee.name"
                :records="employee.records"
                :options="options"
                :can-file="false"
                :base-url="staffDiscipline.store.url(employee.id)"
            />
        </Card>

        <div
            v-if="employees.length === 0"
            class="flex flex-col items-center gap-2 py-10 text-center"
        >
            <ShieldCheck class="h-8 w-8 text-muted-foreground" />
            <p class="text-sm text-muted-foreground">
                No replies are waiting on a review.
            </p>
        </div>
    </div>
</template>

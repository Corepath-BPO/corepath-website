<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ShieldAlert } from 'lucide-vue-next';
import PageHeader from '@/components/PageHeader.vue';
import DisciplinaryRecords from '@/components/staff/DisciplinaryRecords.vue';
import type { DisciplinaryRecordRow } from '@/components/staff/DisciplinaryRecords.vue';
import { Card } from '@/components/ui/card';
import { dashboard } from '@/routes';
import * as teamDiscipline from '@/routes/team/disciplinary-records';

type Option = { value: string; label: string };

defineProps<{
    /** Everyone on the screen, each with their records already open. */
    team: {
        id: number;
        name: string;
        can_file: boolean;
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
                title: 'Team Discipline',
                href: teamDiscipline.index(),
            },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head title="Team Discipline" />

        <PageHeader
            title="Team Discipline"
            description="File and review disciplinary records for the people who report to you. HR sees everything filed here."
        />

        <Card v-for="member in team" :key="member.id" class="gap-0 p-5">
            <DisciplinaryRecords
                :heading="member.name"
                :records="member.records"
                :options="options"
                :can-file="member.can_file"
                :base-url="teamDiscipline.store.url(member.id)"
            />
        </Card>

        <div
            v-if="team.length === 0"
            class="flex flex-col items-center gap-2 py-10 text-center"
        >
            <ShieldAlert class="h-8 w-8 text-muted-foreground" />
            <p class="text-sm text-muted-foreground">
                Nobody reports to you. To file against anyone else, open their
                record under Employees.
            </p>
        </div>
    </div>
</template>

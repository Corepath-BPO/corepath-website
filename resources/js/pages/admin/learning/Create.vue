<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import LearningMaterialForm from '@/components/learning/LearningMaterialForm.vue';
import { dashboard } from '@/routes';
import * as adminLearning from '@/routes/admin/learning';
import type { AudienceOption } from '@/types/learning';

defineProps<{
    categories: string[];
    departmentOptions: AudienceOption[];
    staffOptions: AudienceOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: adminLearning.index() },
            { title: 'New material', href: adminLearning.create() },
        ],
    },
});
</script>

<template>
    <Head title="New material" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <LearningMaterialForm
            :categories="categories"
            :department-options="departmentOptions"
            :staff-options="staffOptions"
        />
    </div>
</template>

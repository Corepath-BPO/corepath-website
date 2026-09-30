<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import LearningMaterialForm from '@/components/learning/LearningMaterialForm.vue';
import { dashboard } from '@/routes';
import * as adminLearning from '@/routes/admin/learning';
import type {
    AudienceOption,
    LearningMaterialFormData,
} from '@/types/learning';

const props = defineProps<{
    material: LearningMaterialFormData;
    categories: string[];
    departmentOptions: AudienceOption[];
    staffOptions: AudienceOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: adminLearning.index() },
        ],
    },
});
</script>

<template>
    <Head :title="props.material.title" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <LearningMaterialForm
            :key="props.material.saved_at ?? props.material.id"
            :material="props.material"
            :categories="categories"
            :department-options="departmentOptions"
            :staff-options="staffOptions"
        />
    </div>
</template>

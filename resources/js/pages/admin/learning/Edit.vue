<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import LearningMaterialForm from '@/components/learning/LearningMaterialForm.vue';
import { dashboard } from '@/routes';
import * as adminLearning from '@/routes/admin/learning';
import type { LearningMaterialFormData } from '@/types/learning';

const props = defineProps<{
    material: LearningMaterialFormData;
    categories: string[];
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
            :key="props.material.updated_at ?? props.material.id"
            :material="props.material"
            :categories="categories"
        />
    </div>
</template>

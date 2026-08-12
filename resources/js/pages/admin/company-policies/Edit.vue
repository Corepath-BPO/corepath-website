<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PolicyFormData } from '@/components/company-policies/PolicyForm.vue';
import PolicyForm from '@/components/company-policies/PolicyForm.vue';
import { dashboard } from '@/routes';
import * as adminCompanyPolicies from '@/routes/admin/company-policies';

const props = defineProps<{
    policy: PolicyFormData;
    categories: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Company Policies', href: adminCompanyPolicies.index() },
        ],
    },
});
</script>

<template>
    <Head :title="props.policy.title" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PolicyForm :policy="props.policy" :categories="categories" />
    </div>
</template>

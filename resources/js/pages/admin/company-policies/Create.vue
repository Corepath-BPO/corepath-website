<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PolicyForm from '@/components/company-policies/PolicyForm.vue';
import { dashboard } from '@/routes';
import * as adminCompanyPolicies from '@/routes/admin/company-policies';

defineProps<{ categories: { value: string; label: string }[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Company Policies', href: adminCompanyPolicies.index() },
            { title: 'New policy', href: adminCompanyPolicies.create() },
        ],
    },
});
</script>

<template>
    <Head title="New policy" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PolicyForm :categories="categories" />
    </div>
</template>

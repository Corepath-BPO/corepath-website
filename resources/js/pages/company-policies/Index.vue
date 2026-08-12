<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ChevronRight,
    Paperclip,
    ScrollText,
    Search,
    Sparkles,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import * as companyPolicies from '@/routes/company-policies';

type PolicyListing = {
    title: string;
    slug: string;
    summary: string;
    effective_date: string | null;
    attachments_count: number;
};

type Group = {
    category: string;
    label: string;
    policies: PolicyListing[];
};

const props = defineProps<{
    profile: {
        mission: string | null;
        vision: string | null;
        core_values: string | null;
    } | null;
    groups: Group[];
}>();

const search = ref('');

const visibleGroups = computed<Group[]>(() => {
    const term = search.value.trim().toLowerCase();

    if (term === '') {
        return props.groups;
    }

    return props.groups
        .map((group) => ({
            ...group,
            policies: group.policies.filter(
                (policy) =>
                    policy.title.toLowerCase().includes(term) ||
                    policy.summary.toLowerCase().includes(term) ||
                    group.label.toLowerCase().includes(term),
            ),
        }))
        .filter((group) => group.policies.length > 0);
});

const totalPolicies = computed(() =>
    props.groups.reduce((count, group) => count + group.policies.length, 0),
);

function formatDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Company Policies', href: companyPolicies.index() },
        ],
    },
});
</script>

<template>
    <Head title="Company Policies" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Company Policies"
            description="How we work here — the rules, benefits, and standards that apply to everyone."
        />

        <!-- MISSION, VISION, VALUES -->
        <Card v-if="profile" class="border-primary/20 bg-primary/5">
            <CardContent class="grid gap-6 pt-6 md:grid-cols-3">
                <div v-if="profile.mission">
                    <p
                        class="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wider text-primary uppercase"
                    >
                        <Sparkles class="h-3.5 w-3.5" />
                        Our Mission
                    </p>
                    <div class="rich-text text-sm" v-html="profile.mission" />
                </div>
                <div v-if="profile.vision">
                    <p
                        class="mb-2 text-xs font-semibold tracking-wider text-primary uppercase"
                    >
                        Our Vision
                    </p>
                    <div class="rich-text text-sm" v-html="profile.vision" />
                </div>
                <div v-if="profile.core_values">
                    <p
                        class="mb-2 text-xs font-semibold tracking-wider text-primary uppercase"
                    >
                        Core Values
                    </p>
                    <div
                        class="rich-text text-sm"
                        v-html="profile.core_values"
                    />
                </div>
            </CardContent>
        </Card>

        <template v-if="totalPolicies">
            <div class="relative max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    class="pl-9"
                    placeholder="Search policies"
                    aria-label="Search policies"
                />
            </div>

            <div
                v-for="group in visibleGroups"
                :key="group.category"
                class="space-y-2"
            >
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.label }}
                </h2>

                <Card class="divide-y overflow-hidden p-0">
                    <Link
                        v-for="policy in group.policies"
                        :key="policy.slug"
                        :href="companyPolicies.show(policy.slug)"
                        class="flex items-center gap-4 p-4 transition hover:bg-muted/60"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{
                                    policy.title
                                }}</span>
                                <Badge
                                    v-if="policy.attachments_count"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Paperclip class="h-3 w-3" />
                                    {{ policy.attachments_count }}
                                </Badge>
                            </div>
                            <p class="mt-0.5 text-sm text-muted-foreground">
                                {{ policy.summary }}
                            </p>
                            <p
                                v-if="policy.effective_date"
                                class="mt-0.5 text-xs text-muted-foreground"
                            >
                                Effective
                                {{ formatDate(policy.effective_date) }}
                            </p>
                        </div>
                        <ChevronRight
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                    </Link>
                </Card>
            </div>

            <p
                v-if="!visibleGroups.length"
                class="text-sm text-muted-foreground"
            >
                No policy matches “{{ search }}”.
            </p>
        </template>

        <!-- EMPTY -->
        <Card v-else class="flex flex-col items-center gap-2 p-10 text-center">
            <ScrollText class="h-10 w-10 text-muted-foreground" />
            <p class="font-semibold">No policies published yet</p>
            <p class="text-sm text-muted-foreground">
                They will appear here as soon as the company publishes them.
            </p>
        </Card>
    </div>
</template>

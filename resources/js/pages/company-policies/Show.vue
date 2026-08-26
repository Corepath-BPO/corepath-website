<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ChevronLeft,
    ChevronRight,
    Printer,
} from 'lucide-vue-next';
import PolicyAttachmentList from '@/components/company-policies/PolicyAttachmentList.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import * as companyPolicies from '@/routes/company-policies';
import type { PolicyAttachment } from '@/types/company-policies';

const props = defineProps<{
    policy: {
        title: string;
        slug: string;
        category_label: string;
        summary: string | null;
        body: string;
        effective_date: string | null;
        updated_at: string | null;
        attachments: PolicyAttachment[];
    };
    siblings: {
        previous: { title: string; slug: string } | null;
        next: { title: string; slug: string } | null;
    };
}>();

function printPage(): void {
    window.print();
}

function formatDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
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
    <Head :title="props.policy.title" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Button variant="ghost" size="sm" as-child>
                <Link :href="companyPolicies.index()">
                    <ArrowLeft class="h-4 w-4" />
                    All policies
                </Link>
            </Button>
            <Button
                variant="ghost"
                size="sm"
                class="print:hidden"
                @click="printPage"
            >
                <Printer class="h-4 w-4" />
                Print
            </Button>
        </div>

        <Card class="mx-auto w-full max-w-3xl">
            <CardContent class="space-y-6 pt-6">
                <header class="space-y-2">
                    <Badge variant="secondary">
                        {{ props.policy.category_label }}
                    </Badge>
                    <h1 class="text-2xl font-bold tracking-tight md:text-3xl">
                        {{ props.policy.title }}
                    </h1>
                    <p
                        v-if="props.policy.summary"
                        class="text-muted-foreground"
                    >
                        {{ props.policy.summary }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        <template v-if="props.policy.effective_date">
                            Effective
                            {{ formatDate(props.policy.effective_date) }} ·
                        </template>
                        Last updated {{ props.policy.updated_at }}
                    </p>
                </header>

                <div
                    v-if="props.policy.body"
                    class="rich-text max-w-none"
                    v-html="props.policy.body"
                />

                <!--
                    FILES

                    A policy written as a document has nothing above this, so
                    the files are the policy rather than extras hung off it,
                    and the section says so instead of sitting under a rule.
                -->
                <PolicyAttachmentList
                    v-if="props.policy.attachments.length"
                    :attachments="props.policy.attachments"
                    :policy-slug="props.policy.slug"
                    :heading="props.policy.body ? 'Files' : 'Read the policy'"
                    :class="props.policy.body ? 'border-t pt-4' : ''"
                />
            </CardContent>
        </Card>

        <!-- PREVIOUS / NEXT -->
        <nav
            class="mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-2 print:hidden"
        >
            <!--
                Policy titles are whole sentences in capitals -- "COMMISSION OF
                A CRIME OR OFFENSE BY THE EMPLOYEE, AGAINST THE PERSON OF HIS
                EMPLOYER..." -- so the button holds a truncated title and the
                full one goes in the tooltip.
            -->
            <Button
                v-if="props.siblings.previous"
                variant="outline"
                size="sm"
                class="max-w-[48%]"
                as-child
            >
                <Link
                    :href="companyPolicies.show(props.siblings.previous.slug)"
                    :title="props.siblings.previous.title"
                >
                    <ChevronLeft class="h-4 w-4 shrink-0" />
                    <span class="truncate">
                        {{ props.siblings.previous.title }}
                    </span>
                </Link>
            </Button>
            <span v-else />
            <Button
                v-if="props.siblings.next"
                variant="outline"
                size="sm"
                class="max-w-[48%]"
                as-child
            >
                <Link
                    :href="companyPolicies.show(props.siblings.next.slug)"
                    :title="props.siblings.next.title"
                >
                    <span class="truncate">
                        {{ props.siblings.next.title }}
                    </span>
                    <ChevronRight class="h-4 w-4 shrink-0" />
                </Link>
            </Button>
        </nav>
    </div>
</template>

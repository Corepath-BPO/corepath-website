<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import MaterialFileList from '@/components/learning/MaterialFileList.vue';
import MaterialLinkList from '@/components/learning/MaterialLinkList.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import * as learning from '@/routes/learning';
import type { LearningFile, LearningLink } from '@/types/learning';

const props = defineProps<{
    material: {
        title: string;
        slug: string;
        category: string;
        summary: string | null;
        body: string;
        updated_at: string | null;
        attachments: LearningFile[];
        links: LearningLink[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: learning.index() },
        ],
    },
});
</script>

<template>
    <Head :title="props.material.title" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div>
            <Button variant="ghost" size="sm" as-child>
                <Link :href="learning.index()">
                    <ArrowLeft class="h-4 w-4" />
                    All materials
                </Link>
            </Button>
        </div>

        <Card class="mx-auto w-full max-w-3xl">
            <CardContent class="space-y-6 pt-6">
                <header class="space-y-2">
                    <Badge variant="secondary">
                        {{ props.material.category }}
                    </Badge>
                    <h1 class="text-2xl font-bold tracking-tight md:text-3xl">
                        {{ props.material.title }}
                    </h1>
                    <p
                        v-if="props.material.summary"
                        class="text-muted-foreground"
                    >
                        {{ props.material.summary }}
                    </p>
                    <p
                        v-if="props.material.updated_at"
                        class="text-xs text-muted-foreground"
                    >
                        Last updated {{ props.material.updated_at }}
                    </p>
                </header>

                <div
                    v-if="props.material.body"
                    class="rich-text max-w-none"
                    v-html="props.material.body"
                />

                <MaterialFileList
                    v-if="props.material.attachments.length"
                    :files="props.material.attachments"
                    :material-slug="props.material.slug"
                    :class="{ 'border-t pt-4': props.material.body }"
                />

                <MaterialLinkList
                    v-if="props.material.links.length"
                    :links="props.material.links"
                    :class="{
                        'border-t pt-4':
                            props.material.body ||
                            props.material.attachments.length,
                    }"
                />
            </CardContent>
        </Card>
    </div>
</template>

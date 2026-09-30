<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    FileText,
    GraduationCap,
    Link2,
    Paperclip,
    Search,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import * as learning from '@/routes/learning';

type MaterialCard = {
    title: string;
    slug: string;
    summary: string;
    has_body: boolean;
    attachments_count: number;
    links_count: number;
};

const props = defineProps<{
    groups: { category: string; materials: MaterialCard[] }[];
}>();

const search = ref('');

/** Groups narrowed to the materials whose title or summary match. */
const visible = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (term === '') {
        return props.groups;
    }

    return props.groups
        .map((group) => ({
            ...group,
            materials: group.materials.filter((material) =>
                `${material.title} ${material.summary}`
                    .toLowerCase()
                    .includes(term),
            ),
        }))
        .filter((group) => group.materials.length > 0);
});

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
    <Head title="Learning & Development" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Learning & Development"
            description="Guides, training files, and links to help you grow in your role."
        />

        <template v-if="groups.length">
            <div class="relative max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Search materials"
                    class="pl-9"
                />
            </div>

            <div
                v-for="group in visible"
                :key="group.category"
                class="space-y-3"
            >
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.category }}
                </h2>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="material in group.materials"
                        :key="material.slug"
                        :href="learning.show(material.slug)"
                        class="group"
                    >
                        <Card
                            class="h-full transition-colors group-hover:border-primary/50"
                        >
                            <CardContent class="space-y-2 pt-6">
                                <p class="font-semibold group-hover:underline">
                                    {{ material.title }}
                                </p>
                                <p
                                    v-if="material.summary"
                                    class="line-clamp-3 text-sm text-muted-foreground"
                                >
                                    {{ material.summary }}
                                </p>
                                <div class="flex flex-wrap gap-1.5">
                                    <Badge
                                        v-if="material.has_body"
                                        variant="outline"
                                        class="gap-1"
                                    >
                                        <FileText class="h-3 w-3" />
                                        Read
                                    </Badge>
                                    <Badge
                                        v-if="material.attachments_count"
                                        variant="outline"
                                        class="gap-1"
                                    >
                                        <Paperclip class="h-3 w-3" />
                                        {{ material.attachments_count }}
                                        {{
                                            material.attachments_count === 1
                                                ? 'file'
                                                : 'files'
                                        }}
                                    </Badge>
                                    <Badge
                                        v-if="material.links_count"
                                        variant="outline"
                                        class="gap-1"
                                    >
                                        <Link2 class="h-3 w-3" />
                                        {{ material.links_count }}
                                        {{
                                            material.links_count === 1
                                                ? 'link'
                                                : 'links'
                                        }}
                                    </Badge>
                                </div>
                            </CardContent>
                        </Card>
                    </Link>
                </div>
            </div>

            <p
                v-if="visible.length === 0"
                class="text-sm text-muted-foreground"
            >
                Nothing matches "{{ search }}".
            </p>
        </template>

        <EmptyState
            v-else
            :icon="GraduationCap"
            title="Nothing here yet"
            description="HR hasn't published any learning materials yet. Check back soon."
        />
    </div>
</template>

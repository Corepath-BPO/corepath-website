<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import PageHeader from '@/components/PageHeader.vue';
import PostForm from '@/components/posts/PostForm.vue';
import type {
    CaseStudyOption,
    ChecklistOption,
    ServiceLinkOption,
} from '@/components/posts/PostForm.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import * as adminPosts from '@/routes/admin/posts';

defineProps<{
    categories: { id: number; name: string }[];
    tagSuggestions: string[];
    authors: { id: number; name: string }[];
    defaultAuthorId: number | null;
    serviceLinkOptions: ServiceLinkOption[];
    caseStudyOptions: CaseStudyOption[];
    checklistOptions: ChecklistOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Blog', href: adminPosts.index() },
            { title: 'New Post', href: adminPosts.create() },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head title="New Post" />

        <PageHeader
            title="New Post"
            description="Write an article for the public blog. Save it as a draft until it is ready."
        >
            <template #actions>
                <Button type="button" variant="outline" as-child>
                    <Link :href="adminPosts.index()">
                        <ArrowLeft class="h-4 w-4" />
                        All posts
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <PostForm
            :categories="categories"
            :tag-suggestions="tagSuggestions"
            :authors="authors"
            :default-author-id="defaultAuthorId"
            :service-link-options="serviceLinkOptions"
            :case-study-options="caseStudyOptions"
            :checklist-options="checklistOptions"
        />
    </div>
</template>

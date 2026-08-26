<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ExternalLink } from 'lucide-vue-next';
import PageHeader from '@/components/PageHeader.vue';
import PostForm from '@/components/posts/PostForm.vue';
import type {
    CaseStudyOption,
    ChecklistOption,
    PostAnalytics,
    PostFormData,
    ServiceLinkOption,
} from '@/components/posts/PostForm.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import * as adminPosts from '@/routes/admin/posts';
import * as blog from '@/routes/blog';

const props = defineProps<{
    post: PostFormData;
    categories: { id: number; name: string }[];
    tagSuggestions: string[];
    authors: { id: number; name: string }[];
    defaultAuthorId: number | null;
    serviceLinkOptions: ServiceLinkOption[];
    caseStudyOptions: CaseStudyOption[];
    checklistOptions: ChecklistOption[];
    analytics: PostAnalytics;
}>();

// A published article opens as the public page; anything else opens as a
// preview only someone with blog access can load.
const publicUrl = blog.show.url(props.post.slug);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Blog', href: adminPosts.index() },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head :title="`Edit — ${post.title}`" />

        <PageHeader
            title="Edit Post"
            :description="`${post.status_label}${post.created_at ? ` · created ${post.created_at}` : ''}`"
        >
            <template #actions>
                <Button type="button" variant="outline" as-child>
                    <Link :href="adminPosts.index()">
                        <ArrowLeft class="h-4 w-4" />
                        All posts
                    </Link>
                </Button>
                <Button type="button" variant="secondary" as-child>
                    <a :href="publicUrl" target="_blank" rel="noopener">
                        <ExternalLink class="h-4 w-4" />
                        {{ post.is_live ? 'View post' : 'Preview post' }}
                    </a>
                </Button>
            </template>
        </PageHeader>

        <PostForm
            :key="post.id"
            :post="post"
            :categories="categories"
            :tag-suggestions="tagSuggestions"
            :authors="authors"
            :default-author-id="defaultAuthorId"
            :service-link-options="serviceLinkOptions"
            :case-study-options="caseStudyOptions"
            :checklist-options="checklistOptions"
            :analytics="analytics"
        />
    </div>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ExternalLink,
    FileText,
    FolderTree,
    Newspaper,
    Pencil,
    Plus,
    Search,
    Star,
    Trash2,
    Undo2,
    Upload,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import {
    destroy,
    index,
    toggle,
} from '@/actions/App/Http/Controllers/Admin/PostController';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminPostCategories from '@/routes/admin/post-categories';
import * as adminPosts from '@/routes/admin/posts';
import * as blog from '@/routes/blog';

type Post = {
    id: number;
    title: string;
    slug: string;
    excerpt: string;
    cover_path: string | null;
    status: string;
    status_label: string;
    is_live: boolean;
    is_featured: boolean;
    author_name: string | null;
    categories: string[];
    views: number;
    reading_minutes: number;
    published_at: string | null;
    updated_at: string | null;
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    posts: Paginated<Post>;
    counts: {
        all: number;
        published: number;
        draft: number;
        scheduled: number;
    };
    categories: { id: number; name: string }[];
    filters: { filter: string; search: string; category: number | null };
}>();

const { confirm } = useConfirm();

const search = ref(props.filters.search);
const categoryValue = ref(
    props.filters.category === null ? 'all' : String(props.filters.category),
);

const tabs = computed(() => [
    { value: 'all', label: 'All', count: props.counts.all },
    { value: 'published', label: 'Published', count: props.counts.published },
    { value: 'draft', label: 'Drafts', count: props.counts.draft },
    { value: 'scheduled', label: 'Scheduled', count: props.counts.scheduled },
]);

/**
 * Push the current filters into the URL. Everything on this screen is filtered
 * server-side, because the list is paginated -- narrowing only the rows already
 * on screen would hide matches sitting on page two.
 */
function applyFilters(overrides: Record<string, string | number> = {}): void {
    const query: Record<string, string | number> = {
        filter: props.filters.filter,
        ...(search.value ? { search: search.value } : {}),
        ...(categoryValue.value !== 'all'
            ? { category: Number(categoryValue.value) }
            : {}),
        ...overrides,
    };

    router.get(index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 300);
});

watch(categoryValue, () => applyFilters());

async function remove(post: Post): Promise<void> {
    const ok = await confirm({
        title: 'Delete post?',
        message: `Delete "${post.title}"? This cannot be undone.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(post.id), { preserveScroll: true });
    }
}

function togglePublished(post: Post): void {
    router.post(toggle.url(post.id), {}, { preserveScroll: true });
}

function statusVariant(post: Post): 'default' | 'secondary' | 'outline' {
    if (post.is_live) {
        return 'default';
    }

    return post.status_label === 'Scheduled' ? 'secondary' : 'outline';
}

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
        <Head title="Blog" />

        <PageHeader
            title="Blog"
            description="Write and publish articles for the public blog."
        >
            <template #actions>
                <Button type="button" variant="outline" as-child>
                    <Link :href="adminPostCategories.index()">
                        <FolderTree class="h-4 w-4" />
                        Categories
                    </Link>
                </Button>
                <Button type="button" variant="secondary" as-child>
                    <Link :href="adminPosts.create()">
                        <Plus class="h-4 w-4" />
                        New Post
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="space-y-4 pt-6">
                <Tabs
                    :model-value="filters.filter"
                    @update:model-value="
                        applyFilters({ filter: String($event) })
                    "
                >
                    <TabsList>
                        <TabsTrigger
                            v-for="tab in tabs"
                            :key="tab.value"
                            :value="tab.value"
                        >
                            {{ tab.label }}
                            <span class="ml-1.5 text-xs opacity-70">
                                {{ tab.count }}
                            </span>
                        </TabsTrigger>
                    </TabsList>
                </Tabs>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search posts…"
                            aria-label="Search posts"
                            class="pl-9"
                        />
                    </div>
                    <Select v-model="categoryValue">
                        <SelectTrigger class="sm:w-56">
                            <SelectValue placeholder="All categories" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All categories</SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div
                    v-if="posts.data.length === 0"
                    class="rounded-lg border border-dashed p-12 text-center"
                >
                    <Newspaper class="mx-auto h-6 w-6 text-muted-foreground" />
                    <p class="mt-3 text-sm text-muted-foreground">
                        No posts here yet.
                    </p>
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        class="mt-4"
                        as-child
                    >
                        <Link :href="adminPosts.create()">
                            <Plus class="h-4 w-4" />
                            Write your first post
                        </Link>
                    </Button>
                </div>

                <div v-else class="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Post</TableHead>
                                <TableHead class="hidden md:table-cell">
                                    Categories
                                </TableHead>
                                <TableHead class="hidden lg:table-cell">
                                    Author
                                </TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="hidden sm:table-cell">
                                    Views
                                </TableHead>
                                <TableHead class="text-right">
                                    Actions
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="post in posts.data" :key="post.id">
                                <TableCell>
                                    <div class="flex items-start gap-3">
                                        <img
                                            v-if="post.cover_path"
                                            :src="post.cover_path"
                                            alt=""
                                            class="hidden h-12 w-20 shrink-0 rounded object-cover sm:block"
                                        />
                                        <div
                                            v-else
                                            class="hidden h-12 w-20 shrink-0 place-items-center rounded bg-muted sm:grid"
                                        >
                                            <FileText
                                                class="h-4 w-4 text-muted-foreground"
                                            />
                                        </div>
                                        <!--
                                            Capped, because the table lays its
                                            columns out to fit their content: an
                                            uncapped title stretches this column
                                            and squeezes every other one down to
                                            nothing.
                                        -->
                                        <div class="max-w-md min-w-0">
                                            <Link
                                                :href="adminPosts.edit(post.id)"
                                                class="flex items-start gap-1.5 font-medium hover:underline"
                                                :title="post.title"
                                            >
                                                <Star
                                                    v-if="post.is_featured"
                                                    class="mt-1 h-3.5 w-3.5 shrink-0 fill-current text-amber-500"
                                                />
                                                <span
                                                    class="line-clamp-2 break-words"
                                                >
                                                    {{ post.title }}
                                                </span>
                                            </Link>
                                            <p
                                                class="mt-0.5 line-clamp-1 text-xs text-muted-foreground"
                                            >
                                                {{ post.excerpt }}
                                            </p>
                                            <p
                                                class="mt-1 text-xs text-muted-foreground"
                                            >
                                                {{ post.reading_minutes }} min
                                                read · updated
                                                {{ post.updated_at }}
                                            </p>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell class="hidden md:table-cell">
                                    <div class="flex flex-wrap gap-1">
                                        <Badge
                                            v-for="name in post.categories"
                                            :key="name"
                                            variant="outline"
                                        >
                                            {{ name }}
                                        </Badge>
                                        <span
                                            v-if="post.categories.length === 0"
                                            class="text-xs text-muted-foreground"
                                        >
                                            —
                                        </span>
                                    </div>
                                </TableCell>
                                <TableCell class="hidden text-sm lg:table-cell">
                                    {{ post.author_name ?? '—' }}
                                </TableCell>
                                <TableCell>
                                    <Badge :variant="statusVariant(post)">
                                        {{ post.status_label }}
                                    </Badge>
                                    <p
                                        v-if="post.published_at"
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ post.published_at }}
                                    </p>
                                </TableCell>
                                <TableCell class="hidden text-sm sm:table-cell">
                                    {{ post.views }}
                                </TableCell>
                                <TableCell>
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            :aria-label="
                                                post.status === 'draft'
                                                    ? 'Publish'
                                                    : 'Move to drafts'
                                            "
                                            :title="
                                                post.status === 'draft'
                                                    ? 'Publish'
                                                    : 'Move to drafts'
                                            "
                                            @click="togglePublished(post)"
                                        >
                                            <Upload
                                                v-if="post.status === 'draft'"
                                                class="h-4 w-4"
                                            />
                                            <Undo2 v-else class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            v-if="post.is_live"
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label="View on site"
                                            title="View on site"
                                            as-child
                                        >
                                            <a
                                                :href="blog.show.url(post.slug)"
                                                target="_blank"
                                                rel="noopener"
                                            >
                                                <ExternalLink class="h-4 w-4" />
                                            </a>
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Edit"
                                            title="Edit"
                                            as-child
                                        >
                                            <Link
                                                :href="adminPosts.edit(post.id)"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </Link>
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Delete"
                                            title="Delete"
                                            class="text-destructive hover:text-destructive"
                                            @click="remove(post)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <div
                    v-if="posts.last_page > 1"
                    class="flex items-center justify-between gap-4 pt-2"
                >
                    <p class="text-sm text-muted-foreground">
                        Page {{ posts.current_page }} of {{ posts.last_page }} ·
                        {{ posts.total }} posts
                    </p>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="!posts.prev_page_url"
                            as-child
                        >
                            <Link
                                v-if="posts.prev_page_url"
                                :href="posts.prev_page_url"
                                preserve-scroll
                            >
                                Previous
                            </Link>
                            <span v-else>Previous</span>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="!posts.next_page_url"
                            as-child
                        >
                            <Link
                                v-if="posts.next_page_url"
                                :href="posts.next_page_url"
                                preserve-scroll
                            >
                                Next
                            </Link>
                            <span v-else>Next</span>
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    FolderTree,
    Pencil,
    Plus,
    Trash2,
    X,
} from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/PostCategoryController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminPostCategories from '@/routes/admin/post-categories';
import * as adminPosts from '@/routes/admin/posts';

type Category = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    posts_count: number;
};

defineProps<{ categories: Category[] }>();

const { confirm } = useConfirm();

// The form doubles as "add" and "edit" -- the id decides which. Same shape as
// WordPress's taxonomy screen, and it keeps the page free of a dialog.
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    description: '',
});

function startEdit(category: Category): void {
    editingId.value = category.id;
    form.clearErrors();
    form.name = category.name;
    form.description = category.description ?? '';
}

function cancelEdit(): void {
    editingId.value = null;
    form.clearErrors();
    form.reset();
}

function submit(): void {
    const onSuccess = () => cancelEdit();

    if (editingId.value !== null) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(store.url(), { preserveScroll: true, onSuccess });
}

async function remove(category: Category): Promise<void> {
    const ok = await confirm({
        title: 'Delete category?',
        message: `Delete "${category.name}"? Its ${category.posts_count} post(s) are kept and simply lose the label.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(category.id), { preserveScroll: true });
    }
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Blog', href: adminPosts.index() },
            { title: 'Categories', href: adminPostCategories.index() },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head title="Blog Categories" />

        <PageHeader
            title="Blog Categories"
            description="Group articles so readers can filter the blog by topic."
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

        <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
            <Card class="lg:sticky lg:top-4">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{
                            editingId === null
                                ? 'Add category'
                                : 'Edit category'
                        }}
                    </CardTitle>
                    <CardDescription>
                        The slug is generated from the name and becomes the
                        blog's filter link.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="space-y-2">
                            <Label for="name">Name</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                placeholder="e.g. Offshore Staffing"
                                maxlength="100"
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="space-y-2">
                            <Label for="description">Description</Label>
                            <Textarea
                                id="description"
                                v-model="form.description"
                                rows="3"
                                maxlength="500"
                                placeholder="Optional. Shown on the blog when this category is selected."
                            />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                :disabled="form.processing"
                                class="flex-1"
                            >
                                <Plus
                                    v-if="editingId === null"
                                    class="h-4 w-4"
                                />
                                {{
                                    editingId === null
                                        ? 'Add category'
                                        : 'Save changes'
                                }}
                            </Button>
                            <Button
                                v-if="editingId !== null"
                                type="button"
                                variant="ghost"
                                @click="cancelEdit"
                            >
                                <X class="h-4 w-4" />
                                Cancel
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Card class="lg:col-span-2">
                <CardContent class="pt-6">
                    <div
                        v-if="categories.length === 0"
                        class="rounded-lg border border-dashed p-12 text-center"
                    >
                        <FolderTree
                            class="mx-auto h-6 w-6 text-muted-foreground"
                        />
                        <p class="mt-3 text-sm text-muted-foreground">
                            No categories yet. Add one on the left.
                        </p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Name</TableHead>
                                    <TableHead class="hidden sm:table-cell">
                                        Slug
                                    </TableHead>
                                    <TableHead>Posts</TableHead>
                                    <TableHead class="text-right">
                                        Actions
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="category in categories"
                                    :key="category.id"
                                >
                                    <TableCell>
                                        <p class="font-medium">
                                            {{ category.name }}
                                        </p>
                                        <p
                                            v-if="category.description"
                                            class="mt-0.5 line-clamp-2 text-xs text-muted-foreground"
                                        >
                                            {{ category.description }}
                                        </p>
                                    </TableCell>
                                    <TableCell
                                        class="hidden font-mono text-xs text-muted-foreground sm:table-cell"
                                    >
                                        {{ category.slug }}
                                    </TableCell>
                                    <TableCell class="text-sm">
                                        {{ category.posts_count }}
                                    </TableCell>
                                    <TableCell>
                                        <div
                                            class="flex items-center justify-end gap-1"
                                        >
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Edit"
                                                title="Edit"
                                                @click="startEdit(category)"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Delete"
                                                title="Delete"
                                                class="text-destructive hover:text-destructive"
                                                @click="remove(category)"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>

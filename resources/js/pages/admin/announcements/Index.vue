<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Megaphone, Pencil, Pin, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/AnnouncementController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminAnnouncements from '@/routes/admin/announcements';

const { confirm } = useConfirm();

type Announcement = {
    id: number;
    title: string;
    body: string;
    is_pinned: boolean;
    is_published: boolean;
    author_name: string | null;
    created_at: string;
};

defineProps<{ announcements: Announcement[] }>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    title: '',
    body: '',
    is_pinned: false,
    is_published: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_published = true;
    dialogOpen.value = true;
};

const openEdit = (announcement: Announcement) => {
    editingId.value = announcement.id;
    form.title = announcement.title;
    form.body = announcement.body;
    form.is_pinned = announcement.is_pinned;
    form.is_published = announcement.is_published;
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
    form.is_published = true;
};

const submit = () => {
    const onSuccess = () => closeDialog();

    if (editingId.value !== null) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(store.url(), { preserveScroll: true, onSuccess });
};

const remove = async (announcement: Announcement) => {
    const ok = await confirm({
        title: 'Delete announcement?',
        message: `Delete "${announcement.title}"? It will no longer appear on dashboards.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(announcement.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Announcements', href: adminAnnouncements.index() },
        ],
    },
});
</script>

<template>
    <Head title="Announcements" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Announcements"
            description="Post company-wide updates. Published announcements appear on everyone's dashboard."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Announcement
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="announcements.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Megaphone class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No announcements yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Announcement
            </Button>
        </div>

        <div v-else class="grid gap-4">
            <Card
                v-for="announcement in announcements"
                :key="announcement.id"
                class="gap-0 p-5"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <Pin
                                v-if="announcement.is_pinned"
                                class="h-4 w-4 text-primary"
                            />
                            <h2 class="font-semibold">
                                {{ announcement.title }}
                            </h2>
                            <Badge
                                v-if="!announcement.is_published"
                                variant="secondary"
                                class="bg-muted text-muted-foreground"
                            >
                                Draft
                            </Badge>
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ announcement.author_name ?? 'System' }} ·
                            {{ announcement.created_at }}
                        </p>
                        <p class="mt-3 text-sm whitespace-pre-line">
                            {{ announcement.body }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="openEdit(announcement)"
                        >
                            <Pencil class="h-4 w-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            @click="remove(announcement)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </Card>
        </div>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null
                                    ? 'New Announcement'
                                    : 'Edit Announcement'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Share an update with the whole team.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="title">
                            Title
                        </label>
                        <Input id="title" v-model="form.title" class="mt-2" />
                        <InputError class="mt-2" :message="form.errors.title" />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="body">
                            Message
                        </label>
                        <textarea
                            id="body"
                            v-model="form.body"
                            rows="5"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError class="mt-2" :message="form.errors.body" />
                    </div>

                    <div class="flex flex-wrap gap-6">
                        <label class="flex items-center gap-3 text-sm">
                            <input
                                v-model="form.is_pinned"
                                type="checkbox"
                                class="size-4 rounded border-input"
                            />
                            Pin to top
                        </label>
                        <label class="flex items-center gap-3 text-sm">
                            <input
                                v-model="form.is_published"
                                type="checkbox"
                                class="size-4 rounded border-input"
                            />
                            Published
                        </label>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : editingId === null
                                      ? 'Post'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

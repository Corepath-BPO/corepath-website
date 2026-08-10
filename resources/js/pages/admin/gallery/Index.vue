<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Camera, ExternalLink, Images, Plus } from 'lucide-vue-next';
import { ref } from 'vue';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import * as adminGallery from '@/routes/admin/gallery';
import * as life from '@/routes/life';

type Album = {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    event_date: string | null;
    is_published: boolean;
    photos_count: number;
    cover: string | null;
};

defineProps<{ albums: Album[]; maxPerUpload: number }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Life at CorePath', href: adminGallery.index() },
        ],
    },
});

const dialogOpen = ref(false);

const form = useForm({
    title: '',
    description: '',
    event_date: '',
    is_published: false,
});

const openCreate = (): void => {
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = (): void => {
    // No onSuccess close: storing redirects into the new album, where photos
    // actually get added.
    form.post(adminGallery.store().url);
};

const formatDate = (iso: string): string =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
</script>

<template>
    <Head title="Life at CorePath" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Life at CorePath"
            description="Photo albums for the public culture page — events, celebrations, and everyday life in the office."
        >
            <template #actions>
                <Button
                    as-child
                    variant="outline"
                    class="border-white/30 bg-white/10 text-white hover:bg-white/20 hover:text-white"
                >
                    <a :href="life.index.url()" target="_blank" rel="noopener">
                        <ExternalLink class="h-4 w-4" />
                        View page
                    </a>
                </Button>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New album
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="albums.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Camera class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No albums yet</p>
            <p class="max-w-sm text-sm text-muted-foreground">
                Group photos into albums — a Christmas party, a team outing, an
                office tour — and publish the ones you want the public to see.
            </p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New album
            </Button>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="album in albums"
                :key="album.id"
                :href="adminGallery.edit(album.id).url"
                class="group"
            >
                <Card
                    class="h-full gap-0 overflow-hidden p-0 transition hover:border-primary hover:shadow-md"
                >
                    <div
                        class="relative bg-muted"
                        style="aspect-ratio: 16 / 10"
                    >
                        <img
                            v-if="album.cover"
                            :src="album.cover"
                            :alt="album.title"
                            class="h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                        />
                        <div
                            v-else
                            class="grid h-full w-full place-items-center text-muted-foreground"
                        >
                            <Camera class="h-7 w-7" />
                        </div>
                        <Badge
                            class="absolute top-3 left-3"
                            :variant="
                                album.is_published ? 'default' : 'secondary'
                            "
                        >
                            {{ album.is_published ? 'Published' : 'Draft' }}
                        </Badge>
                        <span
                            class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-background/85 px-2.5 py-1 text-xs font-semibold backdrop-blur-sm"
                        >
                            <Images class="h-3 w-3" />
                            {{ album.photos_count }}
                        </span>
                    </div>

                    <div class="p-4">
                        <p class="truncate font-semibold">{{ album.title }}</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{
                                album.event_date
                                    ? formatDate(album.event_date)
                                    : 'No date'
                            }}
                        </p>
                        <!--
                            An album with no photos cannot be shown publicly
                            even when it is marked published, so say so here
                            rather than leaving someone to wonder.
                        -->
                        <p
                            v-if="
                                album.is_published && album.photos_count === 0
                            "
                            class="mt-2 text-xs font-medium text-amber-600"
                        >
                            Published but empty — add photos to make it appear.
                        </p>
                    </div>
                </Card>
            </Link>
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>New album</DialogTitle>
                    <DialogDescription>
                        Name it first — you can add up to
                        {{ maxPerUpload }} photos at a time on the next screen.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-1.5">
                        <Label for="album_title">Title</Label>
                        <Input
                            id="album_title"
                            v-model="form.title"
                            placeholder="e.g. Christmas Party 2026"
                        />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="album_event_date">Date of the event</Label>
                        <Input
                            id="album_event_date"
                            v-model="form.event_date"
                            type="date"
                        />
                        <p class="text-xs text-muted-foreground">
                            Optional. Albums are ordered by this, so a late
                            upload still lands in the right place.
                        </p>
                        <InputError :message="form.errors.event_date" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="album_description">Description</Label>
                        <Textarea
                            id="album_description"
                            v-model="form.description"
                            rows="3"
                            placeholder="A sentence or two shown under the album title."
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="dialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Creating…' : 'Create album' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

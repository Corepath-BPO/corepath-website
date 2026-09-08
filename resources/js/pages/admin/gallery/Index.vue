<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Camera, ExternalLink, Images, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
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

type CategoryTab = { value: string; label: string; count: number };

const props = defineProps<{
    albums: Album[];
    category: string;
    categories: CategoryTab[];
    publicUrl: string;
    maxPerUpload: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Photo Albums', href: adminGallery.index() },
        ],
    },
});

const activeCategory = computed<CategoryTab | undefined>(() =>
    props.categories.find((tab) => tab.value === props.category),
);

/**
 * Both public pages are photo albums with the same mechanics, so one screen
 * manages them and the tab decides which page an album lands on.
 */
const copy = computed(() =>
    props.category === 'csr'
        ? {
              description:
                  'Photo albums for the public Community Services page — outreach, donation drives, and CSR activities.',
              placeholder: 'e.g. Feeding Programme — Barangay Poblacion',
          }
        : {
              description:
                  'Photo albums for the public culture page — events, celebrations, and everyday life in the office.',
              placeholder: 'e.g. Christmas Party 2026',
          },
);

const dialogOpen = ref(false);

const form = useForm({
    title: '',
    category: props.category,
    description: '',
    event_date: '',
    is_published: false,
});

const openCreate = (): void => {
    form.reset();
    form.clearErrors();
    // The new album belongs to the tab it was created from, and the tab can
    // have changed since this form was built.
    form.category = props.category;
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
    <Head :title="activeCategory?.label ?? 'Photo Albums'" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="activeCategory?.label ?? 'Photo Albums'"
            :description="copy.description"
        >
            <template #actions>
                <Button
                    as-child
                    variant="outline"
                    class="border-white/30 bg-white/10 text-white hover:bg-white/20 hover:text-white"
                >
                    <a :href="publicUrl" target="_blank" rel="noopener">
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

        <!--
            Two public pages, one screen. The tab is the album's destination,
            so it is picked before anything is uploaded rather than after.
        -->
        <div class="flex flex-wrap gap-2">
            <Link
                v-for="tab in categories"
                :key="tab.value"
                :href="
                    adminGallery.index.url({ query: { category: tab.value } })
                "
                :class="[
                    'inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium transition',
                    tab.value === category
                        ? 'border-primary bg-primary/10 text-primary'
                        : 'border-transparent bg-muted text-muted-foreground hover:bg-muted/70',
                ]"
            >
                {{ tab.label }}
                <span
                    class="grid h-5 min-w-5 place-items-center rounded-full bg-background px-1.5 text-xs font-semibold"
                >
                    {{ tab.count }}
                </span>
            </Link>
        </div>

        <EmptyState
            v-if="albums.length === 0"
            :icon="Camera"
            :title="`No ${activeCategory?.label ?? ''} albums yet`"
            description="Group photos into albums and publish the ones you want the public to see."
        >
            <Button type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                New album
            </Button>
        </EmptyState>

        <div
            v-else
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <Link
                v-for="album in albums"
                :key="album.id"
                :href="adminGallery.edit(album.id).url"
                class="group"
            >
                <Card
                    class="h-full gap-0 overflow-hidden p-0 transition hover:border-primary hover:shadow-md"
                >
                    <!-- The cover is pinned inside the ratio box rather
                         than laid out in it: a tall photo laid out normally
                         grows the box past its ratio, which is what made one
                         portrait cover stretch every card in the row. -->
                    <div
                        class="relative shrink-0 overflow-hidden bg-muted"
                        style="aspect-ratio: 16 / 10"
                    >
                        <img
                            v-if="album.cover"
                            :src="album.cover"
                            :alt="album.title"
                            class="absolute inset-0 h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                        />
                        <div
                            v-else
                            class="absolute inset-0 grid place-items-center text-muted-foreground"
                        >
                            <Camera class="h-7 w-7" />
                        </div>
                        <div
                            class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5"
                        >
                            <Badge
                                :variant="
                                    album.is_published ? 'default' : 'secondary'
                                "
                            >
                                {{ album.is_published ? 'Published' : 'Draft' }}
                            </Badge>
                            <!--
                                An album with no photos cannot be shown
                                publicly even when it is marked published, so
                                say so here. It rides on the cover rather than
                                under the title so one warned album does not
                                make every card in the row taller.
                            -->
                            <Badge
                                v-if="
                                    album.is_published &&
                                    album.photos_count === 0
                                "
                                variant="outline"
                                class="border-amber-500/40 bg-background/85 text-amber-600 backdrop-blur-sm"
                                title="Published but empty — add photos to make it appear."
                            >
                                Empty
                            </Badge>
                        </div>
                        <span
                            class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-background/85 px-2.5 py-1 text-xs font-semibold backdrop-blur-sm"
                        >
                            <Images class="h-3 w-3" />
                            {{ album.photos_count }}
                        </span>
                    </div>

                    <div class="p-4">
                        <p class="truncate font-semibold">{{ album.title }}</p>
                        <p
                            class="mt-0.5 truncate text-xs text-muted-foreground"
                        >
                            {{
                                album.event_date
                                    ? formatDate(album.event_date)
                                    : 'No date'
                            }}
                        </p>
                    </div>
                </Card>
            </Link>
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        New {{ activeCategory?.label ?? '' }} album
                    </DialogTitle>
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
                            :placeholder="copy.placeholder"
                        />
                        <InputError :message="form.errors.title" />
                        <InputError :message="form.errors.category" />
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

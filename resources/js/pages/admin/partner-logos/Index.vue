<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ExternalLink,
    Image,
    Pencil,
    Plus,
    Trash2,
    Upload,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/PartnerLogoController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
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
import * as adminPartnerLogos from '@/routes/admin/partner-logos';

const { confirm } = useConfirm();

type PartnerLogo = {
    id: number;
    name: string;
    logo_path: string;
    website_url: string | null;
    is_active: boolean;
    created_at: string;
};

defineProps<{
    partnerLogos: PartnerLogo[];
}>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const existingLogoPath = ref<string | null>(null);
const previewUrl = ref<string | null>(null);

const form = useForm({
    name: '',
    logo: null as File | null,
    website_url: '',
    is_active: true,
});

const previewSrc = computed(
    () => previewUrl.value ?? existingLogoPath.value ?? null,
);

const resetPreview = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = null;
};

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    resetPreview();
    form.logo = file;

    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
};

const openCreate = () => {
    editingId.value = null;
    existingLogoPath.value = null;
    resetPreview();
    form.reset();
    form.is_active = true;
    dialogOpen.value = true;
};

const openEdit = (logo: PartnerLogo) => {
    editingId.value = logo.id;
    existingLogoPath.value = logo.logo_path;
    resetPreview();
    form.name = logo.name;
    form.logo = null;
    form.website_url = logo.website_url ?? '';
    form.is_active = logo.is_active;
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    resetPreview();
    existingLogoPath.value = null;
    editingId.value = null;
    form.reset();
    form.is_active = true;
};

const submit = () => {
    const onSuccess = () => {
        closeDialog();
    };

    if (editingId.value !== null) {
        form.transform((data) => {
            const payload: Record<string, unknown> = {
                _method: 'PUT',
                name: data.name,
                // Empty means "no site", which the column stores as null.
                website_url: data.website_url || null,
                is_active: data.is_active,
            };

            if (data.logo) {
                payload.logo = data.logo;
            }

            return payload;
        }).post(update.url(editingId.value), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess,
    });
};

const remove = async (id: number) => {
    const ok = await confirm({
        title: 'Delete partner logo?',
        message: 'This removes the logo from the homepage trust strip.',
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(id), {
        preserveScroll: true,
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Partner Logos', href: adminPartnerLogos.index() },
        ],
    },
});
</script>

<template>
    <Head title="Partner Logos" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Partner Logos"
            description="Manage the partner/client company logos shown on the homepage. Logos are displayed alphabetically by name."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Logo
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="partnerLogos.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Image class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No partner logos yet</p>
            <p class="max-w-sm text-xs text-muted-foreground">
                Add company logos to display in the homepage trust strip.
            </p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Logo
            </Button>
        </div>

        <div v-else class="grid gap-4 md:grid-cols-2">
            <article
                v-for="logo in partnerLogos"
                :key="logo.id"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm dark:border-sidebar-border"
            >
                <div class="flex items-start gap-4">
                    <div
                        class="grid h-20 w-32 shrink-0 place-items-center rounded-lg bg-muted/40 px-3"
                    >
                        <img
                            :src="logo.logo_path"
                            :alt="logo.name"
                            class="max-h-14 w-auto object-contain"
                        />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold">{{ logo.name }}</h2>
                            <span
                                :class="[
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    logo.is_active
                                        ? 'bg-primary/10 text-primary'
                                        : 'bg-muted text-muted-foreground',
                                ]"
                            >
                                {{ logo.is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </div>
                        <p class="mt-1 truncate text-xs text-muted-foreground">
                            {{ logo.logo_path }}
                        </p>
                        <a
                            v-if="logo.website_url"
                            :href="logo.website_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-1 flex items-center gap-1 truncate text-xs font-medium text-primary hover:underline"
                        >
                            <ExternalLink class="h-3 w-3 shrink-0" />
                            {{ logo.website_url }}
                        </a>
                        <p v-else class="mt-1 text-xs text-muted-foreground">
                            No website linked
                        </p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="openEdit(logo)"
                            >
                                <Pencil class="h-4 w-4" />
                                Edit
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                size="sm"
                                @click="remove(logo.id)"
                            >
                                <Trash2 class="h-4 w-4" />
                                Delete
                            </Button>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <Dialog
            :open="dialogOpen"
            @update:open="
                (value) => (value ? (dialogOpen = true) : closeDialog())
            "
        >
            <DialogContent class="sm:max-w-xl">
                <form
                    class="space-y-5"
                    enctype="multipart/form-data"
                    @submit.prevent="submit"
                >
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null
                                    ? 'New Partner Logo'
                                    : 'Edit Partner Logo'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Upload a PNG, JPG, WEBP, or SVG (max 2 MB). Logos
                            display alphabetically in the homepage trust strip.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="name">
                            Company Name
                        </label>
                        <Input id="name" v-model="form.name" class="mt-2" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="website_url">
                            Website
                            <span class="font-normal text-muted-foreground">
                                (optional)
                            </span>
                        </label>
                        <Input
                            id="website_url"
                            v-model="form.website_url"
                            type="url"
                            placeholder="https://example.com"
                            class="mt-2"
                        />
                        <p class="mt-2 text-xs text-muted-foreground">
                            Visitors who click this logo on the homepage are
                            sent here, in a new tab. Leave blank and the logo
                            stays unclickable.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.website_url"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="logo">
                            Logo File
                        </label>

                        <div
                            class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center"
                        >
                            <div
                                class="grid h-20 w-32 shrink-0 place-items-center overflow-hidden rounded-lg border border-dashed border-sidebar-border/70 bg-muted/40 px-3"
                            >
                                <img
                                    v-if="previewSrc"
                                    :src="previewSrc"
                                    alt="Logo preview"
                                    class="max-h-14 w-auto object-contain"
                                />
                                <Image
                                    v-else
                                    class="h-6 w-6 text-muted-foreground"
                                />
                            </div>

                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm font-medium shadow-xs hover:bg-accent hover:text-accent-foreground"
                            >
                                <Upload class="h-4 w-4" />
                                {{
                                    editingId !== null && !form.logo
                                        ? 'Replace file'
                                        : 'Choose file'
                                }}
                                <input
                                    id="logo"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp,image/svg+xml,image/gif"
                                    class="sr-only"
                                    @change="onFileChange"
                                />
                            </label>
                        </div>

                        <p class="mt-2 text-xs text-muted-foreground">
                            <template v-if="form.logo">
                                Selected: {{ form.logo.name }}
                            </template>
                            <template v-else-if="editingId !== null">
                                Current logo will be kept unless you choose a
                                new file.
                            </template>
                        </p>

                        <InputError class="mt-2" :message="form.errors.logo" />
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Active (shown on homepage)
                    </label>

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
                                      ? 'Create'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

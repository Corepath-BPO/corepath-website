<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Image, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/PartnerLogoController';
import InputError from '@/components/InputError.vue';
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
import { dashboard } from '@/routes';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';

type PartnerLogo = {
    id: number;
    name: string;
    logo_path: string;
    is_active: boolean;
    created_at: string;
};

defineProps<{
    partnerLogos: PartnerLogo[];
}>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    logo_path: '',
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_active = true;
    dialogOpen.value = true;
};

const openEdit = (logo: PartnerLogo) => {
    editingId.value = logo.id;
    form.name = logo.name;
    form.logo_path = logo.logo_path;
    form.is_active = logo.is_active;
    dialogOpen.value = true;
};

const submit = () => {
    const onSuccess = () => {
        form.reset();
        form.is_active = true;
        editingId.value = null;
        dialogOpen.value = false;
    };

    if (editingId.value !== null) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onSuccess,
        });
        return;
    }

    form.post(store.url(), {
        preserveScroll: true,
        onSuccess,
    });
};

const remove = (id: number) => {
    if (!window.confirm('Delete this partner logo?')) {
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
        <div
            class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Partner Logos</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Manage the partner/client company logos shown on the
                    homepage. Logos are displayed alphabetically by name.
                </p>
            </div>

            <Button type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Logo
            </Button>
        </div>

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
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ logo.logo_path }}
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

        <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
            <DialogContent class="sm:max-w-xl">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null
                                    ? 'New Partner Logo'
                                    : 'Edit Partner Logo'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Logos appear in the homepage trust strip. Upload
                            files to <code>/public</code> and reference them
                            with a leading slash (e.g.
                            <code>/texra-realty.png</code>).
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
                        <label class="text-sm font-medium" for="logo_path">
                            Logo Path
                        </label>
                        <Input
                            id="logo_path"
                            v-model="form.logo_path"
                            placeholder="/texra-realty.png"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.logo_path"
                        />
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
                            @click="dialogOpen = false"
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

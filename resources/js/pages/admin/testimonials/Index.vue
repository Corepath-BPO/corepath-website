<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { MessageSquareQuote, Plus, Trash2, UserRound } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    store,
} from '@/actions/App/Http/Controllers/Admin/TestimonialController';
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
import * as adminTestimonials from '@/routes/admin/testimonials';

const { confirm } = useConfirm();

defineProps<{
    testimonials: Array<{
        id: number;
        name: string;
        title: string | null;
        company: string | null;
        quote: string;
        avatar_url: string | null;
        rating: number;
        is_published: boolean;
        created_at: string;
    }>;
}>();

const createModalOpen = ref(false);

const form = useForm({
    name: '',
    title: '',
    company: '',
    quote: '',
    avatar_url: '',
    rating: 5,
    is_published: true,
});

const submitTestimonial = () => {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.is_published = true;
            form.rating = 5;
            createModalOpen.value = false;
        },
    });
};

const deleteTestimonial = async (testimonialId: number) => {
    const ok = await confirm({
        title: 'Delete testimonial?',
        message: 'This permanently removes the testimonial.',
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(testimonialId), {
        preserveScroll: true,
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Testimonials', href: adminTestimonials.index() },
        ],
    },
});
</script>

<template>
    <Head title="Testimonials" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Testimonials"
            description="Manage client testimonials shown on the website."
        >
            <template #actions>
                <Button
                    type="button"
                    variant="secondary"
                    @click="createModalOpen = true"
                >
                    <Plus class="h-4 w-4" />
                    New Testimonial
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="testimonials.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <MessageSquareQuote class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No testimonials yet</p>
            <p class="max-w-sm text-xs text-muted-foreground">
                Add client testimonials to display on your homepage.
            </p>
            <Button type="button" class="mt-2" @click="createModalOpen = true">
                <Plus class="h-4 w-4" />
                New Testimonial
            </Button>
        </div>

        <div v-else class="grid gap-4">
            <article
                v-for="testimonial in testimonials"
                :key="testimonial.id"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm dark:border-sidebar-border"
            >
                <div class="flex items-start gap-4">
                    <img
                        v-if="testimonial.avatar_url"
                        :src="testimonial.avatar_url"
                        :alt="testimonial.name"
                        class="h-12 w-12 rounded-full object-cover"
                    />
                    <div
                        v-else
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"
                        :aria-label="testimonial.name"
                    >
                        <UserRound class="h-6 w-6" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div
                            class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between"
                        >
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-semibold">
                                        {{ testimonial.name }}
                                    </h2>
                                    <span
                                        :class="[
                                            'rounded-full px-2.5 py-1 text-xs font-medium',
                                            testimonial.is_published
                                                ? 'bg-primary/10 text-primary'
                                                : 'bg-muted text-muted-foreground',
                                        ]"
                                    >
                                        {{
                                            testimonial.is_published
                                                ? 'Published'
                                                : 'Draft'
                                        }}
                                    </span>
                                </div>
                                <p
                                    v-if="
                                        testimonial.title || testimonial.company
                                    "
                                    class="mt-1 text-sm text-muted-foreground"
                                >
                                    {{
                                        [testimonial.title, testimonial.company]
                                            .filter(Boolean)
                                            .join(', ')
                                    }}
                                </p>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ testimonial.created_at }}
                            </p>
                        </div>

                        <p class="mt-4 text-sm leading-6">
                            “{{ testimonial.quote }}”
                        </p>

                        <div class="mt-5 flex justify-end">
                            <Button
                                type="button"
                                variant="destructive"
                                size="sm"
                                @click="deleteTestimonial(testimonial.id)"
                            >
                                <Trash2 class="h-4 w-4" />
                                Delete
                            </Button>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <Dialog :open="createModalOpen" @update:open="createModalOpen = $event">
            <DialogContent class="sm:max-w-2xl">
                <form class="space-y-5" @submit.prevent="submitTestimonial">
                    <DialogHeader>
                        <DialogTitle>New Testimonial</DialogTitle>
                        <DialogDescription>
                            Add a client quote that can appear in the homepage
                            testimonial slider.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="name">
                                Name
                            </label>
                            <Input id="name" v-model="form.name" class="mt-2" />
                            <InputError
                                class="mt-2"
                                :message="form.errors.name"
                            />
                        </div>

                        <div>
                            <label class="text-sm font-medium" for="title">
                                Title
                            </label>
                            <Input
                                id="title"
                                v-model="form.title"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.title"
                            />
                        </div>

                        <div>
                            <label class="text-sm font-medium" for="company">
                                Company
                            </label>
                            <Input
                                id="company"
                                v-model="form.company"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.company"
                            />
                        </div>

                        <div>
                            <label class="text-sm font-medium" for="avatar_url">
                                Avatar URL
                            </label>
                            <Input
                                id="avatar_url"
                                v-model="form.avatar_url"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.avatar_url"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="quote">
                            Quote
                        </label>
                        <textarea
                            id="quote"
                            v-model="form.quote"
                            rows="5"
                            class="mt-2 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        ></textarea>
                        <InputError class="mt-2" :message="form.errors.quote" />
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="rating">
                                Rating
                            </label>
                            <Input
                                id="rating"
                                v-model.number="form.rating"
                                type="number"
                                min="1"
                                max="5"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.rating"
                            />
                        </div>

                        <label class="flex items-center gap-3 pt-7 text-sm">
                            <input
                                v-model="form.is_published"
                                type="checkbox"
                                class="size-4 rounded border-input"
                            />
                            Published on homepage
                        </label>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="createModalOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving...' : 'Create' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

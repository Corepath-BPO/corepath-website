<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Mail, Search, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { destroy } from '@/actions/App/Http/Controllers/Admin/ConsultationController';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminConsultations from '@/routes/admin/consultations';

const { confirm } = useConfirm();

const props = defineProps<{
    requests: Array<{
        id: number;
        name: string;
        email: string;
        phone: string | null;
        company: string | null;
        position_wanted: string | null;
        message: string;
        status: string;
        created_at: string;
    }>;
}>();

const search = ref('');

const filteredRequests = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.requests;
    }

    return props.requests.filter((request) =>
        [
            request.name,
            request.email,
            request.phone,
            request.company,
            request.position_wanted,
            request.message,
            request.status,
        ]
            .filter(Boolean)
            .some((value) => value!.toLowerCase().includes(term)),
    );
});

const deleteRequest = async (requestId: number) => {
    const ok = await confirm({
        title: 'Delete consultation?',
        message: 'This permanently removes the consultation request.',
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(requestId), {
        preserveScroll: true,
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Consultations',
                href: adminConsultations.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Consultations" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Consultations"
            description="Clients who asked for a consultation through the contact form."
        />

        <div class="flex sm:justify-end">
            <div class="relative w-full sm:max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    placeholder="Search requests..."
                    class="pl-9"
                />
            </div>
        </div>

        <div
            v-if="filteredRequests.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Mail class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No consultation requests yet</p>
            <p class="max-w-sm text-xs text-muted-foreground">
                {{
                    search
                        ? 'No consultation requests match your search.'
                        : 'When visitors submit the contact form on your website, requests will appear here.'
                }}
            </p>
        </div>

        <div v-else class="grid gap-4">
            <article
                v-for="request in filteredRequests"
                :key="request.id"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm dark:border-sidebar-border"
            >
                <div
                    class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold">
                                {{ request.name }}
                            </h2>
                            <span
                                class="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                            >
                                {{ request.status }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ request.email }}
                            <span v-if="request.phone">
                                · {{ request.phone }}
                            </span>
                        </p>
                        <p
                            v-if="request.company || request.position_wanted"
                            class="mt-2 text-sm text-muted-foreground"
                        >
                            <span v-if="request.company">
                                {{ request.company }}
                            </span>
                            <span
                                v-if="
                                    request.company && request.position_wanted
                                "
                            >
                                ·
                            </span>
                            <span v-if="request.position_wanted">
                                {{ request.position_wanted }}
                            </span>
                        </p>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ request.created_at }}
                    </p>
                </div>

                <p class="mt-4 text-sm leading-6 whitespace-pre-line">
                    {{ request.message }}
                </p>

                <div class="mt-5 flex justify-end">
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        @click="deleteRequest(request.id)"
                    >
                        <Trash2 class="h-4 w-4" />
                        Delete
                    </Button>
                </div>
            </article>
        </div>
    </div>
</template>

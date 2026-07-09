<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import {
    storeNote,
    update,
} from '@/actions/App/Http/Controllers/Admin/JobApplicationController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';

type Note = {
    id: number;
    body: string;
    author: string | null;
    created_at: string | null;
};

type Application = {
    id: number;
    full_name: string;
    email: string;
    phone: string;
    linkedin_url: string | null;
    portfolio_url: string | null;
    expected_salary: string | null;
    available_from: string | null;
    status: string;
    posting_title: string | null;
    applied_at: string | null;
    fit_score: number | null;
    fit_summary: string | null;
    screening_status: string;
    notes: Note[];
};

const props = defineProps<{
    application: Application;
    statuses: { value: string; label: string }[];
}>();

const changeStatus = (value: unknown) => {
    if (typeof value !== 'string') {
        return;
    }

    router.put(
        update(props.application.id).url,
        { status: value },
        { preserveScroll: true },
    );
};

const fitScoreClasses = (score: number) => {
    if (score >= 75) {
        return 'text-emerald-600';
    }

    if (score >= 50) {
        return 'text-amber-600';
    }

    return 'text-rose-600';
};

const noteForm = useForm({ body: '' });

const addNote = () => {
    noteForm.post(storeNote(props.application.id).url, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
            { title: 'Applications', href: adminApplications.index() },
        ],
    },
});
</script>

<template>
    <Head :title="application.full_name" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="application.full_name"
            :description="`Applied for ${application.posting_title ?? 'a role'} · ${application.applied_at ?? ''}`"
        >
            <template #actions>
                <Button type="button" variant="secondary" as-child>
                    <a
                        :href="adminApplications.resume(application.id).url"
                        target="_blank"
                        rel="noopener"
                    >
                        <ExternalLink class="h-4 w-4" />
                        Open in new tab
                    </a>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">AI fit assessment</h2>
                    <div
                        v-if="
                            application.screening_status === 'completed' &&
                            application.fit_score !== null
                        "
                        class="mt-3 flex items-start gap-4"
                    >
                        <p
                            :class="[
                                'text-3xl font-bold',
                                fitScoreClasses(application.fit_score),
                            ]"
                        >
                            {{ application.fit_score }}%
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ application.fit_summary }}
                        </p>
                    </div>
                    <p
                        v-else-if="
                            application.screening_status === 'pending' ||
                            application.screening_status === 'processing'
                        "
                        class="mt-3 text-sm text-muted-foreground"
                    >
                        Screening in progress…
                    </p>
                    <p v-else class="mt-3 text-sm text-muted-foreground">
                        Automated screening unavailable
                    </p>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Contact</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Email</dt>
                            <dd>{{ application.email }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Phone</dt>
                            <dd>{{ application.phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">LinkedIn</dt>
                            <dd>
                                <a
                                    v-if="application.linkedin_url"
                                    :href="application.linkedin_url"
                                    class="text-primary hover:underline"
                                    target="_blank"
                                    rel="noopener"
                                    >Profile</a
                                ><span v-else>—</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Portfolio</dt>
                            <dd>
                                <a
                                    v-if="application.portfolio_url"
                                    :href="application.portfolio_url"
                                    class="text-primary hover:underline"
                                    target="_blank"
                                    rel="noopener"
                                    >Link</a
                                ><span v-else>—</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Expected salary
                            </dt>
                            <dd>{{ application.expected_salary ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">
                                Available from
                            </dt>
                            <dd>{{ application.available_from ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Resume</h2>
                    <iframe
                        :src="adminApplications.resume(application.id).url"
                        class="mt-3 h-[600px] w-full rounded-lg border border-sidebar-border/70"
                        title="Resume PDF"
                    ></iframe>
                </div>
            </div>

            <div class="space-y-6">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Status</h2>
                    <Select
                        :model-value="application.status"
                        @update:model-value="changeStatus"
                    >
                        <SelectTrigger class="mt-3 w-full"
                            ><SelectValue
                        /></SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="s in statuses"
                                :key="s.value"
                                :value="s.value"
                                >{{ s.label }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Internal notes</h2>
                    <form class="mt-3 space-y-2" @submit.prevent="addNote">
                        <textarea
                            v-model="noteForm.body"
                            rows="3"
                            placeholder="Add a private note…"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError :message="noteForm.errors.body" />
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="noteForm.processing"
                            >Add note</Button
                        >
                    </form>
                    <ul class="mt-4 space-y-3">
                        <li
                            v-for="note in application.notes"
                            :key="note.id"
                            class="rounded-lg bg-muted/40 p-3 text-sm"
                        >
                            <p class="whitespace-pre-wrap">{{ note.body }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ note.author ?? 'Someone' }} ·
                                {{ note.created_at }}
                            </p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>

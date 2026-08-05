<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Download,
    ExternalLink,
    FileImage,
    Link2,
    Users,
} from 'lucide-vue-next';
import { computed, ref, watchEffect } from 'vue';
import { toast } from 'vue-sonner';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { renderPostingPoster, renderPostingQr } from '@/lib/postingQr';
import { dashboard } from '@/routes';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';
import * as careers from '@/routes/careers';

type Posting = {
    id: number;
    title: string;
    slug: string;
    location: string | null;
    employment_type: string;
    department_name: string | null;
    description: string;
    banner_path: string | null;
    is_published: boolean;
    is_open: boolean;
    published_at: string | null;
    closes_at: string | null;
    created_at: string | null;
};

type Application = {
    id: number;
    full_name: string;
    email: string;
    status: string;
    status_label: string;
    fit_score: number | null;
    screening_status: string;
    applied_at: string | null;
};

type Analytics = {
    views: number;
    views_30d: number;
    visitors: number;
    apply_views: number;
    conversion: number | null;
};

const props = defineProps<{
    posting: Posting;
    applications: Application[];
    statusCounts: Record<string, number>;
    analytics: Analytics;
}>();

const statusClasses = (status: string) =>
    ({
        new: 'bg-blue-500/10 text-blue-600',
        reviewing: 'bg-amber-500/10 text-amber-600',
        shortlisted: 'bg-emerald-500/10 text-emerald-600',
        interviewing: 'bg-teal-500/10 text-teal-600',
        rejected: 'bg-rose-500/10 text-rose-600',
        hired: 'bg-violet-500/10 text-violet-600',
    })[status] ?? 'bg-muted text-muted-foreground';

const fitScoreClasses = (score: number) => {
    if (score >= 75) {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (score >= 50) {
        return 'bg-amber-500/10 text-amber-600';
    }

    return 'bg-rose-500/10 text-rose-600';
};

/**
 * Published and open are not the same thing: a posting past its closing date is
 * still published but no longer accepts applications, and the public page 404s.
 */
const state = computed(() => {
    if (!props.posting.is_published) {
        return { label: 'Draft', classes: 'bg-muted text-muted-foreground' };
    }

    return props.posting.is_open
        ? { label: 'Published', classes: 'bg-emerald-500/10 text-emerald-600' }
        : { label: 'Closed', classes: 'bg-rose-500/10 text-rose-600' };
});

const summary = computed(() => [
    { label: 'Total', value: props.applications.length },
    { label: 'New', value: props.statusCounts.new ?? 0 },
    { label: 'Reviewing', value: props.statusCounts.reviewing ?? 0 },
    { label: 'Shortlisted', value: props.statusCounts.shortlisted ?? 0 },
    { label: 'Interviewing', value: props.statusCounts.interviewing ?? 0 },
    { label: 'Hired', value: props.statusCounts.hired ?? 0 },
]);

/**
 * Absolute, because the point of copying is to paste it somewhere outside the
 * app -- a job board, an email, a message. Wayfinder returns a path.
 */
const publicUrl = computed(
    () => `${window.location.origin}${careers.show.url(props.posting.slug)}`,
);

const qrImage = ref('');

// Drawn at 2x the displayed size so it stays crisp on a retina screen.
watchEffect(async () => {
    if (!props.posting.is_open) {
        qrImage.value = '';

        return;
    }

    const canvas = await renderPostingQr(publicUrl.value, 360);
    qrImage.value = canvas.toDataURL('image/png');
});

const posterSubtitle = computed(() =>
    [props.posting.employment_type, props.posting.location]
        .filter(Boolean)
        .join(' · '),
);

const download = (dataUrl: string, suffix: string): void => {
    const link = document.createElement('a');
    link.href = dataUrl;
    link.download = `${props.posting.slug}-${suffix}.png`;
    link.click();
};

const downloadQr = async (): Promise<void> => {
    const canvas = await renderPostingQr(publicUrl.value, 1024);
    download(canvas.toDataURL('image/png'), 'qr');
};

const downloadPoster = async (): Promise<void> => {
    download(
        await renderPostingPoster({
            title: props.posting.title,
            subtitle: posterSubtitle.value,
            url: publicUrl.value,
        }),
        'poster',
    );
};

const copyLink = async (): Promise<void> => {
    try {
        await navigator.clipboard.writeText(publicUrl.value);
        toast.success('Link copied.');
    } catch {
        // The Clipboard API needs a secure context and permission, so it can
        // refuse. Showing the URL beats a button that silently does nothing.
        toast.error('Could not copy. The link is: ' + publicUrl.value);
    }
};

/** Blank fields are dropped rather than listed as empty rows. */
const details = computed<[string, string][]>(() =>
    (
        [
            ['Department', props.posting.department_name],
            ['Location', props.posting.location],
            ['Employment type', props.posting.employment_type],
            ['Published', props.posting.published_at],
            ['Closes', props.posting.closes_at],
            ['Created', props.posting.created_at],
        ] as [string, string | null][]
    ).filter((entry): entry is [string, string] => Boolean(entry[1])),
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
        ],
    },
});
</script>

<template>
    <Head :title="posting.title" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="posting.title"
            :description="`${posting.employment_type}${posting.location ? ` · ${posting.location}` : ''}`"
        >
            <template #actions>
                <!-- Both only for a live posting: the public route 404s on a
                     draft or a closed one, so the link would be a dead end and
                     copying it would spread a broken URL. -->
                <template v-if="posting.is_open">
                    <Button type="button" variant="secondary" @click="copyLink">
                        <Link2 class="h-4 w-4" />
                        Copy link
                    </Button>
                    <Button type="button" variant="secondary" as-child>
                        <a :href="publicUrl" target="_blank" rel="noopener">
                            <ExternalLink class="h-4 w-4" />
                            View on site
                        </a>
                    </Button>
                </template>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-sm font-semibold">Posting</h2>
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                state.classes,
                            ]"
                        >
                            {{ state.label }}
                        </span>
                    </div>

                    <img
                        v-if="posting.banner_path"
                        :src="posting.banner_path"
                        :alt="posting.title"
                        class="mt-4 w-full rounded-lg object-cover"
                    />

                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div v-for="[label, value] in details" :key="label">
                            <dt class="text-muted-foreground">{{ label }}</dt>
                            <dd class="font-medium">{{ value }}</dd>
                        </div>
                    </dl>

                    <!-- Sanitized server-side before storage. -->
                    <div
                        class="rich-text mt-5 max-w-none border-t border-sidebar-border/60 pt-5 text-sm"
                        v-html="posting.description"
                    ></div>
                </div>

                <div
                    v-if="applications.length === 0"
                    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-16 text-center dark:border-sidebar-border"
                >
                    <div
                        class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
                    >
                        <Users class="h-5 w-5" />
                    </div>
                    <p class="text-sm font-medium">Nobody has applied yet</p>
                </div>

                <div
                    v-else
                    class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
                >
                    <table class="w-full text-sm">
                        <thead
                            class="border-b border-sidebar-border/60 bg-muted/30"
                        >
                            <tr class="text-xs text-muted-foreground">
                                <th class="px-5 py-3 text-left font-semibold">
                                    Applicant
                                </th>
                                <th class="px-5 py-3 text-left font-semibold">
                                    Status
                                </th>
                                <th class="px-5 py-3 text-left font-semibold">
                                    Fit
                                </th>
                                <th class="px-5 py-3 text-left font-semibold">
                                    Applied
                                </th>
                                <th class="px-5 py-3 text-right font-semibold">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="application in applications"
                                :key="application.id"
                                class="border-b border-sidebar-border/40 last:border-0"
                            >
                                <td class="px-5 py-3">
                                    <p class="font-medium">
                                        {{ application.full_name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ application.email }}
                                    </p>
                                </td>
                                <td class="px-5 py-3">
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                                            statusClasses(application.status),
                                        ]"
                                    >
                                        {{ application.status_label }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <span
                                        v-if="application.fit_score !== null"
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                                            fitScoreClasses(
                                                application.fit_score,
                                            ),
                                        ]"
                                    >
                                        {{ application.fit_score }}%
                                    </span>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                    >
                                        —
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-muted-foreground">
                                    {{ application.applied_at }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        as-child
                                    >
                                        <Link
                                            :href="
                                                adminApplications.show(
                                                    application.id,
                                                ).url
                                            "
                                        >
                                            Review
                                        </Link>
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-6">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Public traffic</h2>
                    <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg bg-muted/40 p-3">
                            <dt class="text-xs text-muted-foreground">
                                Total views
                            </dt>
                            <dd class="mt-1 text-xl font-bold">
                                {{ analytics.views }}
                            </dd>
                            <dd class="text-xs text-muted-foreground">
                                all time · {{ analytics.views_30d }} in the last
                                30 days
                            </dd>
                        </div>
                        <div class="rounded-lg bg-muted/40 p-3">
                            <dt class="text-xs text-muted-foreground">
                                Unique visitors
                            </dt>
                            <dd class="mt-1 text-xl font-bold">
                                {{ analytics.visitors }}
                            </dd>
                        </div>
                        <div class="rounded-lg bg-muted/40 p-3">
                            <dt class="text-xs text-muted-foreground">
                                Opened the form
                            </dt>
                            <dd class="mt-1 text-xl font-bold">
                                {{ analytics.apply_views }}
                            </dd>
                        </div>
                        <div class="rounded-lg bg-muted/40 p-3">
                            <dt class="text-xs text-muted-foreground">
                                Applied
                            </dt>
                            <dd class="mt-1 text-xl font-bold">
                                <template v-if="analytics.conversion !== null">
                                    {{ analytics.conversion }}%
                                </template>
                                <span v-else class="text-muted-foreground">
                                    —
                                </span>
                            </dd>
                            <dd class="text-xs text-muted-foreground">
                                of page views
                            </dd>
                        </div>
                    </dl>
                    <p class="mt-3 text-xs text-muted-foreground">
                        Signed-in staff are not counted, so previewing your own
                        posting will not skew these.
                    </p>
                </div>

                <!-- Only for a live posting: the public route 404s on a draft
                     or a closed one, and a printed QR outlives the poster it
                     is on -- pointing one at a dead page is worse than not
                     offering it. -->
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Applications</h2>
                    <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                        <div
                            v-for="item in summary"
                            :key="item.label"
                            class="rounded-lg bg-muted/40 p-3"
                        >
                            <dt class="text-xs text-muted-foreground">
                                {{ item.label }}
                            </dt>
                            <dd class="mt-1 text-xl font-bold">
                                {{ item.value }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div
                    v-if="posting.is_open"
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Scan to apply</h2>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Points at the public posting. Good for posters, flyers,
                        and job fairs.
                    </p>

                    <div
                        class="mt-4 rounded-xl bg-gradient-to-b from-[#0b2545] to-[#123a63] p-5"
                    >
                        <img
                            v-if="qrImage"
                            :src="qrImage"
                            :alt="`QR code linking to the ${posting.title} posting`"
                            class="mx-auto w-44 rounded-lg bg-white p-2"
                        />
                        <div
                            v-else
                            class="mx-auto h-44 w-44 animate-pulse rounded-lg bg-white/10"
                        ></div>
                        <p
                            class="mt-4 text-center text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                        >
                            Scan to apply
                        </p>
                        <p
                            class="mt-1 text-center text-[0.7rem] break-all text-white/60"
                        >
                            {{ publicUrl }}
                        </p>
                    </div>

                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        <Button
                            type="button"
                            variant="secondary"
                            @click="downloadPoster"
                        >
                            <FileImage class="h-4 w-4" />
                            Poster
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="downloadQr"
                        >
                            <Download class="h-4 w-4" />
                            QR only
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

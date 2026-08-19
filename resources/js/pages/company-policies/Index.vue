<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Download,
    ExternalLink,
    FileText,
    Paperclip,
    ScrollText,
    Search,
    Sparkles,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogDescription,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import * as companyPolicies from '@/routes/company-policies';
import * as policyAttachments from '@/routes/company-policies/attachments';

type PolicyListing = {
    title: string;
    slug: string;
    summary: string;
    effective_date: string | null;
    attachments_count: number;
};

type Group = {
    category: string;
    label: string;
    policies: PolicyListing[];
};

type Attachment = {
    id: number;
    name: string;
    original_name: string;
    size: number;
};

type Reading = {
    policy: {
        title: string;
        slug: string;
        category_label: string;
        summary: string | null;
        body: string;
        effective_date: string | null;
        updated_at: string | null;
        attachments: Attachment[];
    };
    siblings: {
        previous: { title: string; slug: string } | null;
        next: { title: string; slug: string } | null;
    };
};

const props = defineProps<{
    profile: {
        mission: string | null;
        vision: string | null;
        core_values: string | null;
    } | null;
    groups: Group[];
    /** The policy being read, fetched on demand when one is opened. */
    policy: Reading | null;
}>();

const dialogOpen = ref(false);
const openSlug = ref<string | null>(null);

/**
 * Opens a policy in the dialog and fetches its body.
 *
 * A partial reload rather than a payload sent up front: every policy body is
 * the entire handbook, and shipping it on a page that mostly gets skimmed
 * would be several hundred kilobytes nobody reads. The slug goes into the URL
 * so the open policy survives a refresh and can be linked to.
 */
function openPolicy(slug: string): void {
    openSlug.value = slug;
    dialogOpen.value = true;

    if (props.policy?.policy.slug === slug) {
        return;
    }

    router.get(
        companyPolicies.index.url(),
        { policy: slug },
        {
            only: ['policy'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

/** True while the body for the policy just clicked is still on its way. */
const loading = computed(
    () =>
        openSlug.value !== null && props.policy?.policy.slug !== openSlug.value,
);

// A policy already named in the URL -- a refresh, or a shared link -- opens on
// arrival rather than leaving the reader on a list they did not ask for.
onMounted(() => {
    if (props.policy !== null) {
        openPolicy(props.policy.policy.slug);
    }
});

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

const search = ref('');

const visibleGroups = computed<Group[]>(() => {
    const term = search.value.trim().toLowerCase();

    if (term === '') {
        return props.groups;
    }

    return props.groups
        .map((group) => ({
            ...group,
            policies: group.policies.filter(
                (policy) =>
                    policy.title.toLowerCase().includes(term) ||
                    policy.summary.toLowerCase().includes(term) ||
                    group.label.toLowerCase().includes(term),
            ),
        }))
        .filter((group) => group.policies.length > 0);
});

const totalPolicies = computed(() =>
    props.groups.reduce((count, group) => count + group.policies.length, 0),
);

function formatDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Company Policies', href: companyPolicies.index() },
        ],
    },
});
</script>

<template>
    <Head title="Company Policies" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Company Policies"
            description="How we work here — the rules, benefits, and standards that apply to everyone."
        />

        <!-- MISSION, VISION, VALUES -->
        <Card v-if="profile" class="border-primary/20 bg-primary/5">
            <CardContent class="grid gap-6 pt-6 md:grid-cols-3">
                <div v-if="profile.mission">
                    <p
                        class="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wider text-primary uppercase"
                    >
                        <Sparkles class="h-3.5 w-3.5" />
                        Our Mission
                    </p>
                    <div class="rich-text text-sm" v-html="profile.mission" />
                </div>
                <div v-if="profile.vision">
                    <p
                        class="mb-2 text-xs font-semibold tracking-wider text-primary uppercase"
                    >
                        Our Vision
                    </p>
                    <div class="rich-text text-sm" v-html="profile.vision" />
                </div>
                <div v-if="profile.core_values">
                    <p
                        class="mb-2 text-xs font-semibold tracking-wider text-primary uppercase"
                    >
                        Core Values
                    </p>
                    <div
                        class="rich-text text-sm"
                        v-html="profile.core_values"
                    />
                </div>
            </CardContent>
        </Card>

        <template v-if="totalPolicies">
            <div class="relative max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    class="pl-9"
                    placeholder="Search policies"
                    aria-label="Search policies"
                />
            </div>

            <div
                v-for="group in visibleGroups"
                :key="group.category"
                class="space-y-2"
            >
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.label }}
                </h2>

                <Card class="divide-y overflow-hidden p-0">
                    <button
                        v-for="policy in group.policies"
                        :key="policy.slug"
                        type="button"
                        class="flex w-full cursor-pointer items-center gap-4 p-4 text-left transition hover:bg-muted/60"
                        @click="openPolicy(policy.slug)"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{
                                    policy.title
                                }}</span>
                                <Badge
                                    v-if="policy.attachments_count"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Paperclip class="h-3 w-3" />
                                    {{ policy.attachments_count }}
                                </Badge>
                            </div>
                            <p class="mt-0.5 text-sm text-muted-foreground">
                                {{ policy.summary }}
                            </p>
                            <p
                                v-if="policy.effective_date"
                                class="mt-0.5 text-xs text-muted-foreground"
                            >
                                Effective
                                {{ formatDate(policy.effective_date) }}
                            </p>
                        </div>
                        <ChevronRight
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />
                    </button>
                </Card>
            </div>

            <p
                v-if="!visibleGroups.length"
                class="text-sm text-muted-foreground"
            >
                No policy matches “{{ search }}”.
            </p>
        </template>

        <!-- EMPTY -->
        <Card v-else class="flex flex-col items-center gap-2 p-10 text-center">
            <ScrollText class="h-10 w-10 text-muted-foreground" />
            <p class="font-semibold">No policies published yet</p>
            <p class="text-sm text-muted-foreground">
                They will appear here as soon as the company publishes them.
            </p>
        </Card>

        <!--
            Scrolls inside itself: a policy runs to several screens, and a
            dialog that grows past the viewport takes its close button with it.
        -->
        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent class="sm:max-w-3xl">
                <!-- Waiting on the body. -->
                <template v-if="loading">
                    <DialogHeader>
                        <DialogTitle class="text-left">Loading…</DialogTitle>
                        <DialogDescription class="sr-only">
                            Fetching the policy
                        </DialogDescription>
                    </DialogHeader>
                    <div class="animate-pulse space-y-3">
                        <div class="h-3 w-1/3 rounded bg-muted" />
                        <div class="h-3 w-full rounded bg-muted" />
                        <div class="h-3 w-full rounded bg-muted" />
                        <div class="h-3 w-4/5 rounded bg-muted" />
                        <div class="h-3 w-2/3 rounded bg-muted" />
                    </div>
                </template>

                <template v-else-if="props.policy">
                    <DialogHeader>
                        <Badge variant="secondary" class="w-fit">
                            {{ props.policy.policy.category_label }}
                        </Badge>
                        <DialogTitle class="text-left break-words">
                            {{ props.policy.policy.title }}
                        </DialogTitle>
                        <DialogDescription class="text-left">
                            <template v-if="props.policy.policy.summary">
                                {{ props.policy.policy.summary }}
                            </template>
                            <span class="mt-1 block text-xs">
                                <template
                                    v-if="props.policy.policy.effective_date"
                                >
                                    Effective
                                    {{
                                        formatDate(
                                            props.policy.policy.effective_date,
                                        )
                                    }}
                                    ·
                                </template>
                                Last updated
                                {{ props.policy.policy.updated_at }}
                            </span>
                        </DialogDescription>
                    </DialogHeader>

                    <div
                        v-if="props.policy.policy.body"
                        class="rich-text max-w-none"
                        v-html="props.policy.policy.body"
                    />

                    <!--
                        FILES

                        The policy itself when it was uploaded rather than
                        written, so it is not labelled as an afterthought.
                    -->
                    <section
                        v-if="props.policy.policy.attachments.length"
                        class="space-y-2"
                        :class="props.policy.policy.body ? 'border-t pt-4' : ''"
                    >
                        <h2 class="text-sm font-semibold">
                            {{
                                props.policy.policy.body
                                    ? 'Files'
                                    : 'Read the policy'
                            }}
                        </h2>
                        <a
                            v-for="attachment in props.policy.policy
                                .attachments"
                            :key="attachment.id"
                            :href="
                                policyAttachments.show.url([
                                    props.policy.policy.slug,
                                    attachment.id,
                                ])
                            "
                            class="flex items-center gap-3 rounded-md border p-3 transition hover:bg-muted/60"
                        >
                            <FileText
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ attachment.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ attachment.original_name }} ·
                                    {{ formatSize(attachment.size) }}
                                </p>
                            </div>
                            <Download
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                        </a>
                    </section>

                    <!--
                        Previous and next, so the handbook still reads as pages
                        that follow each other. The full page stays available
                        for printing, which a dialog cannot do.
                    -->
                    <nav
                        class="flex flex-wrap items-center justify-between gap-2 border-t pt-4"
                    >
                        <Button
                            v-if="props.policy.siblings.previous"
                            variant="outline"
                            size="sm"
                            @click="
                                openPolicy(props.policy.siblings.previous.slug)
                            "
                        >
                            <ChevronLeft class="h-4 w-4" />
                            {{ props.policy.siblings.previous.title }}
                        </Button>
                        <span v-else />
                        <div class="flex items-center gap-2">
                            <Button variant="ghost" size="sm" as-child>
                                <Link
                                    :href="
                                        companyPolicies.show(
                                            props.policy.policy.slug,
                                        )
                                    "
                                >
                                    <ExternalLink class="h-4 w-4" />
                                    Full page
                                </Link>
                            </Button>
                            <Button
                                v-if="props.policy.siblings.next"
                                variant="outline"
                                size="sm"
                                @click="
                                    openPolicy(props.policy.siblings.next.slug)
                                "
                            >
                                {{ props.policy.siblings.next.title }}
                                <ChevronRight class="h-4 w-4" />
                            </Button>
                        </div>
                    </nav>
                </template>
            </DialogScrollContent>
        </Dialog>
    </div>
</template>

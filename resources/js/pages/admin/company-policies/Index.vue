<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Eye,
    EyeOff,
    Paperclip,
    Pencil,
    Plus,
    ScrollText,
    Sparkles,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    create,
    destroy,
    edit,
    reorder,
    toggle,
} from '@/actions/App/Http/Controllers/Admin/CompanyPolicyController';
import { update as updateProfile } from '@/actions/App/Http/Controllers/Admin/CompanyProfileController';
import PageHeader from '@/components/PageHeader.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminCompanyPolicies from '@/routes/admin/company-policies';
import * as companyPolicies from '@/routes/company-policies';

type Policy = {
    id: number;
    title: string;
    slug: string;
    category: string;
    category_label: string;
    summary: string;
    effective_date: string | null;
    is_published: boolean;
    attachments_count: number;
    author_name: string | null;
    updated_at: string | null;
};

const props = defineProps<{
    profile: {
        vision: string | null;
        mission: string | null;
        core_values: string | null;
        updated_by: string | null;
        updated_at: string | null;
    };
    categories: { value: string; label: string }[];
    policies: Policy[];
}>();

const { confirm } = useConfirm();

const editingProfile = ref(false);

const profileForm = useForm({
    vision: props.profile.vision ?? '',
    mission: props.profile.mission ?? '',
    core_values: props.profile.core_values ?? '',
});

/** Policies in handbook order, split into the categories that have any. */
const groups = computed(() =>
    props.categories
        .map((category) => ({
            ...category,
            policies: props.policies.filter(
                (policy) => policy.category === category.value,
            ),
        }))
        .filter((group) => group.policies.length > 0),
);

const publishedCount = computed(
    () => props.policies.filter((policy) => policy.is_published).length,
);

const hasProfile = computed(() =>
    [
        props.profile.vision,
        props.profile.mission,
        props.profile.core_values,
    ].some((value) => (value ?? '').replace(/<[^>]*>/g, '').trim() !== ''),
);

function openProfileEditor(): void {
    profileForm.vision = props.profile.vision ?? '';
    profileForm.mission = props.profile.mission ?? '';
    profileForm.core_values = props.profile.core_values ?? '';
    editingProfile.value = true;
}

function saveProfile(): void {
    profileForm.put(updateProfile.url(), {
        preserveScroll: true,
        onSuccess: () => {
            editingProfile.value = false;
        },
    });
}

/**
 * Move a policy one place within its category.
 *
 * The whole list's order is sent, not just the moved policy: a move changes
 * the position of the one it passed too.
 */
function move(policy: Policy, direction: -1 | 1): void {
    const siblings = props.policies.filter(
        (candidate) => candidate.category === policy.category,
    );
    const at = siblings.findIndex((candidate) => candidate.id === policy.id);
    const swapWith = siblings[at + direction];

    if (!swapWith) {
        return;
    }

    const ids = props.policies.map((candidate) => {
        if (candidate.id === policy.id) {
            return swapWith.id;
        }

        if (candidate.id === swapWith.id) {
            return policy.id;
        }

        return candidate.id;
    });

    router.post(reorder.url(), { ids }, { preserveScroll: true });
}

function isFirstInCategory(policy: Policy): boolean {
    const siblings = props.policies.filter(
        (c) => c.category === policy.category,
    );

    return siblings[0]?.id === policy.id;
}

function isLastInCategory(policy: Policy): boolean {
    const siblings = props.policies.filter(
        (c) => c.category === policy.category,
    );

    return siblings[siblings.length - 1]?.id === policy.id;
}

async function remove(policy: Policy): Promise<void> {
    const ok = await confirm({
        title: 'Delete policy?',
        message: `Delete "${policy.title}"? Staff will no longer see it, and its files are deleted with it.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(policy.slug), { preserveScroll: true });
    }
}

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
            { title: 'Company Policies', href: adminCompanyPolicies.index() },
        ],
    },
});
</script>

<template>
    <Head title="Company Policies" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Company Policies"
            description="The handbook every staff member reads. Published policies appear under Company Policies in their personal workspace."
        >
            <template #actions>
                <Button variant="secondary" as-child>
                    <Link :href="companyPolicies.index()">
                        <Eye class="h-4 w-4" />
                        View as staff
                    </Link>
                </Button>
                <Button variant="secondary" as-child>
                    <Link :href="create()">
                        <Plus class="h-4 w-4" />
                        New policy
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <!-- VISION, MISSION, VALUES -->
        <Card>
            <CardHeader
                class="flex flex-row items-start justify-between gap-4 space-y-0"
            >
                <div>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Sparkles class="h-4 w-4 text-primary" />
                        Vision, Mission & Core Values
                    </CardTitle>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Shown at the top of the handbook.
                        <template v-if="profile.updated_at">
                            Updated {{ profile.updated_at
                            }}<template v-if="profile.updated_by">
                                by {{ profile.updated_by }}</template
                            >.
                        </template>
                    </p>
                </div>
                <Button
                    v-if="!editingProfile"
                    variant="outline"
                    size="sm"
                    @click="openProfileEditor"
                >
                    <Pencil class="h-3.5 w-3.5" />
                    {{ hasProfile ? 'Edit' : 'Add' }}
                </Button>
                <Button
                    v-else
                    variant="ghost"
                    size="sm"
                    @click="editingProfile = false"
                >
                    <X class="h-3.5 w-3.5" />
                    Cancel
                </Button>
            </CardHeader>

            <CardContent>
                <!-- Reading -->
                <div v-if="!editingProfile">
                    <div v-if="hasProfile" class="grid gap-6 md:grid-cols-3">
                        <div v-if="profile.vision">
                            <p
                                class="mb-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Vision
                            </p>
                            <div
                                class="rich-text text-sm"
                                v-html="profile.vision"
                            />
                        </div>
                        <div v-if="profile.mission">
                            <p
                                class="mb-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Mission
                            </p>
                            <div
                                class="rich-text text-sm"
                                v-html="profile.mission"
                            />
                        </div>
                        <div v-if="profile.core_values">
                            <p
                                class="mb-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Core Values
                            </p>
                            <div
                                class="rich-text text-sm"
                                v-html="profile.core_values"
                            />
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        Nothing written yet. Staff see this section only once it
                        has content.
                    </p>
                </div>

                <!-- Editing -->
                <div v-else class="space-y-4">
                    <div class="space-y-2">
                        <Label>Vision</Label>
                        <RichTextEditor
                            v-model="profileForm.vision"
                            placeholder="Where the company is headed."
                            min-height="min-h-28"
                        />
                    </div>
                    <div class="space-y-2">
                        <Label>Mission</Label>
                        <RichTextEditor
                            v-model="profileForm.mission"
                            placeholder="Why the company exists."
                            min-height="min-h-28"
                        />
                    </div>
                    <div class="space-y-2">
                        <Label>Core Values</Label>
                        <RichTextEditor
                            v-model="profileForm.core_values"
                            placeholder="The behaviour expected of everyone — a list works well here."
                            min-height="min-h-28"
                        />
                    </div>
                    <div class="flex gap-2">
                        <Button
                            :disabled="profileForm.processing"
                            @click="saveProfile"
                        >
                            Save
                        </Button>
                        <Button
                            variant="ghost"
                            :disabled="profileForm.processing"
                            @click="editingProfile = false"
                        >
                            Cancel
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- POLICIES -->
        <div v-if="policies.length" class="space-y-6">
            <p class="text-sm text-muted-foreground">
                {{ policies.length }}
                {{ policies.length === 1 ? 'policy' : 'policies' }} ·
                {{ publishedCount }} visible to staff
            </p>

            <div v-for="group in groups" :key="group.value" class="space-y-2">
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.label }}
                </h2>

                <Card
                    v-for="policy in group.policies"
                    :key="policy.id"
                    class="p-4"
                >
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="flex flex-col gap-0.5">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-6 w-6"
                                title="Move up"
                                :disabled="isFirstInCategory(policy)"
                                @click="move(policy, -1)"
                            >
                                <ArrowUp class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-6 w-6"
                                title="Move down"
                                :disabled="isLastInCategory(policy)"
                                @click="move(policy, 1)"
                            >
                                <ArrowDown class="h-3.5 w-3.5" />
                            </Button>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="edit(policy.slug)"
                                    class="font-semibold hover:underline"
                                >
                                    {{ policy.title }}
                                </Link>
                                <Badge
                                    v-if="!policy.is_published"
                                    variant="secondary"
                                >
                                    Draft
                                </Badge>
                                <Badge
                                    v-if="policy.attachments_count"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Paperclip class="h-3 w-3" />
                                    {{ policy.attachments_count }}
                                </Badge>
                            </div>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ policy.summary }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                <template v-if="policy.effective_date">
                                    Effective
                                    {{ formatDate(policy.effective_date) }} ·
                                </template>
                                Updated {{ policy.updated_at }}
                                <template v-if="policy.author_name">
                                    · {{ policy.author_name }}
                                </template>
                            </p>
                        </div>

                        <div class="flex items-center gap-1">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                :title="
                                    policy.is_published
                                        ? 'Hide from staff'
                                        : 'Publish to staff'
                                "
                                @click="
                                    router.post(
                                        toggle.url(policy.slug),
                                        {},
                                        { preserveScroll: true },
                                    )
                                "
                            >
                                <EyeOff
                                    v-if="policy.is_published"
                                    class="h-4 w-4"
                                />
                                <Eye v-else class="h-4 w-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Edit"
                                as-child
                            >
                                <Link :href="edit(policy.slug)">
                                    <Pencil class="h-4 w-4" />
                                </Link>
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Delete"
                                @click="remove(policy)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </Card>
            </div>
        </div>

        <!-- EMPTY -->
        <Card v-else class="flex flex-col items-center gap-3 p-10 text-center">
            <ScrollText class="h-10 w-10 text-muted-foreground" />
            <div>
                <p class="font-semibold">No policies yet</p>
                <p class="text-sm text-muted-foreground">
                    Write the first one — a code of conduct or an attendance
                    policy is the usual place to start.
                </p>
            </div>
            <Button as-child>
                <Link :href="create()">
                    <Plus class="h-4 w-4" />
                    New policy
                </Link>
            </Button>
        </Card>
    </div>
</template>

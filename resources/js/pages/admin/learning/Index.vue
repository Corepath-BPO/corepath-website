<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Eye,
    EyeOff,
    FileText,
    GraduationCap,
    Link2,
    Paperclip,
    Pencil,
    Plus,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import {
    create,
    destroy,
    edit,
    reorder,
    toggle,
} from '@/actions/App/Http/Controllers/Admin/LearningMaterialController';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminLearning from '@/routes/admin/learning';
import * as learning from '@/routes/learning';

type Material = {
    id: number;
    title: string;
    slug: string;
    category: string;
    summary: string;
    has_body: boolean;
    is_published: boolean;
    attachments_count: number;
    links_count: number;
    /** Null when the material is for everyone. */
    audience_label: string | null;
    author_name: string | null;
    updated_at: string | null;
};

const props = defineProps<{ materials: Material[] }>();

const { confirm } = useConfirm();

/** Materials in library order, split by category (already A to Z). */
const groups = computed(() => {
    const byCategory = new Map<string, Material[]>();

    for (const material of props.materials) {
        byCategory.set(material.category, [
            ...(byCategory.get(material.category) ?? []),
            material,
        ]);
    }

    return [...byCategory.entries()].map(([category, materials]) => ({
        category,
        materials,
    }));
});

const publishedCount = computed(
    () => props.materials.filter((material) => material.is_published).length,
);

/** Swap a material with its neighbour in the same category and send the
 * whole order: a move changes the position of the one it passed too. */
function move(material: Material, direction: -1 | 1): void {
    const siblings = props.materials.filter(
        (candidate) => candidate.category === material.category,
    );
    const at = siblings.findIndex((candidate) => candidate.id === material.id);
    const swapWith = siblings[at + direction];

    if (!swapWith) {
        return;
    }

    const ids = props.materials.map((candidate) => {
        if (candidate.id === material.id) {
            return swapWith.id;
        }

        if (candidate.id === swapWith.id) {
            return material.id;
        }

        return candidate.id;
    });

    router.post(reorder.url(), { ids }, { preserveScroll: true });
}

async function remove(material: Material): Promise<void> {
    const ok = await confirm({
        title: 'Delete material?',
        message: `Delete "${material.title}"? Staff will no longer see it, and its files are deleted with it.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(material.slug), { preserveScroll: true });
    }
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: adminLearning.index() },
        ],
    },
});
</script>

<template>
    <Head title="Learning & Development" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Learning & Development"
            description="Training material for every staff member: write it, attach files, or link to videos and shared drives. Published materials appear under Learning & Development in their workspace."
        >
            <template #actions>
                <Button variant="secondary" as-child>
                    <Link :href="learning.index()">
                        <Eye class="h-4 w-4" />
                        View as staff
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="create()">
                        <Plus class="h-4 w-4" />
                        New material
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div v-if="materials.length" class="space-y-6">
            <p class="text-sm text-muted-foreground">
                {{ materials.length }}
                {{ materials.length === 1 ? 'material' : 'materials' }} ·
                {{ publishedCount }} visible to staff
            </p>

            <div
                v-for="group in groups"
                :key="group.category"
                class="space-y-2"
            >
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.category }}
                </h2>

                <Card
                    v-for="(material, index) in group.materials"
                    :key="material.id"
                    class="p-4"
                >
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="flex flex-col gap-0.5">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-6 w-6"
                                title="Move up"
                                :disabled="index === 0"
                                @click="move(material, -1)"
                            >
                                <ArrowUp class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-6 w-6"
                                title="Move down"
                                :disabled="index === group.materials.length - 1"
                                @click="move(material, 1)"
                            >
                                <ArrowDown class="h-3.5 w-3.5" />
                            </Button>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="edit(material.slug)"
                                    class="font-semibold hover:underline"
                                >
                                    {{ material.title }}
                                </Link>
                                <Badge
                                    v-if="!material.is_published"
                                    variant="secondary"
                                >
                                    Draft
                                </Badge>
                                <Badge
                                    v-if="material.audience_label"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Users class="h-3 w-3" />
                                    {{ material.audience_label }}
                                </Badge>
                                <Badge
                                    v-if="material.has_body"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <FileText class="h-3 w-3" />
                                    Text
                                </Badge>
                                <Badge
                                    v-if="material.attachments_count"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Paperclip class="h-3 w-3" />
                                    {{ material.attachments_count }}
                                </Badge>
                                <Badge
                                    v-if="material.links_count"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Link2 class="h-3 w-3" />
                                    {{ material.links_count }}
                                </Badge>
                            </div>
                            <p
                                v-if="material.summary"
                                class="mt-1 text-sm text-muted-foreground"
                            >
                                {{ material.summary }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Updated {{ material.updated_at }}
                                <template v-if="material.author_name">
                                    · {{ material.author_name }}
                                </template>
                            </p>
                        </div>

                        <div class="flex items-center gap-1">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                :title="
                                    material.is_published
                                        ? 'Hide from staff'
                                        : 'Publish to staff'
                                "
                                @click="
                                    router.post(
                                        toggle.url(material.slug),
                                        {},
                                        { preserveScroll: true },
                                    )
                                "
                            >
                                <EyeOff
                                    v-if="material.is_published"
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
                                <Link :href="edit(material.slug)">
                                    <Pencil class="h-4 w-4" />
                                </Link>
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Delete"
                                @click="remove(material)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </Card>
            </div>
        </div>

        <EmptyState
            v-else
            :icon="GraduationCap"
            title="No learning materials yet"
            description="Add the first one — an onboarding guide or a how-to video link is a good start."
        >
            <Button as-child>
                <Link :href="create()">
                    <Plus class="h-4 w-4" />
                    New material
                </Link>
            </Button>
        </EmptyState>
    </div>
</template>

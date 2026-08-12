<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ExternalLink,
    Globe,
    Lock,
    ShieldAlert,
    Trophy,
} from 'lucide-vue-next';
import {
    publish,
    unpublish,
} from '@/actions/App/Http/Controllers/Admin/WallOfFameController';
import PageHeader from '@/components/PageHeader.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard, wallOfFame } from '@/routes';
import * as adminWallOfFame from '@/routes/admin/wall-of-fame';

type Award = {
    id: number;
    recipient_name: string;
    recipient_title: string | null;
    title: string;
    period_label: string;
    citation: string | null;
    photo: string | null;
    consent_confirmed: boolean;
    is_published: boolean;
    status_label: string;
    author_name: string | null;
    published_at: string | null;
};

defineProps<{
    published: Award[];
    internal: Award[];
}>();

const { confirm } = useConfirm();

async function takeDown(award: Award): Promise<void> {
    const ok = await confirm({
        title: 'Take off the public page?',
        message: `${award.recipient_name}'s ${award.title} will no longer appear on the public Wall of Fame. HR keeps the award.`,
        confirmLabel: 'Take down',
    });

    if (ok) {
        router.post(unpublish.url(award.id), {}, { preserveScroll: true });
    }
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Wall of Fame', href: adminWallOfFame.index() },
        ],
    },
});
</script>

<template>
    <Head title="Wall of Fame" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Wall of Fame"
            description="What visitors can see on the Wall of Fame. HR marks an award public when they add it; you can take one down or put one up from here."
        >
            <template #actions>
                <Button variant="secondary" as-child>
                    <a :href="wallOfFame.url()" target="_blank" rel="noopener">
                        <ExternalLink class="h-4 w-4" />
                        View public page
                    </a>
                </Button>
            </template>
        </PageHeader>

        <!-- LIVE -->
        <section v-if="published.length" class="space-y-2">
            <h2 class="flex items-center gap-2 text-sm font-semibold">
                <Trophy class="h-4 w-4" />
                On the public page
                <Badge variant="secondary">{{ published.length }}</Badge>
            </h2>

            <Card v-for="award in published" :key="award.id" class="p-4">
                <div class="flex flex-wrap items-center gap-4">
                    <StaffAvatar
                        :name="award.recipient_name"
                        :photo="award.photo"
                        size="size-11"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">
                                {{ award.recipient_name }}
                            </span>
                            <Badge variant="outline">{{ award.title }}</Badge>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ award.period_label }} · published
                            {{ award.published_at }}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-destructive"
                        @click="takeDown(award)"
                    >
                        Take down
                    </Button>
                </div>
            </Card>
        </section>

        <!-- INTERNAL ONLY -->
        <section v-if="internal.length" class="space-y-2">
            <h2
                class="flex items-center gap-2 text-sm font-semibold text-muted-foreground"
            >
                <Lock class="h-4 w-4" />
                Recognised internally
            </h2>

            <Card v-for="award in internal" :key="award.id" class="p-4">
                <div class="flex flex-wrap items-center gap-4">
                    <StaffAvatar
                        :name="award.recipient_name"
                        :photo="award.photo"
                        size="size-11"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">
                                {{ award.recipient_name }}
                            </span>
                            <Badge variant="outline">{{ award.title }}</Badge>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ award.period_label }}
                            <template v-if="award.author_name">
                                · added by {{ award.author_name }}
                            </template>
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!award.consent_confirmed"
                        :title="
                            award.consent_confirmed
                                ? 'Put this on the public page'
                                : 'HR has not recorded the recipient\'s consent'
                        "
                        @click="
                            router.post(
                                publish.url(award.id),
                                {},
                                { preserveScroll: true },
                            )
                        "
                    >
                        <Globe class="h-4 w-4" />
                        Publish
                    </Button>
                </div>

                <p
                    v-if="!award.consent_confirmed"
                    class="mt-3 flex items-center gap-2 rounded-md bg-muted p-2 text-xs text-muted-foreground"
                >
                    <ShieldAlert class="h-4 w-4 shrink-0" />
                    HR has not recorded the recipient's consent, so this one
                    cannot go public.
                </p>
            </Card>
        </section>

        <Card
            v-if="!published.length && !internal.length"
            class="flex flex-col items-center gap-2 p-10 text-center"
        >
            <Trophy class="h-10 w-10 text-muted-foreground" />
            <p class="font-semibold">No awards yet</p>
            <p class="text-sm text-muted-foreground">
                HR adds them under Awards &amp; Recognition in the Human
                Resources workspace.
            </p>
        </Card>

        <p class="text-xs text-muted-foreground">
            Need a name or a citation changed? That lives with HR — this page
            only decides what is public.
        </p>
    </div>
</template>

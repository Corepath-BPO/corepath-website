<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import { store as storeComment } from '@/actions/App/Http/Controllers/AssetRequestCommentController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';

export type ThreadEntry = {
    id: string;
    author: string;
    role: 'Requester' | 'Supervisor' | 'Inventory';
    body: string;
    kind: 'note' | 'endorsement' | 'rejection' | 'comment';
    at: string;
};

/**
 * The conversation on an asset request: the note it was filed with, the
 * supervisor's endorsement, any rejection, and every comment since.
 */
const props = defineProps<{
    requestId: number;
    entries: ThreadEntry[];
    canComment: boolean;
}>();

const form = useForm({ body: '' });

const label: Record<ThreadEntry['kind'], string | null> = {
    note: 'Request note',
    endorsement: 'Endorsed',
    rejection: 'Rejected',
    comment: null,
};

const submit = () => {
    form.post(storeComment.url(props.requestId), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <div class="grid gap-3">
        <p v-if="entries.length === 0" class="text-sm text-muted-foreground">
            No comments yet.
        </p>

        <ol v-else class="grid max-h-80 gap-3 overflow-y-auto pr-1">
            <li
                v-for="entry in entries"
                :key="entry.id"
                class="rounded-lg border px-3 py-2"
                :class="{
                    'border-emerald-500/40 bg-emerald-500/5':
                        entry.kind === 'endorsement',
                    'border-rose-500/40 bg-rose-500/5':
                        entry.kind === 'rejection',
                }"
            >
                <div
                    class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground"
                >
                    <span class="font-medium text-foreground">
                        {{ entry.author }}
                    </span>
                    <Badge variant="outline" class="px-1.5 py-0 text-[0.65rem]">
                        {{ entry.role }}
                    </Badge>
                    <span v-if="label[entry.kind]">
                        · {{ label[entry.kind] }}
                    </span>
                    <span class="ml-auto">{{ entry.at }}</span>
                </div>
                <p class="mt-1 text-sm whitespace-pre-line">
                    {{ entry.body }}
                </p>
            </li>
        </ol>

        <form v-if="canComment" class="grid gap-2" @submit.prevent="submit">
            <Textarea
                v-model="form.body"
                rows="2"
                placeholder="Add a comment…"
                aria-label="Add a comment"
            />
            <InputError :message="form.errors.body" />
            <div class="flex justify-end">
                <Button
                    type="submit"
                    size="sm"
                    :disabled="form.processing || form.body.trim() === ''"
                >
                    <Send class="size-4" />
                    Post
                </Button>
            </div>
        </form>
    </div>
</template>

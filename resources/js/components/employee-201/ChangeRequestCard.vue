<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Lock, MessageSquarePlus, Paperclip } from 'lucide-vue-next';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store as storeChangeRequest } from '@/actions/App/Http/Controllers/Employee/EmployeeChangeRequestController';

type ChangeRequest = {
    id: number;
    section: string | null;
    body: string;
    status: string;
    statusLabel: string;
    reviewNote: string | null;
    reviewedBy: string | null;
    attachmentName: string | null;
    createdAt: string | null;
};

const props = defineProps<{ requests: ChangeRequest[]; locked?: boolean }>();

const open = ref(false);

const form = useForm<{
    section: string;
    body: string;
    attachment: File | null;
}>({
    section: '',
    body: '',
    attachment: null,
});

const send = () => {
    form.post(storeChangeRequest.url(), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            open.value = false;
        },
    });
};

const statusVariant = (status: string) =>
    status === 'completed'
        ? 'default'
        : status === 'declined'
          ? 'destructive'
          : 'secondary';
</script>

<template>
    <section class="rounded-xl border bg-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <Lock class="h-5 w-5 text-muted-foreground" />
                <h3 class="font-semibold">Need something corrected?</h3>
            </div>
            <Button
                v-if="!open"
                size="sm"
                variant="outline"
                @click="open = true"
            >
                <MessageSquarePlus class="h-4 w-4" />
                Request a correction
            </Button>
        </div>

        <p class="mb-4 text-sm text-muted-foreground">
            <template v-if="props.locked">
                Your Information Sheet is a certified record, so it is
                read-only. Tell HR what needs changing and they will update it
                for you.
            </template>
            <template v-else>
                Some details — your employee number, department, position and
                hire date — are maintained by HR. Ask here and they will update
                them for you.
            </template>
        </p>

        <form
            v-if="open"
            class="mb-6 flex flex-col gap-3"
            @submit.prevent="send"
        >
            <div class="grid gap-2">
                <Label for="cr-section">Which part? (optional)</Label>
                <Input
                    id="cr-section"
                    v-model="form.section"
                    placeholder="e.g. Contact Information"
                />
            </div>

            <div class="grid gap-2">
                <Label for="cr-body">What needs to change?</Label>
                <textarea
                    id="cr-body"
                    v-model="form.body"
                    rows="4"
                    class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    placeholder="Describe the correction, including the new details."
                />
                <p v-if="form.errors.body" class="text-sm text-destructive">
                    {{ form.errors.body }}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="cr-attachment"
                    >Supporting document (optional)</Label
                >
                <Input
                    id="cr-attachment"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                    @change="
                        (event: Event) =>
                            (form.attachment =
                                (event.target as HTMLInputElement).files?.[0] ??
                                null)
                    "
                />
                <p
                    v-if="form.errors.attachment"
                    class="text-sm text-destructive"
                >
                    {{ form.errors.attachment }}
                </p>
            </div>

            <div class="flex gap-2">
                <Button type="submit" size="sm" :disabled="form.processing"
                    >Send to HR</Button
                >
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="open = false"
                    >Cancel</Button
                >
            </div>
        </form>

        <div v-if="requests.length > 0" class="flex flex-col gap-3">
            <h4 class="text-sm font-medium">Your requests</h4>
            <div
                v-for="request in requests"
                :key="request.id"
                class="rounded-lg border p-3"
            >
                <div
                    class="mb-1 flex flex-wrap items-center justify-between gap-2"
                >
                    <span class="text-sm font-medium">{{
                        request.section ?? 'General'
                    }}</span>
                    <Badge :variant="statusVariant(request.status)">{{
                        request.statusLabel
                    }}</Badge>
                </div>
                <p class="text-sm whitespace-pre-line">{{ request.body }}</p>
                <p
                    v-if="request.attachmentName"
                    class="mt-1 flex items-center gap-1 text-xs text-muted-foreground"
                >
                    <Paperclip class="h-3 w-3" />
                    {{ request.attachmentName }}
                </p>
                <p
                    v-if="request.reviewNote"
                    class="mt-2 rounded bg-muted p-2 text-sm"
                >
                    <span class="font-medium">{{ request.reviewedBy }}:</span>
                    {{ request.reviewNote }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ request.createdAt }}
                </p>
            </div>
        </div>
    </section>
</template>

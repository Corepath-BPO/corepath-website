<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, FileText, Inbox, XCircle } from 'lucide-vue-next';
import { ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import * as adminChangeRequests from '@/routes/admin/change-requests';
import * as adminStaff from '@/routes/admin/staff';

type ChangeRequest = {
    id: number;
    employeeId: number;
    employeeName: string | null;
    employeePhoto: string | null;
    requestedBy: string | null;
    section: string | null;
    body: string;
    hasAttachment: boolean;
    attachmentName: string | null;
    status: string;
    statusLabel: string;
    reviewedBy: string | null;
    reviewedAt: string | null;
    reviewNote: string | null;
    createdAt: string | null;
};

const props = defineProps<{
    requests: { data: ChangeRequest[] };
    filters: { status: string };
    statuses: Array<{ value: string; label: string }>;
    pendingCount: number;
}>();

const active = ref<ChangeRequest | null>(null);
const nextStatus = ref<string>('completed');

const form = useForm({ status: 'completed', review_note: '' });

const openReview = (request: ChangeRequest, status: string) => {
    active.value = request;
    nextStatus.value = status;
    form.status = status;
    form.review_note = '';
};

const submitReview = () => {
    if (!active.value) {
        return;
    }

    form.put(adminChangeRequests.update.url(active.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            active.value = null;
        },
    });
};

const filterBy = (status: string) => {
    router.get(
        adminChangeRequests.index.url(),
        { status },
        { preserveState: true, replace: true },
    );
};

const statusVariant = (status: string) =>
    status === 'completed'
        ? 'default'
        : status === 'declined'
          ? 'destructive'
          : 'secondary';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Information Sheet Requests',
                href: adminChangeRequests.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Information Sheet Requests" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Information Sheet Requests"
            description="Staff cannot edit a certified Employee Information Sheet. Corrections are requested here and applied by HR on the staff record."
        />

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="status in props.statuses"
                :key="status.value"
                :variant="
                    props.filters.status === status.value
                        ? 'default'
                        : 'outline'
                "
                size="sm"
                @click="filterBy(status.value)"
            >
                {{ status.label }}
                <Badge
                    v-if="status.value === 'pending' && props.pendingCount > 0"
                    variant="secondary"
                    class="ml-2"
                >
                    {{ props.pendingCount }}
                </Badge>
            </Button>
        </div>

        <div
            v-if="props.requests.data.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Inbox class="h-6 w-6" />
            </div>
            <p class="text-sm text-muted-foreground">Nothing here.</p>
        </div>

        <Card
            v-for="request in props.requests.data"
            v-else
            :key="request.id"
            class="gap-0 overflow-hidden py-0 transition-shadow hover:shadow-md"
        >
            <!--
                Identity strip: avatar, who, and status. Separated from the body
                so a list of requests scans down the avatars rather than reading
                as an undifferentiated wall of paragraphs.
            -->
            <CardHeader
                class="flex flex-row items-center gap-3 space-y-0 border-b bg-muted/30 px-5 py-3"
            >
                <StaffAvatar
                    :name="request.employeeName"
                    :photo="request.employeePhoto"
                />
                <div class="min-w-0 flex-1">
                    <CardTitle class="truncate text-sm font-semibold">
                        {{ request.employeeName ?? 'Unknown employee' }}
                    </CardTitle>
                    <CardDescription class="truncate text-xs">
                        {{ request.section ?? 'General' }} &middot; requested
                        {{ request.createdAt }}
                        <template v-if="request.requestedBy">
                            by {{ request.requestedBy }}</template
                        >
                    </CardDescription>
                </div>
                <Badge
                    :variant="statusVariant(request.status)"
                    class="shrink-0"
                >
                    {{ request.statusLabel }}
                </Badge>
            </CardHeader>

            <CardContent class="flex flex-col gap-3 px-5 py-4">
                <p class="text-sm whitespace-pre-line">{{ request.body }}</p>

                <a
                    v-if="request.hasAttachment"
                    :href="adminChangeRequests.attachment.url(request.id)"
                    class="inline-flex w-fit items-center gap-2 rounded-md border px-2.5 py-1.5 text-xs font-medium transition-colors hover:bg-accent"
                >
                    <FileText class="h-3.5 w-3.5" />
                    {{ request.attachmentName ?? 'Attachment' }}
                </a>

                <!-- Review outcome, set apart from the request being reviewed. -->
                <div
                    v-if="request.reviewNote"
                    class="rounded-md border-l-2 border-primary/40 bg-muted/60 px-3 py-2 text-sm"
                >
                    <p class="text-xs text-muted-foreground">
                        <span class="font-medium text-foreground">{{
                            request.reviewedBy
                        }}</span>
                        &middot; {{ request.reviewedAt }}
                    </p>
                    <p class="mt-0.5 whitespace-pre-line">
                        {{ request.reviewNote }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2 pt-1">
                    <Button variant="outline" size="sm" as-child>
                        <a :href="adminStaff.show.url(request.employeeId)"
                            >Open Information Sheet</a
                        >
                    </Button>
                    <template v-if="request.status === 'pending'">
                        <Button
                            size="sm"
                            @click="openReview(request, 'completed')"
                        >
                            <CheckCircle2 class="h-4 w-4" />
                            Mark applied
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            @click="openReview(request, 'declined')"
                        >
                            <XCircle class="h-4 w-4" />
                            Decline
                        </Button>
                    </template>
                </div>
            </CardContent>
        </Card>

        <Dialog
            :open="active !== null"
            @update:open="(open) => !open && (active = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            nextStatus === 'completed'
                                ? 'Mark as applied'
                                : 'Decline request'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        This only records what you did. Edit the Information
                        Sheet itself on the staff record.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="review_note">Note for the employee</Label>
                    <Input
                        id="review_note"
                        v-model="form.review_note"
                        placeholder="Optional"
                    />
                    <p
                        v-if="form.errors.review_note"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.review_note }}
                    </p>
                </div>

                <DialogFooter>
                    <Button variant="ghost" @click="active = null"
                        >Cancel</Button
                    >
                    <Button :disabled="form.processing" @click="submitReview"
                        >Save</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>

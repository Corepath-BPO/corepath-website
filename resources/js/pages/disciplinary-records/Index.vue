<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Check, Download, FileText, ShieldAlert } from 'lucide-vue-next';
import { ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { dashboard } from '@/routes';
import * as disciplinaryRecords from '@/routes/disciplinary-records';
import * as disciplinaryAttachments from '@/routes/disciplinary-records/attachments';

type Attachment = {
    id: number;
    name: string;
    original_name: string;
    size: number;
};

type Record = {
    id: number;
    incident_date: string;
    offense: string;
    offense_level: string;
    action: string;
    tone: string;
    suspension_days: number | null;
    description: string;
    corrective_action: string | null;
    effective_on: string | null;
    issued_by: string | null;
    issued_on: string | null;
    acknowledged_at: string | null;
    is_acknowledged: boolean;
    attachments: Attachment[];
};

defineProps<{
    records: Record[];
    unacknowledged: number;
}>();

const reading = ref<Record | null>(null);
const dialogOpen = ref(false);

function open(record: Record): void {
    reading.value = record;
    dialogOpen.value = true;
}

/**
 * Confirming they have seen it.
 *
 * A button rather than something that happens on opening: unlike an
 * announcement, this is evidence that a decision was received, and evidence
 * should be something the person actually did.
 */
function acknowledge(record: Record): void {
    router.post(
        disciplinaryRecords.acknowledge.url(record.id),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        },
    );
}

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Disciplinary Records',
                href: disciplinaryRecords.index(),
            },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head title="Disciplinary Records" />

        <PageHeader
            title="Disciplinary Records"
            description="Records HR keeps on your conduct. Only you and HR can see these."
        />

        <!--
            Said once at the top rather than on every row: what needs doing, if
            anything does.
        -->
        <Card
            v-if="unacknowledged > 0"
            class="border-amber-500/40 bg-amber-500/5"
        >
            <CardContent class="flex flex-wrap items-center gap-3 py-4">
                <ShieldAlert class="h-5 w-5 shrink-0 text-amber-600" />
                <p class="text-sm">
                    {{ unacknowledged }}
                    {{ unacknowledged === 1 ? 'record needs' : 'records need' }}
                    your acknowledgement. Open each one and confirm you have
                    read it.
                </p>
            </CardContent>
        </Card>

        <Card v-if="records.length === 0">
            <CardContent class="flex flex-col items-center gap-2 py-16">
                <ShieldAlert class="h-8 w-8 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">
                    You have no disciplinary records.
                </p>
            </CardContent>
        </Card>

        <Card v-else>
            <CardContent class="space-y-1 pt-6">
                <button
                    v-for="record in records"
                    :key="record.id"
                    type="button"
                    class="flex w-full cursor-pointer flex-col gap-1 rounded-lg p-3 text-left transition hover:bg-muted/60"
                    @click="open(record)"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge
                            :class="
                                record.tone === 'severe'
                                    ? 'bg-destructive/10 text-destructive'
                                    : 'bg-amber-500/10 text-amber-600'
                            "
                        >
                            {{ record.action }}
                        </Badge>
                        <span class="font-medium">{{ record.offense }}</span>
                        <Badge variant="outline">
                            {{ record.offense_level }}
                        </Badge>
                        <Badge
                            v-if="!record.is_acknowledged"
                            class="bg-primary/10 text-primary"
                        >
                            Needs your acknowledgement
                        </Badge>
                    </div>
                    <p class="line-clamp-2 text-sm text-muted-foreground">
                        {{ record.description }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Incident {{ record.incident_date }}
                        <template v-if="record.issued_by">
                            · filed by {{ record.issued_by }}
                        </template>
                    </p>
                </button>
            </CardContent>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent v-if="reading" class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="text-left">
                        {{ reading.action }} — {{ reading.offense }}
                    </DialogTitle>
                    <DialogDescription class="text-left">
                        {{ reading.offense_level }} · incident
                        {{ reading.incident_date }}
                        <template v-if="reading.effective_on">
                            · effective {{ reading.effective_on }}
                        </template>
                        <template v-if="reading.issued_by">
                            · filed by {{ reading.issued_by }}
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div class="text-sm leading-7 break-words whitespace-pre-line">
                    {{ reading.description }}
                </div>

                <div
                    v-if="reading.corrective_action"
                    class="rounded-md bg-muted/60 p-3 text-sm whitespace-pre-line"
                >
                    <p class="mb-1 font-medium">What is expected now</p>
                    {{ reading.corrective_action }}
                </div>

                <!-- FILES -->
                <section v-if="reading.attachments.length" class="space-y-2">
                    <h2 class="text-sm font-semibold">Files</h2>
                    <a
                        v-for="attachment in reading.attachments"
                        :key="attachment.id"
                        :href="
                            disciplinaryAttachments.show.url([
                                reading.id,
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

                <DialogFooter class="sm:justify-between">
                    <!--
                        Acknowledging says it was received and read. It is not
                        agreement, and saying so here stops the button being
                        read as a confession.
                    -->
                    <p
                        v-if="reading.is_acknowledged"
                        class="text-sm text-muted-foreground"
                    >
                        Acknowledged {{ reading.acknowledged_at }}.
                    </p>
                    <p v-else class="text-xs text-muted-foreground">
                        Acknowledging confirms you have read this record. It is
                        not an admission.
                    </p>
                    <Button
                        v-if="!reading.is_acknowledged"
                        type="button"
                        @click="acknowledge(reading)"
                    >
                        <Check class="h-4 w-4" />
                        I have read this
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>
    </div>
</template>

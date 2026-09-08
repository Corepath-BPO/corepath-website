<script setup lang="ts">
import { ChevronDown, ExternalLink, FileText } from 'lucide-vue-next';
import { ref } from 'vue';
import DocumentFrame from '@/components/DocumentFrame.vue';
import { Button } from '@/components/ui/button';
import * as policyAttachments from '@/routes/company-policies/attachments';
import type { PolicyAttachment } from '@/types/company-policies';

const props = defineProps<{
    attachments: PolicyAttachment[];
    policySlug: string;
    heading: string;
    /**
     * How tall the reader gets. A dialog has less room to give than a page,
     * and a viewport-relative height inside a scrolling dialog would push the
     * rest of the policy out of reach.
     */
    viewerClass?: string;
}>();

/**
 * The file being read, if any. One at a time: two PDFs open at once is two
 * plugin instances fighting for the same screen, and nobody reads both.
 */
const openId = ref<number | null>(null);

/**
 * A policy that is a single uploaded document has nothing to choose between,
 * so it opens as soon as the reader arrives rather than asking them to click
 * "View" on the only thing on the page.
 */
if (props.attachments.length === 1 && props.attachments[0].preview !== 'none') {
    openId.value = props.attachments[0].id;
}

const toggle = (attachment: PolicyAttachment) => {
    if (attachment.preview === 'none') {
        return;
    }

    openId.value = openId.value === attachment.id ? null : attachment.id;
};

const previewUrl = (attachment: PolicyAttachment) =>
    policyAttachments.preview.url([props.policySlug, attachment.id]);

/**
 * Browsers open a PDF at its natural page size and letterbox the rest, so a
 * wide frame shows the document as a narrow column in a grey surround. `FitH`
 * is the PDF open parameter for "fit the page to the frame width".
 *
 * `toolbar=0` takes the viewer's own strip of buttons away with it -- that
 * strip is where the browser puts download and print, and offering them there
 * would undo the point of serving the handbook for reading only.
 */
const readingUrl = (url: string) => `${url}#view=FitH&toolbar=0`;

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/**
 * The line under the name. Repeating the filename when it is already the name
 * reads as a stutter, and policy filenames run to eighty characters.
 */
const caption = (attachment: PolicyAttachment) =>
    attachment.name === attachment.original_name
        ? formatSize(attachment.size)
        : `${attachment.original_name} · ${formatSize(attachment.size)}`;
</script>

<template>
    <section class="space-y-2">
        <h2 class="text-sm font-semibold">{{ heading }}</h2>

        <div
            v-for="attachment in attachments"
            :key="attachment.id"
            class="overflow-hidden rounded-md border"
        >
            <div class="flex items-center gap-3 p-3">
                <FileText class="h-4 w-4 shrink-0 text-muted-foreground" />

                <!-- min-w-0 is what lets the truncation actually bite: a flex
                     child defaults to min-width:auto and refuses to shrink
                     below its text, which is how an eighty-character filename
                     pushed the buttons off the dialog. -->
                <div class="min-w-0 flex-1">
                    <p
                        class="truncate text-sm font-medium"
                        :title="attachment.name"
                    >
                        {{ attachment.name }}
                    </p>
                    <p class="truncate text-xs text-muted-foreground">
                        {{ caption(attachment) }}
                    </p>
                </div>

                <!--
                    Reading is all that is offered: the handbook is the
                    company's document and there is no download beside it. A
                    file with no inline view therefore has nothing to click,
                    so the row says who to ask instead.
                -->
                <div class="flex shrink-0 items-center gap-1">
                    <Button
                        v-if="attachment.preview !== 'none'"
                        variant="ghost"
                        size="sm"
                        @click="toggle(attachment)"
                    >
                        <ChevronDown
                            class="h-4 w-4 transition"
                            :class="
                                openId === attachment.id ? 'rotate-180' : ''
                            "
                        />
                        <span class="hidden sm:inline">
                            {{ openId === attachment.id ? 'Hide' : 'Read' }}
                        </span>
                    </Button>
                    <span v-else class="px-2 text-xs text-muted-foreground">
                        Ask HR to view
                    </span>
                </div>
            </div>

            <!-- Rendered only while open, so a heavy PDF is fetched when
                 someone asks to read it rather than on every visit to the
                 policy, and released again on close. -->
            <div
                v-if="openId === attachment.id"
                class="border-t bg-muted/30 p-2"
            >
                <DocumentFrame
                    v-if="attachment.preview === 'pdf'"
                    :src="readingUrl(previewUrl(attachment))"
                    :title="attachment.name"
                    :class="[
                        'w-full rounded border bg-white',
                        viewerClass ?? 'h-[70vh]',
                    ]"
                />
                <div
                    v-else
                    class="flex items-center justify-center overflow-auto rounded border bg-background p-2"
                    :class="viewerClass ?? 'h-[70vh]'"
                >
                    <img
                        :src="previewUrl(attachment)"
                        :alt="attachment.name"
                        class="max-h-full max-w-full object-contain"
                    />
                </div>

                <!-- A phone gives an embedded PDF too little room whatever the
                     frame is set to, so the full-screen escape hatch is always
                     within reach -- with the viewer's toolbar suppressed there
                     as well, so it is a bigger reading surface and not a way
                     around the buttons this page does not offer. -->
                <div class="flex justify-end pt-2">
                    <Button variant="ghost" size="sm" as-child>
                        <a
                            :href="readingUrl(previewUrl(attachment))"
                            target="_blank"
                            rel="noopener"
                        >
                            <ExternalLink class="h-4 w-4" />
                            Open full screen
                        </a>
                    </Button>
                </div>
            </div>
        </div>
    </section>
</template>

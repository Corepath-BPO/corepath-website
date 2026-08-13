<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCheck, Megaphone, Pin } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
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
import { dashboard } from '@/routes';
import * as announcementRoutes from '@/routes/announcements';

type AnnouncementListing = {
    id: number;
    title: string;
    body: string;
    is_pinned: boolean;
    is_read: boolean;
    author_name: string | null;
    posted_on: string | null;
    posted_ago: string | null;
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    announcements: Paginated<AnnouncementListing>;
    unreadCount: number;
    /** Opened on arrival, for the links in the bell and on the dashboard. */
    open: AnnouncementListing | null;
}>();

const reading = ref<AnnouncementListing | null>(null);
const dialogOpen = ref(false);

/**
 * Opening it is what reading it means, so the read is recorded as the dialog
 * opens rather than behind a second confirming click. preserveState keeps the
 * dialog on screen while the unread dot and the bell badge catch up.
 */
function openAnnouncement(announcement: AnnouncementListing): void {
    reading.value = announcement;
    dialogOpen.value = true;

    if (!announcement.is_read) {
        router.post(
            announcementRoutes.read.url(announcement.id),
            {},
            { preserveScroll: true, preserveState: true },
        );
    }
}

onMounted(() => {
    if (props.open !== null) {
        openAnnouncement(props.open);
    }
});

function markAllRead(): void {
    router.post(
        announcementRoutes.readAll.url(),
        {},
        { preserveScroll: true, preserveState: true },
    );
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Announcements', href: announcementRoutes.index() },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Head title="Announcements" />

        <PageHeader
            title="Announcements"
            description="Official notices from the company."
        >
            <template #actions>
                <Button
                    v-if="unreadCount > 0"
                    type="button"
                    variant="outline"
                    @click="markAllRead"
                >
                    <CheckCheck class="h-4 w-4" />
                    Mark all as read
                </Button>
            </template>
        </PageHeader>

        <Card v-if="announcements.data.length === 0">
            <CardContent class="flex flex-col items-center gap-2 py-16">
                <Megaphone class="h-8 w-8 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">
                    Nothing has been announced yet.
                </p>
            </CardContent>
        </Card>

        <Card v-else>
            <CardContent class="space-y-1 pt-6">
                <button
                    v-for="announcement in announcements.data"
                    :key="announcement.id"
                    type="button"
                    class="flex w-full cursor-pointer gap-3 rounded-lg p-3 text-left transition hover:bg-muted/60"
                    @click="openAnnouncement(announcement)"
                >
                    <!--
                        The one mark that says "you have not read this". Kept as
                        a dot rather than a badge so a list of unread notices
                        does not read as a list of alarms.
                    -->
                    <span
                        :class="[
                            'mt-2 h-2 w-2 shrink-0 rounded-full',
                            announcement.is_read
                                ? 'bg-transparent'
                                : 'bg-primary',
                        ]"
                        :aria-label="
                            announcement.is_read ? undefined : 'Unread'
                        "
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <Pin
                                v-if="announcement.is_pinned"
                                class="h-3.5 w-3.5 shrink-0 text-primary"
                            />
                            <p
                                :class="[
                                    'break-words',
                                    announcement.is_read
                                        ? 'font-medium'
                                        : 'font-semibold',
                                ]"
                            >
                                {{ announcement.title }}
                            </p>
                            <Badge
                                v-if="announcement.is_pinned"
                                variant="secondary"
                            >
                                Pinned
                            </Badge>
                        </div>
                        <p
                            class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                        >
                            {{ announcement.body }}
                        </p>
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            {{ announcement.posted_on }}
                            <template v-if="announcement.author_name">
                                · {{ announcement.author_name }}
                            </template>
                        </p>
                    </div>
                </button>

                <div
                    v-if="announcements.last_page > 1"
                    class="flex items-center justify-between gap-4 pt-4"
                >
                    <p class="text-sm text-muted-foreground">
                        Page {{ announcements.current_page }} of
                        {{ announcements.last_page }} ·
                        {{ announcements.total }} announcements
                    </p>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="!announcements.prev_page_url"
                            as-child
                        >
                            <Link
                                v-if="announcements.prev_page_url"
                                :href="announcements.prev_page_url"
                                preserve-scroll
                            >
                                Previous
                            </Link>
                            <span v-else>Previous</span>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="!announcements.next_page_url"
                            as-child
                        >
                            <Link
                                v-if="announcements.next_page_url"
                                :href="announcements.next_page_url"
                                preserve-scroll
                            >
                                Next
                            </Link>
                            <span v-else>Next</span>
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!--
            Scrolls inside itself: a notice can run to several screens, and a
            dialog that grows past the viewport takes its own close button with
            it.
        -->
        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent v-if="reading" class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="flex items-start gap-2 text-left">
                        <Pin
                            v-if="reading.is_pinned"
                            class="mt-1 h-4 w-4 shrink-0 text-primary"
                        />
                        <span class="break-words">{{ reading.title }}</span>
                    </DialogTitle>
                    <!--
                        The date spelled out. An official notice is a record,
                        and "3 months ago" is not one -- so the relative form
                        sits alongside it rather than instead of it.
                    -->
                    <DialogDescription class="text-left">
                        {{ reading.posted_on }}
                        <template v-if="reading.posted_ago">
                            ({{ reading.posted_ago }})
                        </template>
                        <template v-if="reading.author_name">
                            · {{ reading.author_name }}
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <!--
                    Plain text, printed as text rather than parsed as markup.
                    whitespace-pre-line keeps the line breaks whoever wrote it
                    actually typed.
                -->
                <div class="text-sm leading-7 break-words whitespace-pre-line">
                    {{ reading.body }}
                </div>
            </DialogScrollContent>
        </Dialog>
    </div>
</template>

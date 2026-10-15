<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    Copy,
    Download,
    ExternalLink,
    FileImage,
    QrCode,
} from 'lucide-vue-next';
import { ref } from 'vue';
import {
    storeHost,
    updateSettings,
} from '@/actions/App/Http/Controllers/Admin/BookingSettingsController';
import BookingHostCard from '@/components/booking/BookingHostCard.vue';
import type { BookingHostRow } from '@/components/booking/BookingHostCard.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { renderPostingPoster, renderPostingQr } from '@/lib/postingQr';
import { dashboard } from '@/routes';
import * as adminBooking from '@/routes/admin/booking';
import * as adminConsultations from '@/routes/admin/consultations';

type Settings = {
    is_enabled: boolean;
    meeting_minutes: number;
    buffer_minutes: number;
    min_notice_hours: number;
    max_days_ahead: number;
};

type Upcoming = {
    id: number;
    consultation_id: number;
    client: string | null;
    company: string | null;
    host: string | null;
    starts_at: string;
    meeting_method_label: string;
};

const props = defineProps<{
    settings: Settings;
    outlookSync: boolean;
    publicUrl: string;
    hosts: BookingHostRow[];
    candidates: { id: number; name: string; email: string }[];
    upcoming: Upcoming[];
}>();

const settingsForm = useForm({ ...props.settings });
const hostForm = useForm({ user_id: '', timezone: 'Asia/Manila' });

const saveSettings = () => {
    settingsForm.put(updateSettings.url(), { preserveScroll: true });
};

const addHost = () => {
    hostForm.post(storeHost.url(), {
        preserveScroll: true,
        onSuccess: () => hostForm.reset('user_id'),
    });
};

const copyLink = () => navigator.clipboard?.writeText(props.publicUrl);

const qrOpen = ref(false);
const qrImage = ref('');

/** Drawn when first opened, at 2x the shown size so it stays crisp. */
const openQr = async () => {
    qrOpen.value = true;

    if (!qrImage.value) {
        qrImage.value = (await renderPostingQr(props.publicUrl, 360)).toDataURL(
            'image/png',
        );
    }
};

const download = (dataUrl: string, name: string): void => {
    const link = document.createElement('a');
    link.href = dataUrl;
    link.download = name;
    link.click();
};

const downloadQr = async () => {
    download(
        (await renderPostingQr(props.publicUrl, 1024)).toDataURL('image/png'),
        'book-a-consultation-qr.png',
    );
};

const downloadPoster = async () => {
    download(
        await renderPostingPoster({
            title: 'Book a Free Consultation',
            subtitle: `${props.settings.meeting_minutes} minutes · Microsoft Teams`,
            url: props.publicUrl,
            cta: 'Scan to book a call',
        }),
        'book-a-consultation-poster.png',
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Booking', href: adminBooking.index() },
        ],
    },
});
</script>

<template>
    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Booking"
            description="Who takes consultation calls, and when clients can book them. Every booking lands in Consultations, assigned to its host."
        >
            <template #actions>
                <Button variant="outline" size="sm" @click="openQr">
                    <QrCode class="size-4" />
                    QR code
                </Button>
                <Button variant="outline" size="sm" @click="copyLink">
                    <Copy class="size-4" />
                    Copy booking link
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <a :href="publicUrl" target="_blank" rel="noopener">
                        <ExternalLink class="size-4" />
                        Open page
                    </a>
                </Button>
            </template>
        </PageHeader>

        <Card class="gap-0 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">Booking rules</h2>
                <Badge :variant="outlookSync ? 'default' : 'outline'">
                    {{
                        outlookSync
                            ? 'Outlook sync on'
                            : 'Outlook sync off — invites go by email'
                    }}
                </Badge>
            </div>

            <form
                class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-5"
                @submit.prevent="saveSettings"
            >
                <label class="flex items-center gap-2 text-sm lg:col-span-5">
                    <Switch v-model="settingsForm.is_enabled" />
                    Booking page is open
                </label>

                <div class="grid gap-2">
                    <Label for="meeting-minutes">Call length</Label>
                    <Select
                        :model-value="String(settingsForm.meeting_minutes)"
                        @update:model-value="
                            settingsForm.meeting_minutes = Number($event)
                        "
                    >
                        <SelectTrigger id="meeting-minutes">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="minutes in [15, 20, 30, 45, 60, 90]"
                                :key="minutes"
                                :value="String(minutes)"
                            >
                                {{ minutes }} minutes
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError
                        :message="settingsForm.errors.meeting_minutes"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="buffer-minutes"
                        >Gap after each call (min)</Label
                    >
                    <Input
                        id="buffer-minutes"
                        v-model.number="settingsForm.buffer_minutes"
                        type="number"
                        min="0"
                    />
                    <InputError :message="settingsForm.errors.buffer_minutes" />
                </div>

                <div class="grid gap-2">
                    <Label for="min-notice">Minimum notice (hours)</Label>
                    <Input
                        id="min-notice"
                        v-model.number="settingsForm.min_notice_hours"
                        type="number"
                        min="0"
                    />
                    <InputError
                        :message="settingsForm.errors.min_notice_hours"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="max-days">Bookable up to (days ahead)</Label>
                    <Input
                        id="max-days"
                        v-model.number="settingsForm.max_days_ahead"
                        type="number"
                        min="1"
                    />
                    <InputError :message="settingsForm.errors.max_days_ahead" />
                </div>

                <div class="flex items-end">
                    <Button type="submit" :disabled="settingsForm.processing">
                        Save rules
                    </Button>
                </div>
            </form>
        </Card>

        <section class="grid gap-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-semibold">Hosts</h2>
                    <p class="text-sm text-muted-foreground">
                        A time is open when any host is free. The call goes to
                        whoever has fewer calls coming up.
                    </p>
                </div>

                <form
                    v-if="candidates.length"
                    class="flex flex-wrap items-end gap-2"
                    @submit.prevent="addHost"
                >
                    <div class="grid gap-1.5">
                        <Label for="new-host">Add a host</Label>
                        <Select v-model="hostForm.user_id">
                            <SelectTrigger id="new-host" class="w-56">
                                <SelectValue placeholder="Choose a person" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="candidate in candidates"
                                    :key="candidate.id"
                                    :value="String(candidate.id)"
                                >
                                    {{ candidate.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="new-host-timezone">Time zone</Label>
                        <Input
                            id="new-host-timezone"
                            v-model="hostForm.timezone"
                            class="w-40"
                        />
                    </div>
                    <Button
                        type="submit"
                        :disabled="hostForm.processing || !hostForm.user_id"
                    >
                        Add host
                    </Button>
                </form>
            </div>
            <InputError :message="hostForm.errors.user_id" />
            <InputError :message="hostForm.errors.timezone" />

            <Card
                v-if="hosts.length === 0"
                class="p-10 text-center text-sm text-muted-foreground"
            >
                <CalendarClock class="mx-auto size-8" />
                <p class="mt-3">
                    No hosts yet. The booking page stays closed until somebody
                    is taking calls.
                </p>
            </Card>

            <BookingHostCard
                v-for="host in hosts"
                :key="host.id"
                :host="host"
            />
        </section>

        <Card class="gap-0 overflow-x-auto py-0">
            <div class="border-b px-5 py-3">
                <h2 class="font-semibold">Coming up</h2>
            </div>
            <p
                v-if="upcoming.length === 0"
                class="px-5 py-8 text-center text-sm text-muted-foreground"
            >
                No calls booked yet.
            </p>
            <table v-else class="w-full text-sm">
                <tbody class="divide-y">
                    <tr v-for="booking in upcoming" :key="booking.id">
                        <td class="px-5 py-3 whitespace-nowrap">
                            {{ booking.starts_at }}
                        </td>
                        <td class="px-5 py-3">
                            <Link
                                :href="
                                    adminConsultations.show(
                                        booking.consultation_id,
                                    )
                                "
                                class="font-medium hover:underline"
                            >
                                {{ booking.client }}
                            </Link>
                            <span
                                v-if="booking.company"
                                class="text-muted-foreground"
                            >
                                · {{ booking.company }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ booking.meeting_method_label }}
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ booking.host }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>

        <Dialog v-model:open="qrOpen">
            <DialogContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Booking page QR code</DialogTitle>
                    <DialogDescription>
                        Points at the public booking page. Good for email
                        signatures, slides, flyers and events.
                    </DialogDescription>
                </DialogHeader>

                <div
                    class="rounded-xl bg-gradient-to-b from-[#0b2545] to-[#123a63] p-5"
                >
                    <img
                        v-if="qrImage"
                        :src="qrImage"
                        alt="QR code linking to the booking page"
                        class="mx-auto w-44 rounded-lg bg-white p-2"
                    />
                    <div
                        v-else
                        class="mx-auto h-44 w-44 animate-pulse rounded-lg bg-white/10"
                    ></div>
                    <p
                        class="mt-4 text-center text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        Scan to book a call
                    </p>
                    <p
                        class="mt-1 text-center text-[0.7rem] break-all text-white/60"
                    >
                        {{ publicUrl }}
                    </p>
                </div>

                <div class="grid gap-2 sm:grid-cols-2">
                    <Button
                        type="button"
                        variant="secondary"
                        @click="downloadPoster"
                    >
                        <FileImage class="size-4" />
                        Poster
                    </Button>
                    <Button type="button" variant="outline" @click="downloadQr">
                        <Download class="size-4" />
                        QR only
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>

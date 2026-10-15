<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2, X } from 'lucide-vue-next';
import {
    destroyHost,
    destroyOverride,
    storeOverride,
    updateHost,
} from '@/actions/App/Http/Controllers/Admin/BookingSettingsController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useConfirm } from '@/composables/useConfirm';

export type BookingWindow = {
    weekday: number;
    starts_at: string;
    ends_at: string;
};

export type BookingHostRow = {
    id: number;
    name: string | null;
    email: string | null;
    timezone: string;
    is_active: boolean;
    windows: BookingWindow[];
    overrides: {
        id: number;
        date: string;
        date_label: string;
        starts_at: string | null;
        ends_at: string | null;
    }[];
};

const props = defineProps<{ host: BookingHostRow }>();

const { confirm } = useConfirm();

const weekdays = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
];

const form = useForm({
    timezone: props.host.timezone,
    is_active: props.host.is_active,
    windows: props.host.windows.map((window) => ({ ...window })),
});

const overrideForm = useForm({
    date: '',
    day_off: true,
    starts_at: '09:00',
    ends_at: '17:00',
});

const windowsFor = (weekday: number) =>
    form.windows
        .map((window, index) => ({ window, index }))
        .filter(({ window }) => window.weekday === weekday);

const addWindow = (weekday: number) => {
    form.windows.push({ weekday, starts_at: '09:00', ends_at: '17:00' });
};

const removeWindow = (index: number) => form.windows.splice(index, 1);

const save = () => {
    form.put(updateHost.url(props.host.id), { preserveScroll: true });
};

const addOverride = () => {
    overrideForm
        .transform((data) => ({
            date: data.date,
            starts_at: data.day_off ? null : data.starts_at,
            ends_at: data.day_off ? null : data.ends_at,
        }))
        .post(storeOverride.url(props.host.id), {
            preserveScroll: true,
            onSuccess: () => overrideForm.reset('date'),
        });
};

const removeOverride = (overrideId: number) => {
    router.delete(
        destroyOverride.url({ host: props.host.id, override: overrideId }),
        { preserveScroll: true },
    );
};

const remove = async () => {
    const ok = await confirm({
        title: 'Remove this host?',
        message: `${props.host.name} will get no new bookings. Calls already booked with them stay booked.`,
        confirmLabel: 'Remove',
        destructive: true,
    });

    if (ok) {
        router.delete(destroyHost.url(props.host.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Card class="gap-0 p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-semibold">{{ host.name }}</p>
                <p class="text-xs text-muted-foreground">
                    Outlook calendar: {{ host.email }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <label class="flex items-center gap-2 text-sm">
                    <Switch v-model="form.is_active" />
                    Taking calls
                </label>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label="Remove host"
                    @click="remove"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
        </div>

        <div class="mt-5 grid gap-2 sm:max-w-xs">
            <Label :for="`host-timezone-${host.id}`">
                Time zone their hours are in
            </Label>
            <Input
                :id="`host-timezone-${host.id}`"
                v-model="form.timezone"
                placeholder="Asia/Manila"
            />
            <InputError :message="form.errors.timezone" />
        </div>

        <div class="mt-6">
            <p class="text-sm font-medium">Weekly hours</p>
            <div class="mt-3 divide-y rounded-lg border">
                <div
                    v-for="(weekday, day) in weekdays"
                    :key="weekday"
                    class="flex flex-wrap items-center gap-3 px-4 py-2.5"
                >
                    <span class="w-24 text-sm">{{ weekday }}</span>
                    <div class="flex flex-1 flex-wrap items-center gap-2">
                        <span
                            v-if="windowsFor(day).length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Unavailable
                        </span>
                        <span
                            v-for="{ window, index } in windowsFor(day)"
                            :key="index"
                            class="flex items-center gap-1"
                        >
                            <Input
                                v-model="window.starts_at"
                                type="time"
                                class="h-8 w-28"
                            />
                            <span class="text-muted-foreground">–</span>
                            <Input
                                v-model="window.ends_at"
                                type="time"
                                class="h-8 w-28"
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-8"
                                aria-label="Remove these hours"
                                @click="removeWindow(index)"
                            >
                                <X class="size-4" />
                            </Button>
                        </span>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="addWindow(day)"
                    >
                        <Plus class="size-4" />
                        Add hours
                    </Button>
                </div>
            </div>
            <InputError class="mt-2" :message="form.errors.windows" />
            <InputError
                v-for="(message, key) in form.errors"
                v-show="String(key).startsWith('windows.')"
                :key="key"
                class="mt-1"
                :message="message"
            />
        </div>

        <div class="mt-4 flex justify-end">
            <Button type="button" :disabled="form.processing" @click="save">
                Save {{ host.name?.split(' ')[0] }}'s hours
            </Button>
        </div>

        <div class="mt-6 border-t pt-5">
            <p class="text-sm font-medium">Date-specific availability</p>
            <p class="text-xs text-muted-foreground">
                A date here replaces the weekly hours for that day: different
                hours, or a day off.
            </p>

            <ul v-if="host.overrides.length" class="mt-3 grid gap-2">
                <li
                    v-for="override in host.overrides"
                    :key="override.id"
                    class="flex items-center justify-between rounded-md border px-3 py-2 text-sm"
                >
                    <span>
                        {{ override.date_label }}
                        <Badge
                            v-if="override.starts_at === null"
                            variant="outline"
                            class="ml-2"
                        >
                            Day off
                        </Badge>
                        <span v-else class="ml-2 text-muted-foreground">
                            {{ override.starts_at }}–{{ override.ends_at }}
                        </span>
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="size-8"
                        aria-label="Remove this date"
                        @click="removeOverride(override.id)"
                    >
                        <X class="size-4" />
                    </Button>
                </li>
            </ul>

            <form
                class="mt-4 flex flex-wrap items-end gap-3"
                @submit.prevent="addOverride"
            >
                <div class="grid gap-1.5">
                    <Label :for="`override-date-${host.id}`">Date</Label>
                    <Input
                        :id="`override-date-${host.id}`"
                        v-model="overrideForm.date"
                        type="date"
                        class="h-9 w-40"
                    />
                </div>
                <label class="flex h-9 items-center gap-2 text-sm">
                    <Checkbox v-model="overrideForm.day_off" />
                    Day off
                </label>
                <template v-if="!overrideForm.day_off">
                    <Input
                        v-model="overrideForm.starts_at"
                        type="time"
                        class="h-9 w-28"
                    />
                    <Input
                        v-model="overrideForm.ends_at"
                        type="time"
                        class="h-9 w-28"
                    />
                </template>
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="overrideForm.processing || !overrideForm.date"
                >
                    Add date
                </Button>
            </form>
            <InputError class="mt-2" :message="overrideForm.errors.date" />
            <InputError class="mt-1" :message="overrideForm.errors.ends_at" />
        </div>
    </Card>
</template>

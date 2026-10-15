<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarCheck, CalendarX, Clock, Phone, Video } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    cancel,
    reschedule,
} from '@/actions/App/Http/Controllers/BookingController';
import InputError from '@/components/InputError.vue';
import BookingSlotPicker from '@/components/marketing/BookingSlotPicker.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import * as bookings from '@/routes/bookings';

type ManagedBooking = {
    starts_at: string;
    minutes: number;
    client_timezone: string;
    status: 'confirmed' | 'cancelled';
    join_url: string | null;
    meeting_method: 'teams' | 'phone';
    meeting_method_label: string;
    phone: string | null;
    host_name: string | null;
    name: string;
    is_changeable: boolean;
};

const props = defineProps<{
    booking: ManagedBooking;
    token: string;
    month: string;
    slots: string[];
}>();

const timezone = ref(
    Intl.DateTimeFormat().resolvedOptions().timeZone ||
        props.booking.client_timezone,
);
const mode = ref<'view' | 'reschedule' | 'cancel'>('view');
const selected = ref<string | null>(null);
const day = ref<string | null>(null);
const loading = ref(false);

const rescheduleForm = useForm({ starts_at: '', timezone: '' });
const cancelForm = useForm({ reason: '' });

const format = (iso: string): string =>
    new Date(iso).toLocaleString('en-US', {
        timeZone: timezone.value,
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });

const when = computed(() => format(props.booking.starts_at));

const changeMonth = (month: string) => {
    router.reload({
        data: { month },
        only: ['slots', 'month'],
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
};

const submitReschedule = () => {
    if (!selected.value) {
        return;
    }

    rescheduleForm.starts_at = selected.value;
    rescheduleForm.timezone = timezone.value;

    rescheduleForm.post(reschedule.url(props.token), {
        preserveScroll: true,
        onSuccess: () => {
            mode.value = 'view';
            selected.value = null;
        },
        onError: () => changeMonth(props.month),
    });
};

const submitCancel = () => {
    cancelForm.post(cancel.url(props.token), {
        preserveScroll: true,
        onSuccess: () => (mode.value = 'view'),
    });
};
</script>

<template>
    <MarketingLayout
        title="Your Consultation | CorePathBPO"
        description="Manage your consultation with CorePathBPO."
    >
        <Head>
            <meta name="robots" content="noindex, nofollow" />
        </Head>

        <main class="bg-[#f7f8f4] px-4 py-16 md:py-24">
            <div class="mx-auto max-w-3xl">
                <div
                    class="rounded-2xl border border-[#eceee6] bg-white p-6 shadow-sm md:p-10"
                >
                    <template v-if="booking.status === 'cancelled'">
                        <CalendarX class="size-10 text-[#c0392b]" />
                        <h1 class="mt-4 text-2xl font-black text-[#0b2545]">
                            This consultation is cancelled
                        </h1>
                        <p class="mt-3 text-sm leading-7 text-[#4b6074]">
                            Your call on {{ when }} will not go ahead. You can
                            book a new time whenever suits you.
                        </p>
                        <Link
                            :href="bookings.show()"
                            class="mt-6 inline-flex rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white hover:bg-[#69a935]"
                        >
                            Book a new time
                        </Link>
                    </template>

                    <template v-else>
                        <CalendarCheck class="size-10 text-[#7bc043]" />
                        <h1 class="mt-4 text-2xl font-black text-[#0b2545]">
                            You're booked, {{ booking.name.split(' ')[0] }}
                        </h1>
                        <p class="mt-3 text-sm leading-7 text-[#4b6074]">
                            A confirmation is on its way to your inbox.
                        </p>

                        <dl
                            class="mt-6 grid gap-4 rounded-lg bg-[#edf7e8] p-5 text-sm text-[#0b2545]"
                        >
                            <div class="flex items-start gap-3">
                                <CalendarCheck
                                    class="mt-0.5 size-4 text-[#7bc043]"
                                />
                                <div>
                                    <dt class="sr-only">When</dt>
                                    <dd class="font-bold">{{ when }}</dd>
                                    <dd class="text-[#4b6074]">
                                        {{ timezone.replace(/_/g, ' ') }}
                                    </dd>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <Clock class="size-4 text-[#7bc043]" />
                                <dd>
                                    {{ booking.minutes }} minutes<template
                                        v-if="booking.host_name"
                                    >
                                        with {{ booking.host_name }}</template
                                    >
                                </dd>
                            </div>
                            <div
                                v-if="booking.meeting_method === 'phone'"
                                class="flex items-center gap-3"
                            >
                                <Phone class="size-4 text-[#7bc043]" />
                                <dd>
                                    Phone call — we will call you at
                                    <span class="font-bold">{{
                                        booking.phone
                                    }}</span>
                                </dd>
                            </div>
                            <div
                                v-else-if="booking.join_url"
                                class="flex items-center gap-3"
                            >
                                <Video class="size-4 text-[#7bc043]" />
                                <a
                                    :href="booking.join_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-bold underline underline-offset-2"
                                    >Join the Microsoft Teams meeting</a
                                >
                            </div>
                            <div v-else class="flex items-center gap-3">
                                <Video class="size-4 text-[#7bc043]" />
                                <dd>
                                    Microsoft Teams video call — the link is in
                                    your calendar invitation
                                </dd>
                            </div>
                        </dl>

                        <div
                            v-if="booking.is_changeable && mode === 'view'"
                            class="mt-8 flex flex-wrap gap-3 border-t border-[#eceee6] pt-6"
                        >
                            <button
                                type="button"
                                class="rounded-md border border-[#0b2545] px-5 py-2.5 text-sm font-bold text-[#0b2545] hover:bg-[#0b2545] hover:text-white"
                                @click="mode = 'reschedule'"
                            >
                                Reschedule
                            </button>
                            <button
                                type="button"
                                class="rounded-md px-5 py-2.5 text-sm font-bold text-[#c0392b] hover:bg-[#fdecea]"
                                @click="mode = 'cancel'"
                            >
                                Cancel consultation
                            </button>
                        </div>

                        <div
                            v-if="mode === 'reschedule'"
                            class="mt-8 border-t border-[#eceee6] pt-6"
                        >
                            <h2 class="mb-6 text-lg font-black text-[#0b2545]">
                                Pick a new time
                            </h2>
                            <BookingSlotPicker
                                v-model:timezone="timezone"
                                v-model:selected="selected"
                                v-model:day="day"
                                :slots="slots"
                                :month="month"
                                :loading="loading"
                                @update:month="changeMonth"
                            />
                            <InputError
                                class="mt-4"
                                :message="rescheduleForm.errors.starts_at"
                            />
                            <div class="mt-6 flex flex-wrap gap-3">
                                <button
                                    type="button"
                                    :disabled="
                                        !selected || rescheduleForm.processing
                                    "
                                    class="rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-50"
                                    @click="submitReschedule"
                                >
                                    {{
                                        selected
                                            ? `Move to ${format(selected)}`
                                            : 'Choose a time'
                                    }}
                                </button>
                                <button
                                    type="button"
                                    class="px-4 text-sm font-bold text-[#4b6074] hover:underline"
                                    @click="mode = 'view'"
                                >
                                    Keep my current time
                                </button>
                            </div>
                        </div>

                        <form
                            v-if="mode === 'cancel'"
                            class="mt-8 space-y-4 border-t border-[#eceee6] pt-6"
                            @submit.prevent="submitCancel"
                        >
                            <div>
                                <label
                                    for="cancel-reason"
                                    :class="publicLabelClass"
                                    >Anything you'd like us to know?
                                    (optional)</label
                                >
                                <textarea
                                    id="cancel-reason"
                                    v-model="cancelForm.reason"
                                    rows="3"
                                    :class="[publicFieldClass, 'resize-none']"
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="cancelForm.errors.reason"
                                />
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <button
                                    type="submit"
                                    :disabled="cancelForm.processing"
                                    class="rounded-md bg-[#c0392b] px-6 py-3 text-sm font-bold text-white hover:bg-[#a93226] disabled:opacity-60"
                                >
                                    Cancel my consultation
                                </button>
                                <button
                                    type="button"
                                    class="px-4 text-sm font-bold text-[#4b6074] hover:underline"
                                    @click="mode = 'view'"
                                >
                                    Keep it
                                </button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>
        </main>
    </MarketingLayout>
</template>

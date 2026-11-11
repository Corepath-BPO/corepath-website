<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, X } from 'lucide-vue-next';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import * as bookings from '@/routes/bookings';

/**
 * A page's enquiry form in a pop-up, so a booking button opens the form where
 * the visitor is rather than scrolling them away. Offers the booking calendar
 * above it for anyone who would rather pick a time now.
 */
defineProps<{
    title: string;
    description: string;
}>();

const open = defineModel<boolean>('open', { default: false });
</script>

<template>
    <Dialog v-model:open="open">
        <!-- Pinned to the marketing colours so the dark theme never reaches it. -->
        <DialogContent
            :show-close-button="false"
            class="rounded-2xl border-[#eceee6] bg-white text-[#0b2545] sm:max-w-3xl"
        >
            <DialogTitle class="sr-only">{{ title }}</DialogTitle>
            <DialogDescription class="sr-only">
                {{ description }}
            </DialogDescription>

            <div
                class="flex flex-col gap-3 rounded-xl bg-[#edf7e8] p-4 pr-12 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="flex items-center gap-2.5 text-sm font-bold text-[#0b2545]"
                >
                    <CalendarDays class="h-5 w-5 shrink-0 text-[#7bc043]" />
                    Prefer to pick a time now?
                </p>
                <Link
                    :href="bookings.show()"
                    class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#0b2545] px-4 py-2.5 text-sm font-bold whitespace-nowrap text-white transition hover:bg-[#123b70]"
                >
                    Book on our calendar
                    <ArrowRight
                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                    />
                </Link>
            </div>

            <slot />

            <DialogClose
                class="absolute top-4 right-4 grid h-9 w-9 place-items-center rounded-full text-[#4b6074] transition hover:bg-[#f5f7f9] hover:text-[#0b2545]"
            >
                <X class="h-5 w-5" />
                <span class="sr-only">Close</span>
            </DialogClose>
        </DialogContent>
    </Dialog>
</template>

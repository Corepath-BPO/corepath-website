<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Target } from 'lucide-vue-next';
import { contact, readinessAssessment } from '@/routes';

/**
 * The mid-article prompt shown when an article offers no checklist.
 *
 * Deliberately lighter than the block at the foot of the page: a reader is
 * mid-sentence here, so it asks once and gets out of the way.
 */
</script>

<template>
    <aside
        class="my-12 rounded-2xl border border-[#eceee6] bg-[#f8faf6] p-7 lg:p-8"
    >
        <div class="flex flex-wrap items-center gap-4">
            <span
                class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#4a7a1f]"
                aria-hidden="true"
            >
                <Target class="h-5 w-5" />
            </span>
            <div class="min-w-[16rem] flex-1">
                <h2 class="text-base font-black tracking-tight text-[#0b2545]">
                    Not sure whether your operation is ready to offshore?
                </h2>
                <p class="mt-1 text-sm leading-6 text-[#4b6074]">
                    Answer twelve questions and get a readiness score with the
                    gaps to close first. No email needed.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link
                    :href="readinessAssessment.url()"
                    class="inline-flex items-center gap-2 rounded-full bg-[#0b2545] px-5 py-2.5 text-xs font-bold tracking-wide text-white uppercase transition hover:bg-[#16375f]"
                >
                    Take the assessment
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
                <Link
                    :href="contact.url()"
                    class="inline-flex items-center gap-2 rounded-full border border-[#0b2545]/15 px-5 py-2.5 text-xs font-bold tracking-wide text-[#0b2545] uppercase transition hover:border-[#7bc043] hover:text-[#4a7a1f]"
                >
                    Talk to us
                </Link>
            </div>
        </div>
    </aside>
</template>

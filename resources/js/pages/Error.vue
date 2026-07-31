<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Home, RotateCcw } from 'lucide-vue-next';
import { computed } from 'vue';
import { contact, home } from '@/routes';

const props = defineProps<{
    status: number;
    title: string;
    message: string;
}>();

/**
 * Deliberately standalone: no layout, no shared props, no route-dependent
 * navigation. This page has to render when the reason for the error is that
 * the database is unreachable, and anything reading shared data would throw on
 * its way to explaining the failure.
 */
const isServerFault = computed(() => props.status >= 500);

// A stale session is the one case the user can fix instantly, and reloading is
// what actually fixes it.
const canRetry = computed(() => props.status === 419 || props.status >= 500);

const reload = (): void => window.location.reload();

// history.back() does nothing when this page is the first entry -- someone
// following a dead link from outside, say -- so the button is only offered
// when there is somewhere to go.
const canGoBack = window.history.length > 1;

const goBack = (): void => window.history.back();
</script>

<template>
    <Head :title="`${status} — ${title}`" />

    <main
        class="flex min-h-screen flex-col items-center justify-center bg-[#f5f7f9] px-5 py-16"
    >
        <div
            class="w-full max-w-xl rounded-2xl border border-[#e5ece2] bg-white p-8 text-center sm:p-12"
        >
            <img
                src="/logo.png"
                alt="CorePathBPO"
                class="mx-auto h-10 w-auto"
            />

            <p
                class="mt-8 text-6xl font-black tracking-tight text-[#7bc043] sm:text-7xl"
            >
                {{ status }}
            </p>

            <h1
                class="mt-4 text-2xl font-black tracking-tight text-[#0b2545] sm:text-3xl"
            >
                {{ title }}
            </h1>

            <p class="mt-4 text-sm leading-7 text-[#4b6074]">
                {{ message }}
            </p>

            <div
                class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row"
            >
                <button
                    v-if="canRetry"
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#0b2545] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#123a63] sm:w-auto"
                    @click="reload"
                >
                    <RotateCcw class="h-4 w-4" />
                    Try again
                </button>

                <Link
                    :href="home.url()"
                    class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#69a935] sm:w-auto"
                >
                    <Home class="h-4 w-4" />
                    Back to home
                </Link>

                <button
                    v-if="canGoBack"
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-[#eceee6] px-6 py-3 text-sm font-bold text-[#0b2545] transition hover:bg-[#f5f7f9] sm:w-auto"
                    @click="goBack"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Go back
                </button>
            </div>

            <p
                v-if="isServerFault"
                class="mt-8 border-t border-[#eceee6] pt-6 text-xs leading-6 text-[#7d8a9a]"
            >
                If this keeps happening,
                <Link
                    :href="contact.url()"
                    class="font-bold text-[#0b2545] underline-offset-2 hover:underline"
                >
                    let us know
                    <ArrowRight class="inline h-3 w-3" />
                </Link>
            </p>
        </div>
    </main>
</template>

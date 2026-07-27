<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, ShieldAlert } from 'lucide-vue-next';
import { computed } from 'vue';
import { show as my201File } from '@/actions/App/Http/Controllers/Employee/My201FileController';

const page = usePage();

// Shared from HandleInertiaRequests. Staff who were already working when the
// declaration was introduced are prompted rather than locked out, so this is
// the only thing that tells them there is something to do.
const pending = computed(() => page.props.pendingDeclaration === true);

// Already on the sheet: the declaration itself is right there, and a banner
// pointing at the page you are looking at is noise.
const onTheSheet = computed(() => page.url.startsWith('/my/201-file'));
</script>

<template>
    <Link
        v-if="pending && !onTheSheet"
        :href="my201File.url()"
        class="group mx-4 mt-4 flex items-center gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 transition hover:bg-amber-500/15"
    >
        <ShieldAlert class="h-5 w-5 shrink-0 text-amber-600" />
        <p class="text-sm font-medium text-amber-700 dark:text-amber-400">
            Your Employee Information Sheet needs your certification. Please
            review it and accept the declaration.
        </p>
        <ChevronRight
            class="ml-auto h-4 w-4 shrink-0 text-amber-600 transition group-hover:translate-x-0.5"
        />
    </Link>
</template>

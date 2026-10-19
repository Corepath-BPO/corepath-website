<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, TriangleAlert } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import * as disciplinaryRecords from '@/routes/disciplinary-records';

const page = usePage();

const unacknowledged = computed<number>(
    () => (page.props.unacknowledgedDiscipline as number | undefined) ?? 0,
);

/**
 * Hidden on the records page itself, which carries its own fuller notice.
 */
const visible = computed(
    () =>
        unacknowledged.value > 0 &&
        page.component !== 'disciplinary-records/Index',
);
</script>

<template>
    <!--
        Shown on every page until each record is acknowledged, and worded so a
        colleague glancing at the screen learns nothing: "HR record", never
        "disciplinary", and no count.
    -->
    <div
        v-if="visible"
        role="status"
        class="flex flex-wrap items-center gap-3 border-b border-amber-500/40 bg-amber-500/10 px-6 py-2.5 text-sm md:px-4"
    >
        <TriangleAlert
            class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400"
        />
        <p class="min-w-0 flex-1">
            <span class="font-medium">An HR record needs your attention.</span>
            Please open it, read it carefully, and confirm you have received it.
            If it asks for your written explanation, you can send that from the
            same page.
        </p>
        <Button as-child size="sm" variant="outline" class="bg-background">
            <Link :href="disciplinaryRecords.index()">
                View now
                <ArrowRight class="h-4 w-4" />
            </Link>
        </Button>
    </div>
</template>

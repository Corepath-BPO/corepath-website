<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import StaffAvatar from '@/components/StaffAvatar.vue';

/**
 * A staff member in a table row: photo, name, and one line of context.
 *
 * The employee list is the reference for every screen that shows staff, and
 * this is the cell it uses. Before it existed each list drew its own — one
 * round avatar, one square, one with the name linked and one without.
 */
withDefaults(
    defineProps<{
        name: string | null;
        photo?: string | null;
        /** The line beneath the name: email, position, department. */
        secondary?: string | null;
        /** Their 201 file. Given one, the photo and name link to it. */
        href?: string | null;
    }>(),
    { photo: null, secondary: null, href: null },
);
</script>

<template>
    <div class="flex items-center gap-3">
        <Link v-if="href" :href="href" class="shrink-0">
            <StaffAvatar :name="name" :photo="photo" />
        </Link>
        <StaffAvatar v-else :name="name" :photo="photo" />

        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <Link
                    v-if="href"
                    :href="href"
                    class="truncate font-medium hover:underline"
                >
                    {{ name ?? '—' }}
                </Link>
                <p v-else class="truncate font-medium">{{ name ?? '—' }}</p>

                <!-- Badges the row wants beside the name, e.g. "Onboarding". -->
                <slot name="badge" />
            </div>

            <p
                v-if="secondary || $slots.secondary"
                class="truncate text-xs text-muted-foreground"
            >
                <slot name="secondary">{{ secondary }}</slot>
            </p>
        </div>
    </div>
</template>

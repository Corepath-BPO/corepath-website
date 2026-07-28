<script setup lang="ts">
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';

/**
 * A staff member's photo, falling back to their initials.
 *
 * Separate from UserInfo, which needs a full User object. Request lists only
 * carry a name and a photo path, so this takes exactly that.
 */
const props = withDefaults(
    defineProps<{
        name: string | null;
        photo?: string | null;
        /** Tailwind size classes, e.g. "size-8". */
        size?: string;
    }>(),
    { photo: null, size: 'size-9' },
);

const { getInitials } = useInitials();

const initials = computed(() => getInitials(props.name ?? ''));
</script>

<template>
    <Avatar :class="[size, 'shrink-0 rounded-lg']">
        <AvatarImage
            v-if="photo"
            :src="photo"
            :alt="name ?? 'Staff member'"
            class="rounded-lg object-cover"
        />
        <AvatarFallback class="rounded-lg text-xs font-semibold">
            {{ initials || '?' }}
        </AvatarFallback>
    </Avatar>
</template>

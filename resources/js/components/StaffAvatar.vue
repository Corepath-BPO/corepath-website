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
    <!--
        Round and brand-tinted, matching the employee list. That page is the
        reference for anywhere staff are shown, and this used to be a tinted
        square, so the same person looked different on two screens.
    -->
    <Avatar :class="[size, 'shrink-0 rounded-full']">
        <AvatarImage
            v-if="photo"
            :src="photo"
            :alt="name ?? 'Staff member'"
            class="rounded-full object-cover"
        />
        <AvatarFallback
            class="rounded-full bg-primary/10 text-xs font-bold text-primary"
        >
            {{ initials || '?' }}
        </AvatarFallback>
    </Avatar>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()
</script>

<template>
  <tr
    data-slot="table-row"
    :class="cn('hover:bg-muted/20 data-[state=selected]:bg-muted border-b border-sidebar-border/60 transition-colors has-aria-expanded:bg-muted/20', props.class)"
  >
    <slot />
  </tr>
</template>

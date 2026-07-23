<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <div
    data-slot="dialog-header"
    :class="cn('sticky top-0 z-10 -mx-6 -mt-6 flex flex-col gap-2 border-b bg-background px-6 pb-4 pt-6 text-center sm:text-left', props.class)"
  >
    <slot />
  </div>
</template>

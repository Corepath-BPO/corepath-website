<script setup lang="ts">
import { ChevronsUpDown, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';

/**
 * A searchable checklist in a popover, for picking several departments or
 * people. The app has no multi-select, and a long staff list needs the search.
 */
const props = defineProps<{
    id: string;
    options: { id: number; name: string }[];
    placeholder: string;
    searchPlaceholder: string;
}>();

const selected = defineModel<number[]>({ required: true });

const search = ref('');

const visible = computed(() => {
    const term = search.value.trim().toLowerCase();

    return term === ''
        ? props.options
        : props.options.filter((option) =>
              option.name.toLowerCase().includes(term),
          );
});

const chosen = computed(() =>
    props.options.filter((option) => selected.value.includes(option.id)),
);

function toggle(id: number, on: boolean | 'indeterminate'): void {
    selected.value =
        on === true
            ? [...selected.value, id]
            : selected.value.filter((candidate) => candidate !== id);
}
</script>

<template>
    <div class="space-y-2">
        <Popover>
            <PopoverTrigger as-child>
                <Button
                    :id="id"
                    type="button"
                    variant="outline"
                    class="w-full justify-between font-normal"
                >
                    <span class="truncate text-muted-foreground">
                        {{
                            chosen.length
                                ? `${chosen.length} selected`
                                : placeholder
                        }}
                    </span>
                    <ChevronsUpDown class="h-4 w-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent class="w-72 space-y-2 p-2" align="start">
                <Input
                    v-model="search"
                    :placeholder="searchPlaceholder"
                    class="h-8"
                />
                <ul class="max-h-60 space-y-0.5 overflow-y-auto">
                    <li v-for="option in visible" :key="option.id">
                        <label
                            class="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 text-sm hover:bg-muted"
                        >
                            <Checkbox
                                :model-value="selected.includes(option.id)"
                                @update:model-value="toggle(option.id, $event)"
                            />
                            <span class="truncate">{{ option.name }}</span>
                        </label>
                    </li>
                    <li
                        v-if="visible.length === 0"
                        class="px-2 py-1.5 text-sm text-muted-foreground"
                    >
                        No matches.
                    </li>
                </ul>
            </PopoverContent>
        </Popover>

        <div v-if="chosen.length" class="flex flex-wrap gap-1">
            <Badge
                v-for="option in chosen"
                :key="option.id"
                variant="secondary"
                class="gap-1"
            >
                {{ option.name }}
                <button
                    type="button"
                    class="rounded-full hover:text-destructive"
                    :aria-label="`Remove ${option.name}`"
                    @click="toggle(option.id, false)"
                >
                    <X class="h-3 w-3" />
                </button>
            </Badge>
        </div>
    </div>
</template>

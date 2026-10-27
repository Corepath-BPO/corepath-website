<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';

/**
 * Full-time, part-time, or not sure yet -- asked before the consultation so
 * the call can start from the arrangement the client has in mind.
 */
defineProps<{
    options: Choice[];
    error?: string;
}>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <fieldset>
        <legend :class="publicLabelClass">
            Preferred Staffing Arrangement
        </legend>
        <div class="mt-2 grid gap-3 sm:grid-cols-3">
            <label
                v-for="option in options"
                :key="option.value"
                class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 text-sm font-bold text-[#0b2545] transition"
                :class="
                    model === option.value
                        ? 'border-[#7bc043] bg-[#edf7e8]'
                        : 'border-[#dfe3da] hover:border-[#7bc043]'
                "
            >
                <input
                    v-model="model"
                    type="radio"
                    name="engagement_type"
                    :value="option.value"
                    class="accent-[#7bc043]"
                />
                {{ option.label }}
            </label>
        </div>
        <InputError class="mt-2" :message="error" />
    </fieldset>
</template>

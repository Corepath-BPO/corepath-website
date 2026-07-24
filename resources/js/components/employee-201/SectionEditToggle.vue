<script setup lang="ts">
import { Pencil, Save, X } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';

defineProps<{
    active: boolean;
    canEdit: boolean;
    processing: boolean;
}>();

defineEmits<{
    edit: [];
    save: [];
    cancel: [];
}>();
</script>

<template>
    <div v-if="canEdit" class="flex items-center gap-1.5">
        <template v-if="active">
            <Button
                type="button"
                size="icon"
                variant="ghost"
                title="Cancel"
                @click="$emit('cancel')"
            >
                <X class="size-4" />
            </Button>
            <Button
                type="button"
                size="sm"
                :disabled="processing"
                @click="$emit('save')"
            >
                <Save class="mr-1 size-4" />
                {{ processing ? 'Saving…' : 'Save' }}
            </Button>
        </template>
        <Button
            v-else
            type="button"
            size="icon"
            variant="ghost"
            title="Edit"
            @click="$emit('edit')"
        >
            <Pencil class="size-4" />
        </Button>
    </div>
</template>

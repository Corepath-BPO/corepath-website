<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { confirmState, resolveConfirm } from '@/composables/useConfirm';
</script>

<template>
    <Dialog
        :open="confirmState.open"
        @update:open="(v) => (v ? null : resolveConfirm(false))"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ confirmState.title }}</DialogTitle>
                <DialogDescription v-if="confirmState.message">
                    {{ confirmState.message }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    @click="resolveConfirm(false)"
                >
                    {{ confirmState.cancelLabel }}
                </Button>
                <Button
                    type="button"
                    :variant="
                        confirmState.destructive ? 'destructive' : 'default'
                    "
                    @click="resolveConfirm(true)"
                >
                    {{ confirmState.confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

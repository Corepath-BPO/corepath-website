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
        <!--
            One layer above every other dialog. This host is mounted once with
            the layout, so a dialog a page opens later sits after it in the DOM
            and, at the same z-index, would cover it -- leaving a confirmation
            asked from inside a dialog hidden and the screen frozen behind it.
        -->
        <DialogContent class="z-[60] sm:max-w-md" overlay-class="z-[60]">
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

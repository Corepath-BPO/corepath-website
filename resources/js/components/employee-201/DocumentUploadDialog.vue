<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Upload } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type Option = { value: string; label: string };

const props = defineProps<{
    open: boolean;
    storeUrl: string;
    types: Option[];
    /** Opened from a checklist row: the type is already known. */
    presetTypeId?: string;
}>();

const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const fileInput = ref<HTMLInputElement | null>(null);

const defaultType = (): string =>
    props.presetTypeId ??
    props.types.find((type) => type.label === 'Other')?.value ??
    props.types[0]?.value ??
    '';

const form = useForm<{
    document_type_id: string;
    title: string;
    file: File | null;
}>({
    document_type_id: defaultType(),
    title: '',
    file: null,
});

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.reset();
            form.clearErrors();
            form.document_type_id = defaultType();
        }
    },
);

function onFileChange(event: Event): void {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submit(): void {
    form.post(props.storeUrl, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            if (fileInput.value) {
                fileInput.value.value = '';
            }

            emit('update:open', false);
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="(value) => emit('update:open', value)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Add Document</DialogTitle>
            </DialogHeader>

            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                <div class="grid gap-1.5">
                    <Label>Type</Label>
                    <Select
                        v-model="form.document_type_id"
                        :disabled="presetTypeId !== undefined"
                    >
                        <SelectTrigger>
                            <SelectValue placeholder="Select…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in types"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.document_type_id" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="document-title">Title (optional)</Label>
                    <Input
                        id="document-title"
                        v-model="form.title"
                        placeholder="e.g. Appointment Paper 2024"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="document-file">File</Label>
                    <Input
                        id="document-file"
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                        @change="onFileChange"
                    />
                    <InputError :message="form.errors.file" />
                </div>

                <div class="sm:col-span-2">
                    <Button
                        type="submit"
                        size="sm"
                        :disabled="form.processing || !form.file"
                    >
                        <Upload class="mr-1 size-4" /> Upload
                    </Button>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>

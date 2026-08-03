<script setup lang="ts">
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    Code,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link2,
    List,
    ListOrdered,
    Loader2,
    Minus,
    Quote,
    Redo2,
    Strikethrough,
    Underline as UnderlineIcon,
    Undo2,
    Unlink,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Separator } from '@/components/ui/separator';
import { Toggle } from '@/components/ui/toggle';
import {
    EditorImage,
    isUploadableImage,
    uploadEditorImage,
} from '@/lib/tiptap/editorImage';

const props = withDefaults(
    defineProps<{
        /**
         * Endpoint that accepts an `image` file and answers with `{ url }`.
         * Given one, the editor gains an image button and accepts images
         * dropped or pasted straight into the body.
         */
        uploadUrl?: string;
        placeholder?: string;
        /** Tailwind min-height class for the writing area. */
        minHeight?: string;
        /** Show the live word and character count under the editor. */
        showCount?: boolean;
    }>(),
    {
        uploadUrl: undefined,
        placeholder: 'Start writing…',
        minHeight: 'min-h-40',
        showCount: false,
    },
);

const model = defineModel<string>({ default: '' });

const uploading = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);
const linkOpen = ref(false);
const linkUrl = ref('');

const canUploadImages = computed(() => props.uploadUrl !== undefined);

const editor = useEditor({
    content: model.value,
    extensions: [
        StarterKit.configure({ link: { openOnClick: false } }),
        EditorImage,
        Placeholder.configure({ placeholder: () => props.placeholder }),
    ],
    editorProps: {
        attributes: {
            class: `rich-text max-w-none ${props.minHeight} rounded-b-md bg-transparent px-3 py-2 focus:outline-none`,
        },
        // Dropping or pasting a photo is how most people expect to add one, so
        // both paths run the same upload the toolbar button does. Returning
        // true stops tiptap from also inserting the raw file as text.
        handleDrop: (_view, event) => handleFiles(event.dataTransfer?.files),
        handlePaste: (_view, event) => handleFiles(event.clipboardData?.files),
    },
    onUpdate: ({ editor }) => {
        model.value = editor.getHTML();
    },
});

watch(model, (value) => {
    if (editor.value && editor.value.getHTML() !== value) {
        editor.value.commands.setContent(value, { emitUpdate: false });
    }
});

const counts = computed(() => {
    const text = editor.value?.getText() ?? '';
    const words = text.trim() ? text.trim().split(/\s+/).length : 0;

    return { words, characters: text.length };
});

/**
 * Upload every image among the given files and insert them at the cursor.
 *
 * Returns whether anything was handled, which is what tells ProseMirror to
 * leave the drop or paste alone.
 */
function handleFiles(files: FileList | undefined): boolean {
    if (!canUploadImages.value || !files || files.length === 0) {
        return false;
    }

    const images = Array.from(files).filter(isUploadableImage);

    if (images.length === 0) {
        return false;
    }

    void insertImages(images);

    return true;
}

async function insertImages(files: File[]): Promise<void> {
    if (!props.uploadUrl || !editor.value) {
        return;
    }

    uploading.value = true;

    try {
        for (const file of files) {
            const url = await uploadEditorImage(props.uploadUrl, file);

            editor.value
                .chain()
                .focus()
                .insertContent({
                    type: 'image',
                    attrs: { src: url, alt: '', class: 'w-full' },
                })
                .run();
        }
    } catch (error) {
        toast.error(
            error instanceof Error
                ? error.message
                : 'The image could not be uploaded.',
        );
    } finally {
        uploading.value = false;
    }
}

function pickImage(): void {
    fileInput.value?.click();
}

function onImagePicked(event: Event): void {
    const input = event.target as HTMLInputElement;

    if (input.files) {
        void insertImages(Array.from(input.files).filter(isUploadableImage));
    }

    // Clear it so picking the same file twice in a row still fires a change.
    input.value = '';
}

/**
 * Load the current link's href into the popover before it opens, so editing an
 * existing link starts from what is already there. The trigger itself handles
 * opening and closing.
 */
function primeLinkUrl(): void {
    linkUrl.value = editor.value?.getAttributes('link').href ?? '';
}

function applyLink(): void {
    if (!editor.value) {
        return;
    }

    const url = linkUrl.value.trim();

    if (url) {
        editor.value
            .chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href: url })
            .run();
    } else {
        editor.value.chain().focus().unsetLink().run();
    }

    linkOpen.value = false;
    linkUrl.value = '';
}

function removeLink(): void {
    editor.value?.chain().focus().unsetLink().run();
}
</script>

<template>
    <div
        v-if="editor"
        class="overflow-hidden rounded-md border border-input focus-within:ring-1 focus-within:ring-ring"
    >
        <div
            class="flex flex-wrap items-center gap-0.5 border-b border-input bg-muted/40 p-1.5"
        >
            <Toggle
                type="button"
                size="sm"
                aria-label="Bold"
                :model-value="editor.isActive('bold')"
                @update:model-value="editor.chain().focus().toggleBold().run()"
            >
                <Bold class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Italic"
                :model-value="editor.isActive('italic')"
                @update:model-value="
                    editor.chain().focus().toggleItalic().run()
                "
            >
                <Italic class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Underline"
                :model-value="editor.isActive('underline')"
                @update:model-value="
                    editor.chain().focus().toggleUnderline().run()
                "
            >
                <UnderlineIcon class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Strikethrough"
                :model-value="editor.isActive('strike')"
                @update:model-value="
                    editor.chain().focus().toggleStrike().run()
                "
            >
                <Strikethrough class="h-4 w-4" />
            </Toggle>

            <Separator orientation="vertical" class="mx-1 h-5" />

            <Toggle
                type="button"
                size="sm"
                aria-label="Heading 2"
                :model-value="editor.isActive('heading', { level: 2 })"
                @update:model-value="
                    editor.chain().focus().toggleHeading({ level: 2 }).run()
                "
            >
                <Heading2 class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Heading 3"
                :model-value="editor.isActive('heading', { level: 3 })"
                @update:model-value="
                    editor.chain().focus().toggleHeading({ level: 3 }).run()
                "
            >
                <Heading3 class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Bullet list"
                :model-value="editor.isActive('bulletList')"
                @update:model-value="
                    editor.chain().focus().toggleBulletList().run()
                "
            >
                <List class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Numbered list"
                :model-value="editor.isActive('orderedList')"
                @update:model-value="
                    editor.chain().focus().toggleOrderedList().run()
                "
            >
                <ListOrdered class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Quote"
                :model-value="editor.isActive('blockquote')"
                @update:model-value="
                    editor.chain().focus().toggleBlockquote().run()
                "
            >
                <Quote class="h-4 w-4" />
            </Toggle>
            <Toggle
                type="button"
                size="sm"
                aria-label="Code block"
                :model-value="editor.isActive('codeBlock')"
                @update:model-value="
                    editor.chain().focus().toggleCodeBlock().run()
                "
            >
                <Code class="h-4 w-4" />
            </Toggle>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                aria-label="Divider"
                @click="editor.chain().focus().setHorizontalRule().run()"
            >
                <Minus class="h-4 w-4" />
            </Button>

            <Separator orientation="vertical" class="mx-1 h-5" />

            <Popover v-model:open="linkOpen">
                <PopoverTrigger as-child>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        aria-label="Link"
                        :class="editor.isActive('link') ? 'bg-accent' : ''"
                        @click="primeLinkUrl"
                    >
                        <Link2 class="h-4 w-4" />
                    </Button>
                </PopoverTrigger>
                <PopoverContent class="w-72 space-y-2" align="start">
                    <Input
                        v-model="linkUrl"
                        type="url"
                        placeholder="https://example.com"
                        @keydown.enter.prevent="applyLink"
                    />
                    <div class="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="linkOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="button" size="sm" @click="applyLink">
                            Apply
                        </Button>
                    </div>
                </PopoverContent>
            </Popover>
            <Button
                v-if="editor.isActive('link')"
                type="button"
                variant="ghost"
                size="sm"
                aria-label="Remove link"
                @click="removeLink"
            >
                <Unlink class="h-4 w-4" />
            </Button>

            <template v-if="canUploadImages">
                <Separator orientation="vertical" class="mx-1 h-5" />
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="uploading"
                    aria-label="Insert image"
                    @click="pickImage"
                >
                    <Loader2 v-if="uploading" class="h-4 w-4 animate-spin" />
                    <ImagePlus v-else class="h-4 w-4" />
                </Button>
                <input
                    ref="fileInput"
                    type="file"
                    accept="image/*"
                    multiple
                    class="hidden"
                    @change="onImagePicked"
                />
            </template>

            <div class="ml-auto flex items-center gap-0.5">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    aria-label="Undo"
                    :disabled="!editor.can().undo()"
                    @click="editor.chain().focus().undo().run()"
                >
                    <Undo2 class="h-4 w-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    aria-label="Redo"
                    :disabled="!editor.can().redo()"
                    @click="editor.chain().focus().redo().run()"
                >
                    <Redo2 class="h-4 w-4" />
                </Button>
            </div>
        </div>

        <EditorContent :editor="editor" />

        <div
            v-if="showCount"
            class="flex items-center justify-between border-t border-input bg-muted/40 px-3 py-1.5 text-xs text-muted-foreground"
        >
            <span v-if="canUploadImages">
                Drag, drop, or paste images straight into the article.
            </span>
            <span v-else></span>
            <span>
                {{ counts.words }} words · {{ counts.characters }} characters
            </span>
        </div>
    </div>
</template>

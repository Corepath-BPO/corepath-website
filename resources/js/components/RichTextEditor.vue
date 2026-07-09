<script setup lang="ts">
import Link from '@tiptap/extension-link';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { Bold, Heading2, Italic, List, ListOrdered } from 'lucide-vue-next';
import { watch } from 'vue';

const model = defineModel<string>({ default: '' });

const editor = useEditor({
    content: model.value,
    extensions: [StarterKit, Link.configure({ openOnClick: false })],
    editorProps: {
        attributes: {
            class: 'prose prose-sm dark:prose-invert max-w-none min-h-40 rounded-md border border-input bg-transparent px-3 py-2 focus:outline-none',
        },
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

const toggle = (fn: () => void) => fn();
</script>

<template>
    <div v-if="editor" class="rounded-md border border-input">
        <div class="flex flex-wrap gap-1 border-b border-input p-1.5">
            <button
                type="button"
                class="rounded p-1.5 hover:bg-muted"
                :class="{ 'bg-muted': editor.isActive('bold') }"
                @click="
                    toggle(() => editor!.chain().focus().toggleBold().run())
                "
            >
                <Bold class="h-4 w-4" />
            </button>
            <button
                type="button"
                class="rounded p-1.5 hover:bg-muted"
                :class="{ 'bg-muted': editor.isActive('italic') }"
                @click="
                    toggle(() => editor!.chain().focus().toggleItalic().run())
                "
            >
                <Italic class="h-4 w-4" />
            </button>
            <button
                type="button"
                class="rounded p-1.5 hover:bg-muted"
                :class="{
                    'bg-muted': editor.isActive('heading', { level: 2 }),
                }"
                @click="
                    toggle(() =>
                        editor!
                            .chain()
                            .focus()
                            .toggleHeading({ level: 2 })
                            .run(),
                    )
                "
            >
                <Heading2 class="h-4 w-4" />
            </button>
            <button
                type="button"
                class="rounded p-1.5 hover:bg-muted"
                :class="{ 'bg-muted': editor.isActive('bulletList') }"
                @click="
                    toggle(() =>
                        editor!.chain().focus().toggleBulletList().run(),
                    )
                "
            >
                <List class="h-4 w-4" />
            </button>
            <button
                type="button"
                class="rounded p-1.5 hover:bg-muted"
                :class="{ 'bg-muted': editor.isActive('orderedList') }"
                @click="
                    toggle(() =>
                        editor!.chain().focus().toggleOrderedList().run(),
                    )
                "
            >
                <ListOrdered class="h-4 w-4" />
            </button>
        </div>
        <EditorContent :editor="editor" />
    </div>
</template>

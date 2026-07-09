<script setup lang="ts">
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    Heading2,
    Italic,
    Link2,
    List,
    ListOrdered,
    Unlink,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';

const model = defineModel<string>({ default: '' });

const editor = useEditor({
    content: model.value,
    extensions: [StarterKit.configure({ link: { openOnClick: false } })],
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

const showLinkInput = ref(false);
const linkUrl = ref('');

const openLinkInput = () => {
    if (!editor.value) {
        return;
    }

    if (editor.value.isActive('link')) {
        editor.value.chain().focus().unsetLink().run();
        return;
    }

    linkUrl.value = editor.value.getAttributes('link').href ?? '';
    showLinkInput.value = true;
};

const applyLink = () => {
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

    showLinkInput.value = false;
    linkUrl.value = '';
};

const cancelLinkInput = () => {
    showLinkInput.value = false;
    linkUrl.value = '';
};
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
            <button
                type="button"
                class="rounded p-1.5 hover:bg-muted"
                :class="{ 'bg-muted': editor.isActive('link') }"
                @click="openLinkInput"
            >
                <Link2 class="h-4 w-4" />
            </button>
            <button
                v-if="editor.isActive('link')"
                type="button"
                class="rounded p-1.5 hover:bg-muted"
                @click="toggle(() => editor!.chain().focus().unsetLink().run())"
            >
                <Unlink class="h-4 w-4" />
            </button>
            <div v-if="showLinkInput" class="flex items-center gap-1">
                <input
                    v-model="linkUrl"
                    type="url"
                    placeholder="https://example.com"
                    class="rounded border border-input bg-transparent px-2 py-1 text-sm focus:outline-none"
                    @keydown.enter.prevent="applyLink"
                    @keydown.escape.prevent="cancelLinkInput"
                />
                <button
                    type="button"
                    class="rounded p-1.5 hover:bg-muted"
                    @click="applyLink"
                >
                    Apply
                </button>
            </div>
        </div>
        <EditorContent :editor="editor" />
    </div>
</template>

import { Node, mergeAttributes, nodeInputRule } from '@tiptap/core';

/**
 * Markdown-style image shorthand: `![alt](https://example.com/photo.jpg)`.
 */
const IMAGE_INPUT_REGEX = /(?:^|\s)!\[(.+|:?)]\((\S+)(?:\s+["'](\S+)["'])?\)$/;

/**
 * A block-level image node for the article editor.
 *
 * Written here rather than pulled from `@tiptap/extension-image` so the node's
 * HTML matches exactly what the server's `post` Purify profile allows -- a bare
 * `<img>` carrying src, alt, title, and the width class an author picked.
 */
export const EditorImage = Node.create({
    name: 'image',
    group: 'block',
    // Nothing sits inside an image, and a caret should never land in the
    // middle of one; selecting it whole is what makes Backspace remove it.
    atom: true,
    draggable: true,

    addAttributes() {
        return {
            src: { default: null },
            alt: { default: null },
            title: { default: null },
            // The size choice is stored as a class, not inline width, so the
            // public article stylesheet stays in charge of how it renders.
            class: { default: 'w-full' },
        };
    },

    parseHTML() {
        return [{ tag: 'img[src]' }];
    },

    renderHTML({ HTMLAttributes }) {
        return ['img', mergeAttributes(HTMLAttributes)];
    },

    addInputRules() {
        return [
            nodeInputRule({
                find: IMAGE_INPUT_REGEX,
                type: this.type,
                getAttributes: (match) => {
                    const [, , alt, src, title] = match;

                    return { src, alt, title };
                },
            }),
        ];
    },
});

/**
 * Upload one image and return the public URL the server stored it at.
 *
 * Throws with the server's own validation message where there is one, so a
 * rejected file ("must not be greater than 4096 kilobytes") explains itself
 * instead of failing as a generic error.
 */
export async function uploadEditorImage(
    uploadUrl: string,
    file: File,
): Promise<string> {
    const body = new FormData();
    body.append('image', file);

    const response = await fetch(uploadUrl, {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
    });

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        throw new Error(
            payload?.errors?.image?.[0] ??
                payload?.message ??
                'The image could not be uploaded.',
        );
    }

    return payload.url as string;
}

/**
 * Whether a dropped or pasted file is an image the editor should upload.
 */
export function isUploadableImage(file: File): boolean {
    return file.type.startsWith('image/');
}

/**
 * Laravel's CSRF token, taken from the XSRF-TOKEN cookie it sets on every
 * response. The layout renders no csrf-token meta tag, and this upload runs
 * outside Inertia's own client, so the cookie is the only source available.
 */
function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

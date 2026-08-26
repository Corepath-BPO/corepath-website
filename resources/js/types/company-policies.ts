/** A file hanging off a policy, as the handbook screens receive it. */
export type PolicyAttachment = {
    id: number;
    name: string;
    original_name: string;
    size: number;
    /** What the browser can render in place. Decided server-side. */
    preview: 'pdf' | 'image' | 'none';
};

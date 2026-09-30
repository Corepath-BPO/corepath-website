/** A file on a learning material, as the screens receive it. */
export type LearningFile = {
    id: number;
    name: string;
    size: number;
    /** What the browser can show in place. Decided server-side. */
    preview: 'pdf' | 'image' | 'none';
};

export type LearningLink = {
    label: string;
    url: string;
    /** The site it opens; only on the staff side. */
    domain?: string;
};

export type LearningMaterialFormData = {
    id: number;
    title: string;
    slug: string;
    category: string;
    summary: string | null;
    body: string;
    is_published: boolean;
    updated_at: string | null;
    /** Exact save time; the edit page remounts the form when it changes. */
    saved_at: string | null;
    attachments: LearningFile[];
    links: LearningLink[];
};

export type FieldValue =
    | string
    | number
    | boolean
    | null
    | FieldValue[]
    | { [key: string]: FieldValue };

export type FieldValues = Record<string, FieldValue>;

export type ContentField = {
    type:
        | 'text'
        | 'textarea'
        | 'rich_text'
        | 'number'
        | 'checkbox'
        | 'select'
        | 'lines'
        | 'media'
        | 'vocabularies'
        | 'repeater'
        | 'hidden';
    name: string;
    label: string;
    help: string | null;
    required: boolean;
    default: FieldValue;
    min: number;
    max: number;
    when: { field: string; values: string[] } | null;
    options: { value: string | number; label: string }[];
    fields: ContentField[];
    kind: string | null;
};

export type MediaRow = {
    id: string;
    url: string;
    mime: string;
    alt: string | null;
    size: number;
};

export type PublishStatus = 'draft' | 'published' | 'archived';

export type ContentRow = {
    id: string;
    title: string;
    detail: string;
    status: PublishStatus | null;
    updated_at: string | null;
};

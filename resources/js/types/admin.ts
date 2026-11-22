export type ResourceMeta = {
    title: string;
    singular: string;
    route: string;
    baseUrl: string;
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    searchPlaceholder: string | null;
};

export type Column = {
    key: string;
    label: string;
    type?: 'text' | 'money' | 'boolean' | 'image' | 'badge' | 'date' | 'datetime' | 'number' | 'link' | 'status';
    sortable?: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
};

export type Filter = { name: string; label: string; options: { value: string; label: string }[] };

export type FieldOption = Record<string, string>;

export type Field = {
    name: string;
    label: string;
    type: 'text' | 'textarea' | 'number' | 'money' | 'email' | 'password' | 'select' | 'checkboxes' | 'toggle' | 'image' | 'images' | 'lines' | 'date' | 'time';
    options?: FieldOption;
    help?: string;
    required?: boolean;
    default?: unknown;
};

export type ImageValue = { path: string | null; url: string | null };

import type { OperatorIconName } from '@/components/operator/icons';

export type Column = {
    key: string;
    label: string;
    sortable?: boolean;
    hidden?: boolean;
};

export type ResourceMeta = {
    /** Zoekresultaten (meldingen): zoekveld doorzoekt de volledige tekst, met link naar Uitgebreid zoeken */
    search?: { q: string; advanced: string };
    slug: string;
    singular: string;
    newLabel?: string;
    plural: string;
    icon: OperatorIconName;
    columns: Column[];
    can: {
        read: boolean;
        write: boolean;
        create: boolean;
        archive: boolean;
        delete?: boolean;
    };
    title?: string;
    base?: string;
    createUrl?: string;
    viewKey?: string;
    columnPrefs?:
        | { key: string; visible?: boolean; width?: number | null }[]
        | null;
    columnDefaults?:
        | { key: string; visible?: boolean; width?: number | null }[]
        | null;
    previewPrefs?: string[] | null;
    previewDefaults?: string[] | null;
    /** Opgeslagen weergaven (kolommen + voorbeeld) om te kiezen bij elk overzicht van deze soort */
    viewTemplates?: ViewTemplate[];
    canEditDefaults?: boolean;
    filterDefs?: {
        key: string;
        label: string;
        default: string;
        options: Record<string, string>;
    }[];
    /** Bulkacties in het "Meer"-menu van het overzicht (op de aangevinkte regels). */
    bulk?: {
        url: string;
        printUrl?: string;
        actions: BulkAction[];
    } | null;
};

export type BulkAction = {
    key: string;
    label: string;
    /** Eerst een venstertje met (optionele) actietekst */
    prompt?: boolean;
    confirm?: string;
    /** Opent de afdrukopmaak in een nieuw venster */
    print?: boolean;
};

export type Field = {
    name: string;
    label: string;
    type:
        | 'text'
        | 'textarea'
        | 'select'
        | 'checkbox'
        | 'checkboxes'
        | 'relation'
        | 'relations'
        | 'permissions'
        | 'mailfolders'
        | 'mailaddresses'
        | 'color'
        | 'segments'
        | 'shift'
        | 'lookup'
        | 'richtext'
        | 'timeline'
        | 'object'
        | 'attachments'
        | 'objects';
    /** attachments/objects: basisadres (bv. /contracten) */
    base?: string;
    /** lookup: opties met numerieke waarde; parent = filter op dependsOn (bv. subcategorie) */
    minHeight?: number;
    hiddenWhen?: string;
    readonly?: boolean;
    roles?: {
        value: number;
        label: string;
        color: string;
        striped: boolean;
        presence: string;
    }[];
    inputType?: string;
    /** mailfolders: keuzes voor de regels per map */
    groups?: { value: number; label: string }[];
    categories?: { value: number; label: string }[];
    /** mailaddresses: extra keuzes per adresregel */
    subcategories?: { value: number; label: string; parent?: number }[];
    ticketTypes?: { value: number; label: string }[];
    impacts?: { value: number; label: string }[];
    urgencies?: { value: number; label: string }[];
    passwordButton?: boolean;
    /** Wachtwoordvenster voor behandelaar (standaard) of selfserviceportal */
    passwordAudience?: 'operator' | 'portal';
    userField?: string;
    startField?: string;
    endField?: string;
    required?: boolean;
    autofocus?: boolean;
    hideLabel?: boolean;
    help?: string;
    resource?: string;
    dependsOn?: string;
    /** Keuzelijst beperken tot kaarten die bij deze kaart horen: kolom = id van de huidige kaart (bv. contactpersonen van deze leverancier). Nieuwe kaart: eerst opslaan. */
    whereRecord?: string;
    where?: Record<string, unknown>;
    rows?: number;
    placeholder?: string;
    options?: { value: string; label: string }[];
    catalog?: Record<
        string,
        {
            label: string;
            items: Record<string, { label: string; actions: string[] }>;
        }
    >;
    actions?: Record<string, string>;
};

export type Section = {
    /** Alleen tonen als deze velden deze waarde (of een van deze waarden) hebben */
    showWhen?: Record<string, string | number | boolean | string[]>;
    title: string;
    side?: 'left' | 'right';
    wide?: boolean;
    tab?: string;
    existingOnly?: boolean;
    fields: Field[];
};

export type RelatedTab = {
    key: string;
    label: string;
    count: number;
    resource: string;
    icon: OperatorIconName;
    prefill: string | null;
    pivot?: string | null;
    group?: string | null;
    linkable?: boolean;
    max?: number | null;
    columns: Column[];
    rows: ({ id: number; title: string; subtitle: string | null } & Record<
        string,
        unknown
    >)[];
};

export type ViewTemplate = {
    id: string;
    name: string;
    columns: { key: string; visible?: boolean; width?: number | null }[];
    preview: string[];
};

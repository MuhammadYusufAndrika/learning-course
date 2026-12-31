import { ArrowDown, ArrowUp, ChevronDown, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useContentForm } from '@/components/content/form-context';
import MediaField from '@/components/content/media-field';
import WordsField from '@/components/content/words-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { ContentField, FieldValue, FieldValues } from '@/types';

export const controlClass =
    'w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-60';

/** Nilai isian teks, angka, dan pilihan. */
function asText(value: FieldValue | undefined): string {
    return typeof value === 'string' || typeof value === 'number'
        ? String(value)
        : '';
}

export function applies(field: ContentField, values: FieldValues): boolean {
    return (
        field.when === null ||
        field.when.values.includes(asText(values[field.when.field]))
    );
}

/** Isi awal semua isian, dengan nilai tersimpan jika ada. */
export function withDefaults(
    fields: ContentField[],
    values: FieldValues,
): FieldValues {
    return Object.fromEntries(
        fields.map((field) => {
            const value = values[field.name];

            if (field.type === 'repeater') {
                const rows = Array.isArray(value)
                    ? value
                    : Array.from({ length: field.min }, () => ({}));

                return [
                    field.name,
                    rows.map((row) =>
                        withDefaults(field.fields, row as FieldValues),
                    ),
                ];
            }

            return [field.name, value ?? field.default];
        }),
    );
}

/** Baris kosong di isian daftar boleh diketik, tetapi tidak dikirim. */
export function withoutEmptyLines(
    fields: ContentField[],
    values: FieldValues,
): FieldValues {
    return Object.fromEntries(
        fields.map((field) => {
            const value = values[field.name] ?? null;

            if (!Array.isArray(value)) {
                return [field.name, value];
            }

            if (field.type === 'lines') {
                return [field.name, value.filter((line) => line !== '')];
            }

            return [
                field.name,
                field.type === 'repeater'
                    ? value.map((row) =>
                          withoutEmptyLines(field.fields, row as FieldValues),
                      )
                    : value,
            ];
        }),
    );
}

export function Fields({
    fields,
    values,
    prefix = '',
    compact = false,
}: {
    fields: ContentField[];
    values: FieldValues;
    prefix?: string;
    compact?: boolean;
}) {
    return (
        <div
            className={
                compact
                    ? 'grid flex-1 gap-2 sm:grid-cols-[repeat(auto-fit,minmax(11rem,1fr))]'
                    : 'grid gap-5'
            }
        >
            {fields
                .filter(
                    (field) =>
                        field.type !== 'hidden' && applies(field, values),
                )
                .map((field) => (
                    <Field
                        key={field.name}
                        field={field}
                        value={values[field.name] ?? null}
                        path={prefix + field.name}
                        compact={compact}
                    />
                ))}
        </div>
    );
}

function Field({
    field,
    value,
    path,
    compact,
}: {
    field: ContentField;
    value: FieldValue;
    path: string;
    compact: boolean;
}) {
    const { errors } = useContentForm();
    // Kesalahan pada satu baris daftar punya nomor di belakangnya.
    const error =
        errors[path] ??
        (field.type === 'lines'
            ? Object.entries(errors).find(([key]) =>
                  key.startsWith(`${path}.`),
              )?.[1]
            : undefined);
    const describedBy = error || field.help ? `${path}-note` : undefined;

    if (field.type === 'checkbox') {
        return (
            <div className={cn(compact && 'self-center')}>
                <label className="flex items-center gap-2 text-sm">
                    <Control
                        field={field}
                        value={value}
                        path={path}
                        describedBy={describedBy}
                    />
                    {field.label}
                </label>
                <InputError message={error} />
            </div>
        );
    }

    return (
        <div className="grid min-w-0 content-start gap-1.5">
            <Label
                htmlFor={path}
                className={cn(compact && 'text-xs text-muted-foreground')}
            >
                {field.label}
                {field.required && (
                    <span aria-hidden className="text-destructive">
                        *
                    </span>
                )}
            </Label>
            <Control
                field={field}
                value={value}
                path={path}
                describedBy={describedBy}
            />
            <div id={describedBy} className="empty:hidden">
                <InputError message={error} />
                {field.help && !error && (
                    <p className="text-xs text-muted-foreground">
                        {field.help}
                    </p>
                )}
            </div>
        </div>
    );
}

function Control({
    field,
    value,
    path,
    describedBy,
}: {
    field: ContentField;
    value: FieldValue;
    path: string;
    describedBy?: string;
}) {
    const { set, disabled, errors } = useContentForm();
    const shared = {
        id: path,
        disabled,
        'aria-describedby': describedBy,
        'aria-invalid': errors[path] !== undefined,
    };

    switch (field.type) {
        case 'checkbox':
            return (
                <input
                    {...shared}
                    type="checkbox"
                    className="size-4 accent-primary"
                    checked={value === true}
                    onChange={(event) => set(path, event.target.checked)}
                />
            );
        case 'select':
            return (
                <select
                    {...shared}
                    className={cn(controlClass, 'h-9')}
                    value={asText(value)}
                    onChange={(event) => set(path, event.target.value)}
                >
                    {(!field.required || !value) && <option value="">-</option>}
                    {field.options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            );
        case 'textarea':
        case 'rich_text':
            return (
                <textarea
                    {...shared}
                    className={cn(controlClass, 'field-sizing-content py-2')}
                    rows={field.type === 'rich_text' ? 8 : 2}
                    maxLength={field.max}
                    value={asText(value)}
                    onChange={(event) => set(path, event.target.value)}
                />
            );
        case 'lines':
            return (
                <textarea
                    {...shared}
                    className={cn(controlClass, 'field-sizing-content py-2')}
                    rows={2}
                    value={(value as string[]).join('\n')}
                    onChange={(event) =>
                        set(
                            path,
                            event.target.value === ''
                                ? []
                                : event.target.value.split('\n'),
                        )
                    }
                />
            );
        case 'media':
            return (
                <MediaField
                    path={path}
                    value={value as string | null}
                    kind={field.kind ?? ''}
                />
            );
        case 'vocabularies':
            return <WordsField path={path} value={value as string[]} />;
        case 'repeater':
            return (
                <Repeater
                    field={field}
                    path={path}
                    rows={value as FieldValues[]}
                />
            );
        default:
            return (
                <Input
                    {...shared}
                    type={field.type === 'number' ? 'number' : 'text'}
                    min={field.type === 'number' ? field.min : undefined}
                    max={field.type === 'number' ? field.max : undefined}
                    maxLength={field.type === 'text' ? field.max : undefined}
                    value={asText(value)}
                    onChange={(event) => set(path, event.target.value)}
                />
            );
    }
}

function Repeater({
    field,
    path,
    rows,
}: {
    field: ContentField;
    path: string;
    rows: FieldValues[];
}) {
    const t = useT();
    const { set, disabled } = useContentForm();
    // Bagian di dalam baris lain ditampilkan ringkas.
    const nested = path.includes('.');
    const [added, setAdded] = useState<number | null>(null);

    const move = (from: number, to: number) => {
        const next = [...rows];
        next.splice(to, 0, ...next.splice(from, 1));
        set(path, next);
    };
    const remove = (index: number) =>
        set(
            path,
            rows.filter((_, i) => i !== index),
        );

    return (
        <div className="grid gap-3" id={path}>
            {rows.map((row, index) => {
                const actions = !disabled && (
                    <RowActions
                        isFirst={index === 0}
                        isLast={index === rows.length - 1}
                        canRemove={rows.length > field.min}
                        onMove={(offset) => move(index, index + offset)}
                        onRemove={() => remove(index)}
                    />
                );
                const inner = (
                    <Fields
                        fields={field.fields}
                        values={row}
                        prefix={`${path}.${index}.`}
                        compact={nested}
                    />
                );

                return nested ? (
                    <div
                        key={index}
                        className="flex items-start gap-2 rounded-md bg-muted/40 p-2"
                    >
                        {inner}
                        {actions}
                    </div>
                ) : (
                    <Section
                        key={index}
                        title={`${index + 1}. ${summary(field, row)}`}
                        path={`${path}.${index}.`}
                        defaultOpen={rows.length <= 3 || index === added}
                        actions={actions}
                    >
                        {inner}
                    </Section>
                );
            })}
            {!disabled && rows.length < field.max && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="justify-self-start"
                    onClick={() => {
                        setAdded(rows.length);
                        set(path, [...rows, withDefaults(field.fields, {})]);
                    }}
                >
                    <Plus />
                    {t('Add')}
                </Button>
            )}
        </div>
    );
}

/** Judul baris: jenisnya, lalu teks pertama yang terisi. */
function summary(field: ContentField, row: FieldValues): string {
    const type = field.fields
        .find((item) => item.name === 'type')
        ?.options.find((option) => option.value === row.type)?.label;
    const text = ['prompt', 'title', 'german', 'source']
        .map((name) => row[name])
        .find((value) => typeof value === 'string' && value !== '');

    return [type, asText(text)].filter(Boolean).join(' · ');
}

function Section({
    title,
    path,
    defaultOpen,
    actions,
    children,
}: {
    title: string;
    path: string;
    defaultOpen: boolean;
    actions: React.ReactNode;
    children: React.ReactNode;
}) {
    const { errors } = useContentForm();
    const [open, setOpen] = useState(defaultOpen);
    const hasError = Object.keys(errors).some((key) => key.startsWith(path));
    const isOpen = open || hasError;

    return (
        <section
            className={cn(
                'rounded-lg border',
                hasError && 'border-destructive',
            )}
        >
            <div className="flex items-center gap-2 px-3 py-2">
                <button
                    type="button"
                    className="flex min-w-0 flex-1 items-center gap-2 rounded text-left text-sm font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    aria-expanded={isOpen}
                    onClick={() => setOpen(!isOpen)}
                >
                    <ChevronDown
                        className={cn(
                            'size-4 shrink-0 transition-transform',
                            !isOpen && '-rotate-90',
                        )}
                    />
                    <span className="truncate">{title}</span>
                </button>
                {actions}
            </div>
            {isOpen && <div className="border-t p-4">{children}</div>}
        </section>
    );
}

export function RowActions({
    isFirst,
    isLast,
    canRemove = false,
    onMove,
    onRemove,
}: {
    isFirst: boolean;
    isLast: boolean;
    canRemove?: boolean;
    onMove: (offset: -1 | 1) => void;
    onRemove?: () => void;
}) {
    const t = useT();
    const button = 'size-8 text-muted-foreground';

    return (
        <div className="flex shrink-0">
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className={button}
                aria-label={t('Move up')}
                disabled={isFirst}
                onClick={() => onMove(-1)}
            >
                <ArrowUp />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className={button}
                aria-label={t('Move down')}
                disabled={isLast}
                onClick={() => onMove(1)}
            >
                <ArrowDown />
            </Button>
            {onRemove && (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className={button}
                    aria-label={t('Delete')}
                    disabled={!canRemove}
                    onClick={onRemove}
                >
                    <Trash2 />
                </Button>
            )}
        </div>
    );
}

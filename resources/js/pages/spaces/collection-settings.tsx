import { Head, useForm } from '@inertiajs/react';
import { useRef } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import {
    CollectionInputs,
    CollectionSurface,
} from '@/components/spaces/collection-form';
import type {
    CollectionFieldDefinition,
    CollectionProps,
} from '@/components/spaces/collection-form';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit as editSpace } from '@/routes/spaces';
import { edit, update } from '@/routes/spaces/collection-settings';

const customTypes = {
    short_text: 'Short text',
    long_text: 'Long text',
    url: 'URL',
};

const fieldTypes = {
    ...customTypes,
    email: 'Email',
    image: 'Profile photo',
    social_profile: 'Social profiles',
};

type FieldSettings = {
    label: string;
    type: CollectionFieldDefinition['type'];
    mode: 'off' | 'optional' | 'required';
    is_public_displayable: boolean;
};
type SavedField = FieldSettings & {
    id: number;
    is_predefined: boolean;
    retired: boolean;
};
type DraftField = FieldSettings & {
    id?: number;
    key: string;
    is_predefined: boolean;
    retire: boolean;
};
type Settings = {
    theme: string;
    rating_enabled: boolean;
    fields: DraftField[];
};
type Props = {
    space: Pick<CollectionProps, 'title' | 'subtitle' | 'prompt'> & {
        id: number;
        rating_enabled: boolean;
    };
    theme: string;
    themes: Record<string, { label: string; tokens: CollectionProps['theme'] }>;
    fields: SavedField[];
    disclosure: string;
    maxSocialProfiles: number;
    maxLabelLength: number;
    maxCustomFields: number;
};

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-2 text-sm focus-visible:outline-2 focus-visible:outline-ring';

function settingsFrom({
    space,
    theme,
    fields,
}: Pick<Props, 'space' | 'theme' | 'fields'>): Settings {
    return {
        theme,
        rating_enabled: space.rating_enabled,
        fields: fields
            .filter((field) => !field.retired)
            .map(({ retired: _retired, ...field }) => ({
                ...field,
                key: 'saved-' + field.id,
                retire: false,
            })),
    };
}

export default function CollectionSettings(props: Props) {
    const {
        space,
        themes,
        disclosure,
        maxLabelLength,
        maxSocialProfiles,
        maxCustomFields,
    } = props;
    const form = useForm<Settings>(settingsFrom(props));
    const nextField = useRef(0);
    const { data, errors, processing, setData } = form;
    const active = data.fields.filter((field) => !field.retire);
    const retired = props.fields.filter((field) => field.retired);
    const customCount =
        retired.length +
        data.fields.filter((field) => !field.is_predefined).length;

    function changeField(
        key: string,
        changes: Partial<FieldSettings> & { retire?: boolean },
    ) {
        setData(
            'fields',
            data.fields.map((field) =>
                field.key === key ? { ...field, ...changes } : field,
            ),
        );
    }

    function moveField(field: DraftField, direction: number) {
        const neighbor = active[active.indexOf(field) + direction];
        if (neighbor) {
            setData(
                'fields',
                data.fields.map((row) =>
                    row === field ? neighbor : row === neighbor ? field : row,
                ),
            );
        }
    }

    function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.transform(({ fields, ...settings }) => ({
            ...settings,
            fields: fields.map(
                ({ id, label, type, mode, is_public_displayable, retire }) => ({
                    ...(id === undefined ? {} : { id }),
                    label,
                    type,
                    mode,
                    is_public_displayable,
                    retire,
                }),
            ),
        }));
        form.submit(update(space.id), {
            preserveScroll: true,
            onSuccess: (page) => {
                const saved = settingsFrom(page.props as unknown as Props);
                form.setDefaults(saved);
                setData(saved);
            },
        });
    }

    return (
        <div className="flex flex-col gap-6 p-4">
            <Head title="Collection settings" />
            <Heading
                title="Collection settings"
                description="Choose what respondents see and what they can share with you."
            />

            <div className="grid items-start gap-6 xl:grid-cols-2">
                <form onSubmit={save} className="min-w-0">
                    <fieldset
                        disabled={processing}
                        className="grid min-w-0 gap-5"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="collection-theme">Theme</Label>
                            <select
                                id="collection-theme"
                                className={selectClass}
                                value={data.theme}
                                onChange={(event) =>
                                    setData('theme', event.target.value)
                                }
                            >
                                {Object.entries(themes).map(([slug, theme]) => (
                                    <option key={slug} value={slug}>
                                        {theme.label}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.theme} />
                        </div>

                        <Label>
                            <Checkbox
                                checked={data.rating_enabled}
                                onCheckedChange={(checked) =>
                                    setData('rating_enabled', checked === true)
                                }
                            />
                            Require a 1–5 rating
                        </Label>
                        <InputError message={errors.rating_enabled} />

                        <div className="grid gap-3">
                            <h2 className="font-semibold">Respondent fields</h2>
                            <InputError message={errors.fields} />
                            {data.fields.map((field, index) => {
                                const position = active.indexOf(field);
                                const error = (
                                    name: keyof FieldSettings | 'id' | 'retire',
                                ) => errors[`fields.${index}.${name}`];

                                return (
                                    <fieldset
                                        key={field.key}
                                        className="grid min-w-0 gap-3 rounded-lg border p-4"
                                    >
                                        <legend className="max-w-full px-1 text-sm font-medium wrap-break-word">
                                            {field.label || 'New custom field'}
                                        </legend>
                                        {field.retire ? (
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <p className="text-sm text-muted-foreground">
                                                    Will be retired when saved.
                                                    Existing answers are kept.
                                                </p>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        changeField(field.key, {
                                                            retire: false,
                                                        })
                                                    }
                                                >
                                                    Undo
                                                </Button>
                                            </div>
                                        ) : (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={
                                                            field.key + '-label'
                                                        }
                                                    >
                                                        Label
                                                    </Label>
                                                    <Input
                                                        id={
                                                            field.key + '-label'
                                                        }
                                                        value={field.label}
                                                        maxLength={
                                                            maxLabelLength
                                                        }
                                                        required
                                                        onChange={(event) =>
                                                            changeField(
                                                                field.key,
                                                                {
                                                                    label: event
                                                                        .target
                                                                        .value,
                                                                },
                                                            )
                                                        }
                                                    />
                                                    <InputError
                                                        message={error('label')}
                                                    />
                                                </div>
                                                <div className="grid gap-3 sm:grid-cols-2">
                                                    <div className="grid gap-2">
                                                        <Label
                                                            htmlFor={
                                                                field.key +
                                                                '-type'
                                                            }
                                                        >
                                                            Type
                                                        </Label>
                                                        <select
                                                            id={
                                                                field.key +
                                                                '-type'
                                                            }
                                                            disabled={
                                                                field.is_predefined
                                                            }
                                                            className={
                                                                selectClass
                                                            }
                                                            value={field.type}
                                                            onChange={(event) =>
                                                                changeField(
                                                                    field.key,
                                                                    {
                                                                        type: event
                                                                            .target
                                                                            .value as FieldSettings['type'],
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            {!(
                                                                field.type in
                                                                customTypes
                                                            ) && (
                                                                <option
                                                                    value={
                                                                        field.type
                                                                    }
                                                                >
                                                                    {
                                                                        fieldTypes[
                                                                            field
                                                                                .type
                                                                        ]
                                                                    }
                                                                </option>
                                                            )}
                                                            {!field.is_predefined ||
                                                            field.type in
                                                                customTypes
                                                                ? Object.entries(
                                                                      customTypes,
                                                                  ).map(
                                                                      ([
                                                                          type,
                                                                          label,
                                                                      ]) => (
                                                                          <option
                                                                              key={
                                                                                  type
                                                                              }
                                                                              value={
                                                                                  type
                                                                              }
                                                                          >
                                                                              {
                                                                                  label
                                                                              }
                                                                          </option>
                                                                      ),
                                                                  )
                                                                : null}
                                                        </select>
                                                        <InputError
                                                            message={error(
                                                                'type',
                                                            )}
                                                        />
                                                    </div>
                                                    <div className="grid gap-2">
                                                        <Label
                                                            htmlFor={
                                                                field.key +
                                                                '-mode'
                                                            }
                                                        >
                                                            Collection mode
                                                        </Label>
                                                        <select
                                                            id={
                                                                field.key +
                                                                '-mode'
                                                            }
                                                            className={
                                                                selectClass
                                                            }
                                                            value={field.mode}
                                                            onChange={(event) =>
                                                                changeField(
                                                                    field.key,
                                                                    {
                                                                        mode: event
                                                                            .target
                                                                            .value as FieldSettings['mode'],
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <option value="off">
                                                                Off
                                                            </option>
                                                            <option value="optional">
                                                                Optional
                                                            </option>
                                                            <option value="required">
                                                                Required
                                                            </option>
                                                        </select>
                                                        <InputError
                                                            message={error(
                                                                'mode',
                                                            )}
                                                        />
                                                    </div>
                                                </div>
                                                {field.id === undefined ? (
                                                    <p className="text-sm text-muted-foreground">
                                                        New fields are private.
                                                        You can allow public
                                                        display after saving.
                                                    </p>
                                                ) : (
                                                    <Label>
                                                        <Checkbox
                                                            checked={
                                                                field.is_public_displayable
                                                            }
                                                            onCheckedChange={(
                                                                checked,
                                                            ) =>
                                                                changeField(
                                                                    field.key,
                                                                    {
                                                                        is_public_displayable:
                                                                            checked ===
                                                                            true,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                        Allow answers to be
                                                        shown publicly
                                                    </Label>
                                                )}
                                                <InputError
                                                    message={error(
                                                        'is_public_displayable',
                                                    )}
                                                />
                                                <div className="flex flex-wrap gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={
                                                            position === 0
                                                        }
                                                        aria-label={`Move ${field.label || 'new field'} up`}
                                                        onClick={() =>
                                                            moveField(field, -1)
                                                        }
                                                    >
                                                        Move up
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={
                                                            position ===
                                                            active.length - 1
                                                        }
                                                        aria-label={`Move ${field.label || 'new field'} down`}
                                                        onClick={() =>
                                                            moveField(field, 1)
                                                        }
                                                    >
                                                        Move down
                                                    </Button>
                                                    {!field.is_predefined && (
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                field.id ===
                                                                undefined
                                                                    ? setData(
                                                                          'fields',
                                                                          data.fields.filter(
                                                                              (
                                                                                  row,
                                                                              ) =>
                                                                                  row !==
                                                                                  field,
                                                                          ),
                                                                      )
                                                                    : changeField(
                                                                          field.key,
                                                                          {
                                                                              retire: true,
                                                                          },
                                                                      )
                                                            }
                                                        >
                                                            {field.id ===
                                                            undefined
                                                                ? 'Remove draft'
                                                                : 'Retire field'}
                                                        </Button>
                                                    )}
                                                </div>
                                            </>
                                        )}
                                        <InputError
                                            message={
                                                error('id') || error('retire')
                                            }
                                        />
                                    </fieldset>
                                );
                            })}
                            <Button
                                type="button"
                                variant="outline"
                                className="justify-self-start"
                                disabled={customCount >= maxCustomFields}
                                onClick={() =>
                                    setData('fields', [
                                        ...data.fields,
                                        {
                                            key: 'draft-' + nextField.current++,
                                            label: '',
                                            type: 'short_text',
                                            mode: 'off',
                                            is_public_displayable: false,
                                            is_predefined: false,
                                            retire: false,
                                        },
                                    ])
                                }
                            >
                                Add custom field
                            </Button>
                            {customCount >= maxCustomFields && (
                                <p className="text-sm text-muted-foreground">
                                    Custom field limit reached, including
                                    retired fields.
                                </p>
                            )}
                        </div>

                        {!!retired.length && (
                            <section className="grid gap-2">
                                <h2 className="font-semibold">
                                    Retired fields
                                </h2>
                                <ul className="grid gap-1 text-sm text-muted-foreground">
                                    {retired.map((field) => (
                                        <li key={field.id}>{field.label}</li>
                                    ))}
                                </ul>
                            </section>
                        )}
                        <Button
                            type="submit"
                            className="justify-self-start"
                            disabled={processing}
                        >
                            {processing ? 'Saving…' : 'Save settings'}
                        </Button>
                    </fieldset>
                </form>

                <section
                    className="grid min-w-0 gap-3"
                    aria-labelledby="collection-preview"
                >
                    <h2 id="collection-preview" className="font-semibold">
                        Public form preview
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Draft changes appear here before you save.
                    </p>
                    <CollectionSurface
                        {...space}
                        theme={themes[data.theme].tokens}
                        preview
                    >
                        <div className="mt-7 grid gap-5">
                            <CollectionInputs
                                disclosure={disclosure}
                                maxSocialProfiles={maxSocialProfiles}
                                ratingEnabled={data.rating_enabled}
                                fields={active
                                    .filter((field) => field.mode !== 'off')
                                    .map((field) => ({
                                        key: field.key,
                                        label:
                                            field.label || 'New custom field',
                                        type: field.type,
                                        required: field.mode === 'required',
                                    }))}
                            />
                        </div>
                    </CollectionSurface>
                </section>
            </div>
        </div>
    );
}

CollectionSettings.layout = ({ space }: Props) => ({
    breadcrumbs: [
        { title: space.title, href: editSpace(space.id) },
        { title: 'Collection settings', href: edit(space.id) },
    ],
});

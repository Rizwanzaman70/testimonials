import { Form } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { useState } from 'react';
import type { CSSProperties, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { store } from '@/routes/collection';

export type CollectionFieldDefinition = {
    key: string;
    label: string;
    type:
        | 'short_text'
        | 'long_text'
        | 'email'
        | 'url'
        | 'image'
        | 'social_profile';
    required: boolean;
};

export type CollectionProps = {
    title: string;
    subtitle: string | null;
    prompt: string | null;
    slug: string;
    theme: Record<
        | 'background'
        | 'surface'
        | 'text'
        | 'muted_text'
        | 'accent'
        | 'border'
        | 'font_family'
        | 'border_radius'
        | 'shadow',
        string
    >;
    ratingEnabled: boolean;
    fields: CollectionFieldDefinition[];
    token: string | null;
    disclosure: string;
    confirmed: boolean;
    maxSocialProfiles: number;
};

type Errors = Partial<Record<string, string>>;

const controlClass =
    'bg-(--collection-background) border-(--collection-border) focus-visible:ring-(--collection-accent) focus-visible:border-(--collection-accent) dark:bg-(--collection-background)';

function CollectionField({
    id,
    label,
    type = 'text',
    required,
    error,
    name = id,
    multiline = false,
    autoComplete,
}: {
    id: string;
    label: string;
    type?: string;
    required: boolean;
    error?: string;
    name?: string;
    multiline?: boolean;
    autoComplete?: string;
}) {
    const attributes = {
        id,
        name,
        required,
        'aria-invalid': Boolean(error),
        'aria-describedby': error ? id + '-error' : undefined,
        className: controlClass,
    };

    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor={id}>{label}</Label>
            {multiline ? (
                <Textarea {...attributes} rows={5} />
            ) : (
                <Input
                    {...attributes}
                    type={type}
                    autoComplete={autoComplete}
                    accept={
                        type === 'file'
                            ? 'image/jpeg,image/png,image/webp'
                            : undefined
                    }
                />
            )}
            {error && (
                <div id={id + '-error'}>
                    <InputError message={error} />
                </div>
            )}
        </div>
    );
}

function SocialProfiles({
    field,
    errors,
    max,
}: {
    field: CollectionFieldDefinition;
    errors: Errors;
    max: number;
}) {
    const [rows, setRows] = useState(field.required ? [0] : []);
    const [nextId, setNextId] = useState(1);

    return (
        <fieldset className="grid min-w-0 gap-3">
            <legend className="mb-2 text-sm font-medium">
                {field.label} {field.required ? '(required)' : '(optional)'}
            </legend>
            <InputError message={errors['answers.' + field.key]} />
            {rows.map((row, index) => {
                const prefix = 'answers.' + field.key + '.' + index;
                const inputName = 'answers[' + field.key + '][' + index + ']';

                return (
                    <div
                        key={row}
                        className="grid min-w-0 gap-3 rounded-md border border-(--collection-border) p-3"
                    >
                        <CollectionField
                            id={prefix + '.label'}
                            name={inputName + '[label]'}
                            label={'Profile ' + (index + 1) + ' label'}
                            required
                            error={errors[prefix + '.label']}
                        />
                        <CollectionField
                            id={prefix + '.url'}
                            name={inputName + '[url]'}
                            label={'Profile ' + (index + 1) + ' URL'}
                            type="url"
                            required
                            error={errors[prefix + '.url']}
                        />
                        {(!field.required || rows.length > 1) && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="justify-self-start"
                                onClick={() =>
                                    setRows(rows.filter((id) => id !== row))
                                }
                            >
                                Remove profile {index + 1}
                            </Button>
                        )}
                    </div>
                );
            })}
            {rows.length < max && (
                <Button
                    type="button"
                    variant="outline"
                    className="justify-self-start bg-transparent dark:bg-transparent"
                    onClick={() => {
                        setRows([...rows, nextId]);
                        setNextId(nextId + 1);
                    }}
                >
                    Add social profile
                </Button>
            )}
        </fieldset>
    );
}

export function CollectionForm({
    slug,
    token,
    disclosure,
    ratingEnabled,
    fields,
    maxSocialProfiles,
}: CollectionProps) {
    const [issuedForm] = useState({ token, disclosure });
    const [rateError, setRateError] = useState('');

    return (
        <Form
            action={store(slug)}
            className="mt-7 grid gap-5"
            onStart={() => setRateError('')}
            onHttpException={(response) => {
                if (response.status === 429) {
                    const retry = Number(response.headers['retry-after']);
                    const minutes = Math.max(1, Math.ceil(retry / 60));
                    setRateError(
                        Number.isFinite(minutes)
                            ? 'Too many submissions. Try again in about ' +
                                  minutes +
                                  (minutes === 1 ? ' minute.' : ' minutes.')
                            : 'Too many submissions. Please wait before trying again.',
                    );
                    return false;
                }
            }}
        >
            {({ errors, processing }) => (
                <>
                    <input
                        type="hidden"
                        name="token"
                        value={issuedForm.token ?? ''}
                    />
                    <div hidden aria-hidden="true">
                        <label htmlFor="company_website">
                            Leave this field empty
                        </label>
                        <input
                            id="company_website"
                            name="company_website"
                            tabIndex={-1}
                            autoComplete="off"
                        />
                    </div>

                    {(rateError || Object.keys(errors).length > 0) && (
                        <div
                            role="alert"
                            className="grid gap-1 rounded-md border border-(--collection-border) p-3 text-sm"
                        >
                            <p>
                                {rateError ||
                                    errors.submission ||
                                    errors.token ||
                                    errors.answers ||
                                    'Check the fields below and try again.'}
                            </p>
                        </div>
                    )}

                    <CollectionInputs
                        disclosure={issuedForm.disclosure}
                        ratingEnabled={ratingEnabled}
                        fields={fields}
                        maxSocialProfiles={maxSocialProfiles}
                        errors={errors}
                    />

                    <Button
                        type="submit"
                        disabled={processing}
                        className="min-h-11 w-full bg-(--collection-accent) text-(--collection-background) hover:bg-(--collection-accent)/90 focus-visible:ring-(--collection-accent) sm:w-fit"
                    >
                        {processing ? 'Submitting…' : 'Submit testimonial'}
                    </Button>
                </>
            )}
        </Form>
    );
}

export function CollectionInputs({
    disclosure,
    ratingEnabled,
    fields,
    maxSocialProfiles,
    errors = {},
}: Pick<
    CollectionProps,
    'disclosure' | 'ratingEnabled' | 'fields' | 'maxSocialProfiles'
> & { errors?: Errors }) {
    return (
        <>
            <CollectionField
                id="name"
                label="Name"
                autoComplete="name"
                required
                error={errors.name}
            />
            <CollectionField
                id="email"
                label="Email"
                type="email"
                autoComplete="email"
                required
                error={errors.email}
            />
            <CollectionField
                id="text"
                label="Testimonial"
                multiline
                required
                error={errors.text}
            />

            {ratingEnabled && (
                <div className="grid gap-2">
                    <Label htmlFor="rating">Rating</Label>
                    <select
                        id="rating"
                        name="rating"
                        required
                        defaultValue=""
                        aria-invalid={Boolean(errors.rating)}
                        aria-describedby={
                            errors.rating ? 'rating-error' : undefined
                        }
                        className={
                            controlClass +
                            ' min-h-10 rounded-md border px-3 text-sm focus-visible:ring-[3px]'
                        }
                    >
                        <option value="" disabled>
                            Choose a rating
                        </option>
                        <option value="1">1 out of 5</option>
                        <option value="2">2 out of 5</option>
                        <option value="3">3 out of 5</option>
                        <option value="4">4 out of 5</option>
                        <option value="5">5 out of 5</option>
                    </select>
                    {errors.rating && (
                        <div id="rating-error">
                            <InputError message={errors.rating} />
                        </div>
                    )}
                </div>
            )}

            {fields.map((field) =>
                field.type === 'social_profile' ? (
                    <SocialProfiles
                        key={field.key + '-' + field.required}
                        field={field}
                        errors={errors}
                        max={maxSocialProfiles}
                    />
                ) : (
                    <CollectionField
                        key={field.key}
                        id={'answer-' + field.key}
                        name={'answers[' + field.key + ']'}
                        label={
                            field.label +
                            (field.required ? ' (required)' : ' (optional)')
                        }
                        type={
                            field.type === 'image'
                                ? 'file'
                                : field.type === 'email' || field.type === 'url'
                                  ? field.type
                                  : 'text'
                        }
                        multiline={field.type === 'long_text'}
                        required={field.required}
                        error={errors['answers.' + field.key]}
                    />
                ),
            )}

            <div className="grid gap-2">
                <label className="flex items-start gap-3 text-sm leading-relaxed">
                    <input
                        type="checkbox"
                        name="consent"
                        value="1"
                        className="mt-0.5 size-4 shrink-0 accent-(--collection-accent) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--collection-accent)"
                    />
                    <span>{disclosure} (optional)</span>
                </label>
                <InputError message={errors.consent} />
            </div>
        </>
    );
}

export function CollectionSurface({
    title,
    subtitle,
    prompt,
    theme,
    confirmed = false,
    preview = false,
    children,
}: Pick<CollectionProps, 'title' | 'subtitle' | 'prompt' | 'theme'> & {
    confirmed?: boolean;
    preview?: boolean;
    children: ReactNode;
}) {
    const style = {
        '--collection-background': theme.background,
        '--collection-border': theme.border,
        '--collection-accent': theme.accent,
        backgroundColor: theme.background,
        color: theme.text,
        fontFamily: theme.font_family,
        colorScheme: theme.background === '#0f172a' ? 'dark' : 'light',
    } as CSSProperties;

    return (
        <div
            style={style}
            className={
                preview
                    ? 'rounded-lg px-3 py-4'
                    : 'min-h-dvh px-4 py-8 sm:px-6 sm:py-14'
            }
        >
            <section
                className="mx-auto w-full max-w-xl border p-5 wrap-break-word sm:p-8"
                style={{
                    backgroundColor: theme.surface,
                    borderColor: theme.border,
                    borderRadius: theme.border_radius,
                    boxShadow: theme.shadow,
                }}
            >
                {confirmed ? (
                    <div role="status" className="grid gap-3">
                        <CheckCircle2
                            aria-hidden="true"
                            className="size-8 text-(--collection-accent)"
                        />
                        <h1 className="text-2xl font-semibold">
                            Thank you for your testimonial
                        </h1>
                        <p style={{ color: theme.muted_text }}>
                            Your submission has been received.
                        </p>
                    </div>
                ) : (
                    <>
                        <h1 className="text-2xl font-semibold sm:text-3xl">
                            {title}
                        </h1>
                        {subtitle && (
                            <p
                                className="mt-2"
                                style={{ color: theme.muted_text }}
                            >
                                {subtitle}
                            </p>
                        )}
                        {prompt && (
                            <p className="mt-4 whitespace-pre-wrap">{prompt}</p>
                        )}
                        {children}
                    </>
                )}
            </section>
        </div>
    );
}

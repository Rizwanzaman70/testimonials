import { Form } from '@inertiajs/react';
import type { FormComponentProps } from '@inertiajs/core';
import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { SpaceFormValues } from '@/types/spaces';

type SpaceFormProps = FormComponentProps<SpaceFormValues> &
    Omit<
        ComponentProps<'form'>,
        keyof FormComponentProps<SpaceFormValues> | 'children' | 'ref'
    > & {
        submitLabel: string;
        /** The values the form starts with — empty on create, the space's own on edit. */
        defaults?: Partial<SpaceFormValues>;
    };

export default function SpaceForm({
    submitLabel,
    defaults = {},
    ...formProps
}: SpaceFormProps) {
    return (
        <Form
            {...formProps}
            className="space-y-6"
            options={{ preserveScroll: true }}
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="title">Name</Label>

                        <Input
                            id="title"
                            name="title"
                            required
                            maxLength={160}
                            defaultValue={defaults.title ?? ''}
                            placeholder="Customer testimonials"
                        />

                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="subtitle">Subtitle</Label>

                        <Input
                            id="subtitle"
                            name="subtitle"
                            maxLength={255}
                            defaultValue={defaults.subtitle ?? ''}
                            placeholder="A short line under the name"
                        />

                        <InputError message={errors.subtitle} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="prompt">Prompt</Label>

                        <Textarea
                            id="prompt"
                            name="prompt"
                            maxLength={500}
                            defaultValue={defaults.prompt ?? ''}
                            placeholder="What would you like your customers to say?"
                        />

                        <InputError message={errors.prompt} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="slug">Public address</Label>

                        <Input
                            id="slug"
                            name="slug"
                            maxLength={120}
                            defaultValue={defaults.slug ?? ''}
                            placeholder="leave-blank-to-generate"
                            className="font-mono text-xs"
                        />

                        <p className="text-xs text-muted-foreground">
                            Lowercase letters, digits and hyphens. Leave blank
                            and one will be derived from the name.
                        </p>

                        <InputError message={errors.slug} />
                    </div>

                    <div className="flex items-center gap-4">
                        <Button type="submit" disabled={processing}>
                            {submitLabel}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

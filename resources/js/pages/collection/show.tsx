import { Head } from '@inertiajs/react';
import {
    CollectionForm,
    CollectionSurface,
} from '@/components/spaces/collection-form';
import type { CollectionProps } from '@/components/spaces/collection-form';

export default function CollectionShow(props: CollectionProps) {
    return (
        <main>
            <Head
                title={props.confirmed ? 'Testimonial received' : props.title}
            />
            <CollectionSurface {...props}>
                <CollectionForm key={props.slug} {...props} />
            </CollectionSurface>
        </main>
    );
}

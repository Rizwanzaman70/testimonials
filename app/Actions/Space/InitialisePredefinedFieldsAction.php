<?php

namespace App\Actions\Space;

use App\Models\Space;
use App\Models\SpaceField;
use App\Support\PredefinedFields;

class InitialisePredefinedFieldsAction
{
    /**
     * Create the six predefined respondent field definitions for a space.
     *
     * The definitions come from the shared production catalogue, so that a
     * space is created with exactly the fields the data model specifies and
     * exactly the fields the tests assert against.
     *
     * No definition is created for the mandatory testimonial core — the name,
     * the email address and the testimonial text are typed columns on the
     * testimonial record, not variable fields.
     */
    public function execute(Space $space): void
    {
        foreach (PredefinedFields::DEFINITIONS as $index => $definition) {
            SpaceField::query()->create([
                'space_id' => $space->getKey(),
                ...PredefinedFields::attributes($definition['key'], $index),
            ]);
        }
    }
}

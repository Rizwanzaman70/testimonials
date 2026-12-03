<?php

namespace App\Support;

use App\Enums\FieldLifecycle;
use App\Enums\FieldMode;
use App\Enums\FieldType;

/**
 * The canonical catalogue of the six predefined respondent field definitions.
 *
 * These definitions live in application code rather than in a test factory,
 * because `Database\Factories` is autoloaded only in development and the
 * space creation path needs them in production too. The test factory and the
 * creation action both read this catalogue, so the definition a space is
 * created with and the definition the tests assert against cannot drift.
 *
 * The key and the type of a predefined field are fixed by the data model; only
 * the label and the collection mode are the owner's to configure.
 */
final class PredefinedFields
{
    /**
     * The predefined field definitions, in their documented default modes.
     *
     * @var list<array{key: string, label: string, type: FieldType, mode: FieldMode}>
     */
    public const DEFINITIONS = [
        ['key' => 'company', 'label' => 'Company', 'type' => FieldType::ShortText, 'mode' => FieldMode::Off],
        ['key' => 'avatar', 'label' => 'Profile photo', 'type' => FieldType::Image, 'mode' => FieldMode::Off],
        ['key' => 'website', 'label' => 'Website', 'type' => FieldType::Url, 'mode' => FieldMode::Off],
        ['key' => 'linkedin', 'label' => 'LinkedIn', 'type' => FieldType::Url, 'mode' => FieldMode::Off],
        ['key' => 'twitter', 'label' => 'X / Twitter', 'type' => FieldType::Url, 'mode' => FieldMode::Off],
        ['key' => 'other_social', 'label' => 'Other social profiles', 'type' => FieldType::SocialProfile, 'mode' => FieldMode::Off],
    ];

    /**
     * The stable keys of the predefined fields.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_column(self::DEFINITIONS, 'key');
    }

    /**
     * The attributes a predefined field definition is created with.
     *
     * A predefined field starts with collection turned off, is eligible for
     * public display, and is active.
     *
     * @return array{field_key: string, label: string, field_type: FieldType, mode: FieldMode, is_predefined: bool, is_public_displayable: bool, lifecycle: FieldLifecycle}
     */
    public static function attributes(string $key, int $displayOrder): array
    {
        $definition = self::definition($key);

        return [
            'field_key' => $definition['key'],
            'label' => $definition['label'],
            'field_type' => $definition['type'],
            'mode' => $definition['mode'],
            'is_predefined' => true,
            'is_public_displayable' => true,
            'lifecycle' => FieldLifecycle::Active,
            'display_order' => $displayOrder,
        ];
    }

    /**
     * The definition holding the given key.
     *
     * @return array{key: string, label: string, type: FieldType, mode: FieldMode}
     */
    public static function definition(string $key): array
    {
        foreach (self::DEFINITIONS as $definition) {
            if ($definition['key'] === $key) {
                return $definition;
            }
        }

        throw new \InvalidArgumentException("Unknown predefined field [{$key}].");
    }
}

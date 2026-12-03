<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Themes
    |--------------------------------------------------------------------------
    |
    | Theme labels and design tokens are defined centrally here. Only the theme
    | slug is stored on a space (`spaces.theme`); the token set is resolved at
    | render time. Theme slugs already in use are never renamed or removed
    | without a migration strategy.
    |
    */

    'themes' => [

        'minimal' => [
            'label' => 'Minimal',
            'tokens' => [
                'background' => '#ffffff',
                'surface' => '#f8fafc',
                'text' => '#0f172a',
                'muted_text' => '#64748b',
                'accent' => '#2563eb',
                'border' => '#e2e8f0',
                'font_family' => 'ui-sans-serif, system-ui, sans-serif',
                'border_radius' => '0.5rem',
                'shadow' => '0 1px 2px 0 rgb(15 23 42 / 0.05)',
            ],
        ],

        'bold' => [
            'label' => 'Bold',
            'tokens' => [
                'background' => '#0f172a',
                'surface' => '#1e293b',
                'text' => '#f8fafc',
                'muted_text' => '#94a3b8',
                'accent' => '#f97316',
                'border' => '#334155',
                'font_family' => 'ui-sans-serif, system-ui, sans-serif',
                'border_radius' => '1rem',
                'shadow' => '0 10px 15px -3px rgb(15 23 42 / 0.20)',
            ],
        ],

        'classic' => [
            'label' => 'Classic',
            'tokens' => [
                'background' => '#faf7f0',
                'surface' => '#ffffff',
                'text' => '#1c1917',
                'muted_text' => '#78716c',
                'accent' => '#92400e',
                'border' => '#e7e5e4',
                'font_family' => 'ui-serif, Georgia, serif',
                'border_radius' => '0.25rem',
                'shadow' => '0 1px 3px 0 rgb(28 25 23 / 0.10)',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Respondent Field Limits
    |--------------------------------------------------------------------------
    |
    | Centrally configurable limits for owner-defined respondent fields. These
    | are enforced on write by the field-management capability.
    |
    */

    'fields' => [
        'max_custom_fields_per_space' => 10,
        'max_label_length' => 60,
        'max_answer_length' => 2000,
        'max_short_answer_length' => 255,
        'max_predefined_fields' => 6,
    ],

    'collection' => [
        'avatar_max_kilobytes' => 2048,
        'avatar_max_dimension' => 2048,
        'max_social_profiles' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plan Catalogue
    |--------------------------------------------------------------------------
    |
    | The seeded tier catalogue and the quota limits each tier carries. Pricing
    | is expressed in the smallest currency unit of the stated currency.
    |
    */

    'plans' => [

        'free' => [
            'name' => 'Free',
            'slug' => 'free',
            'price_amount' => 0,
            'currency' => 'usd',
            'billing_interval' => 'month',
            'max_spaces' => 3,
            'max_testimonials_per_space' => 100,
            'stripe_price_id' => null,
        ],

        'pro' => [
            'name' => 'Pro',
            'slug' => 'pro',
            'price_amount' => (int) env('STRIPE_PRO_PRICE_AMOUNT', 999),
            'currency' => env('STRIPE_PRO_CURRENCY', 'usd'),
            'billing_interval' => 'month',
            'max_spaces' => 25,
            'max_testimonials_per_space' => 1000,
            'stripe_price_id' => env('STRIPE_PRO_PRICE_ID'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Retention Windows
    |--------------------------------------------------------------------------
    |
    | The recovery period for soft-deleted records, and the retention window
    | applied to processed webhook payloads.
    |
    */

    'retention' => [
        'recovery_days' => 30,
        'webhook_payload_days' => 30,
        'webhook_claim_age_minutes' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics
    |--------------------------------------------------------------------------
    |
    | Date range presets and the granularity thresholds that decide whether a
    | range is bucketed daily, weekly or monthly. Ranges are calculated in the
    | account owner's timezone and converted to UTC for filtering.
    |
    */

    'analytics' => [
        'presets' => [
            'last_7_days',
            'last_30_days',
            'last_90_days',
            'last_12_months',
            'all_time',
            'custom',
        ],
        'default_preset' => 'last_30_days',
        'granularity' => [
            'daily_max_days' => 31,
            'weekly_max_days' => 365,
        ],
        'week_starts_on' => 'monday',
    ],

    /*
    |--------------------------------------------------------------------------
    | Submission Rate Limits
    |--------------------------------------------------------------------------
    |
    | Two independent submission rate limiters, enforced against the shared
    | cache store. Identifiers are keyed HMAC-SHA256 hashes rather than
    | plaintext addresses.
    |
    */

    'rate_limits' => [
        'per_ip_per_hour' => 10,
        'per_ip_email_per_hour' => 3,
        'submission_token_ttl_minutes' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Disclosure Wording
    |--------------------------------------------------------------------------
    |
    | Versioned public-display disclosure wording. Historical versions are
    | never removed or edited; a new wording creates a new version key so that
    | every historic testimonial remains reproducible exactly.
    |
    */

    'disclosure' => [
        'current_version' => '2026-11',
        'versions' => [
            '2026-11' => 'I give permission for this testimonial to be displayed publicly and shared on social media.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe
    |--------------------------------------------------------------------------
    |
    | The Stripe Price identifier for the paid tier and the expected currency,
    | amount and billing interval the configured Price is validated against
    | before Checkout is enabled.
    |
    */

    'stripe' => [
        'enabled' => (bool) env('STRIPE_BILLING_ENABLED', false),
        'pro_price_id' => env('STRIPE_PRO_PRICE_ID'),
        'expected' => [
            'currency' => env('STRIPE_PRO_CURRENCY', 'usd'),
            'price_amount' => (int) env('STRIPE_PRO_PRICE_AMOUNT', 999),
            'billing_interval' => 'month',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Embed Presets
    |--------------------------------------------------------------------------
    |
    | Controlled preset sets for embed spacing and card styling, and the
    | permitted non-field display toggles.
    |
    | `item_limit` bounds how many testimonials an embed renders at most. The
    | default is the value written to a new embed, and the minimum and maximum
    | are the bounds the database enforces.
    |
    */

    'embeds' => [
        'spacing_presets' => ['compact', 'comfortable', 'spacious'],
        'card_styles' => ['flat', 'elevated', 'outlined'],
        'display_options' => ['show_rating'],
        'item_limit' => [
            'default' => 12,
            'min' => 1,
            'max' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Reserved Space Slugs
    |--------------------------------------------------------------------------
    |
    | Slugs that may not be used by a Space because the application already
    | serves them, or reserves them for its own route namespaces. This is the
    | single source of truth for the reserved list; the validation rule reads
    | it from here.
    |
    */

    'reserved_slugs' => [
        // Served by the application itself.
        's',
        'api',
        'admin',
        'login',
        'register',
        'dashboard',
        'billing',
        'embed',
        'assets',
        'up',
        'w',
        'widget',
    ],

    /*
    |--------------------------------------------------------------------------
    | Reserved Field Keys
    |--------------------------------------------------------------------------
    |
    | Field keys that a custom field may not claim. The six predefined keys
    | are reserved because they belong to the predefined fields, and the
    | testimonial core column names are reserved because an answer row is
    | looked up by field key and a collision would make the two
    | indistinguishable.
    |
    */

    'reserved_field_keys' => [
        // The six predefined respondent fields.
        'company',
        'avatar',
        'website',
        'linkedin',
        'twitter',
        'other_social',
        // The mandatory testimonial core, held as typed columns.
        'name',
        'email',
        'email_normalized',
        'text',
        'rating',
        // The internal and moderation columns of the testimonial record.
        'id',
        'space_id',
        'consented_at',
        'consent_text_version',
        'consent_withdrawn_at',
        'is_favourite',
        'is_wall_of_love',
        'is_hidden',
        'created_at',
        'updated_at',
        'deleted_at',
    ],

];

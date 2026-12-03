# Entity relationship diagram

Product and billing tables, including the additions made during implementation. Framework authentication, session, cache and job infrastructure tables are omitted for clarity.

```mermaid
erDiagram
    USERS ||--o{ SPACES : owns
    USERS ||--o{ SUBSCRIPTIONS : has
    PLANS o|--o{ SUBSCRIPTIONS : defines
    PLANS ||--o{ PLAN_STRIPE_PRICES : maps
    SUBSCRIPTIONS ||--o{ SUBSCRIPTION_ITEMS : contains
    SPACES ||--o{ TESTIMONIALS : collects
    SPACES ||--o{ SPACE_FIELDS : configures
    SPACES ||--o{ EMBEDS : contains
    TESTIMONIALS ||--o{ TESTIMONIAL_VALUES : stores
    SPACE_FIELDS ||--o{ TESTIMONIAL_VALUES : defines
    SPACES ||--o{ TESTIMONIAL_VALUES : scopes
    EMBEDS ||--o{ EMBED_FIELD_VISIBILITY : configures
    SPACE_FIELDS ||--o{ EMBED_FIELD_VISIBILITY : defines
    SPACES ||--o{ EMBED_FIELD_VISIBILITY : scopes

    USERS {
        bigint id PK
        string email UK
        string timezone
        string stripe_id
    }
    SPACES {
        bigint id PK
        bigint user_id FK
        string slug UK
        string public_id UK
        string deleted_slug
        string status
        timestamp deleted_at
    }
    TESTIMONIALS {
        bigint id PK
        bigint space_id FK
        string email_normalized
        timestamp consented_at
        string consent_text_version
        timestamp consent_withdrawn_at
        boolean is_wall_of_love
        boolean is_hidden
        boolean is_favourite
        timestamp deleted_at
    }
    SPACE_FIELDS {
        bigint id PK
        bigint space_id FK
        string field_key
        string field_type
        string mode
        string lifecycle
        boolean is_public_displayable
        boolean show_on_wall
    }
    TESTIMONIAL_VALUES {
        bigint id PK
        bigint testimonial_id FK
        bigint space_field_id FK
        bigint space_id FK
        text value
    }
    EMBEDS {
        bigint id PK
        bigint space_id FK
        string public_id UK
        string layout
        json display_options
    }
    EMBED_FIELD_VISIBILITY {
        bigint id PK
        bigint embed_id FK
        bigint space_field_id FK
        bigint space_id FK
        boolean visible
    }
    PLANS {
        bigint id PK
        string slug UK
        int max_spaces
        int max_testimonials_per_space
        int price_amount
        string currency
    }
    PLAN_STRIPE_PRICES {
        bigint id PK
        bigint plan_id FK
        string stripe_price_id UK
    }
    SUBSCRIPTIONS {
        bigint id PK
        bigint user_id FK
        bigint plan_id FK
        string stripe_id UK
        string stripe_status
        timestamp current_period_end
        timestamp ends_at
    }
    SUBSCRIPTION_ITEMS {
        bigint id PK
        bigint subscription_id FK
        string stripe_id UK
        string stripe_price
    }
    WEBHOOK_EVENTS {
        bigint id PK
        string stripe_event_id UK
        string type
        json payload
        string status
        int attempts
        timestamp processed_at
    }
    ASSET_CLEANUP_TASKS {
        bigint id PK
        string path
        int attempts
        timestamp next_attempt_at
        timestamp completed_at
        string last_error
    }
```

## Implementation notes

- This is a logical overview rather than a complete physical column listing. See [Data model](data-model.md) and database migrations for precise column types and constraints.
- The independent webhook ledger and asset cleanup tasks intentionally have no foreign key to the records they track; they survive the associated relational operation.
- Composite foreign keys on answers and embed visibility enforce same-Space integrity. A field with historical answers cannot be hard-deleted on its own.
- Permanent Space purge removes its testimonials (including soft-deleted ones) first, then the parent Space. Durable managed-image cleanup tasks are recorded in the same transaction.
- Public fields require global eligibility plus per-surface selection. Wall of Love field selection is stored in `space_fields.show_on_wall`; widgets use the visibility table.
- Subscription entitlement is derived from verified local subscription state and historical Stripe Price mappings. No stored paid-user boolean.
- The current application stores managed avatar PNGs on its private local disk. External storage and live Stripe deployment need separate configuration and verification.

# Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ SPACES : owns
    USERS ||--o{ SUBSCRIPTIONS : has
    PLANS o|--o{ SUBSCRIPTIONS : defines
    PLANS ||--o{ PLAN_STRIPE_PRICES : maps

    SPACES ||--o{ TESTIMONIALS : collects
    SPACES ||--o{ SPACE_FIELDS : configures
    SPACES ||--o{ EMBEDS : contains

    TESTIMONIALS ||--o{ TESTIMONIAL_VALUES : stores
    SPACE_FIELDS ||--o{ TESTIMONIAL_VALUES : defines
    SPACES ||--o{ TESTIMONIAL_VALUES : scopes

    EMBEDS ||--o{ EMBED_FIELD_VISIBILITY : configures
    SPACE_FIELDS ||--o{ EMBED_FIELD_VISIBILITY : defines
    SPACES ||--o{ EMBED_FIELD_VISIBILITY : scopes

    WEBHOOK_EVENTS {
        bigint id PK
        string stripe_event_id UK
        string status
    }

    CACHE {
        string key PK
        text value
        integer expiration
    }
```

## Notes

- See [Data Model](data-model.md) for complete table definitions.
- Testimonial submissions remain private by default.
- Billing and embed tables exist, but their application functionality is not implemented.
- Composite foreign keys enforce tenant isolation.

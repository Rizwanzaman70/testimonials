Product Requirements Document (PRD)
Product: Minimal Testimonial Collection SaaS
Status: Ready for implementation  
Version: 1.0  
Date: 2026-12-01

1. Product Overview
   Build a minimal, multi-tenant SaaS that lets businesses create public testimonial collection pages, collect testimonials without requiring submitters to register, manage submissions, and embed selected testimonials on external websites.
   The product uses a freemium model with one free tier and one paid tier. Prioritise a simple, responsive user experience and a reliable end-to-end collection flow.
2. Goals and Non-Goals
   Goals
   Let users sign up, create and manage testimonial spaces.
   Give every space a shareable public collection URL.
   Collect testimonials and optional submitter details from unauthenticated visitors.
   Provide an inbox, basic analytics, favourites, moderation and Wall of Love selection.
   Let owners create and preview embeddable testimonial widgets.
   Enforce plan limits and manage paid subscriptions through Stripe.
   Non-Goals (MVP)
   Native mobile applications.
   Video/audio testimonial recording.
   Custom domains, team accounts, advanced roles or approval workflows.
   Multiple paid tiers, coupons, annual billing or invoices beyond Stripe's standard facilities.
   AI-generated summaries, sentiment analysis or automated marketing.
   Public discovery marketplace of spaces.
3. Users and Roles
   Space owner (authenticated): creates spaces, configures collection pages, views and manages testimonials, configures embeds and billing.
   Testimonial submitter (public/unauthenticated): submits a testimonial through a space's public page.
   Platform administrator: operational access for support and abuse handling; an admin console is not required for MVP.
   All owner data must be isolated by account. A user must never access another user's spaces, testimonials, embeds or billing data.
4. Core User Journeys
   User registers or signs in and lands on their dashboard.
   User creates a space, configures its copy, fields, rating option and theme, then saves it.
   The app shows a success state with the public URL and copy/share action.
   A customer opens the URL, completes the configured form and submits without logging in.
   The owner sees the new submission in the space inbox and dashboard statistics.
   The owner can favourite, select for Wall of Love, edit, hide or delete a submission.
   The owner configures an embed, previews it and copies the generated code.
   The owner views plan usage and upgrades through Stripe Checkout.
5. Functional Requirements
   5.1 Authentication and Account
   Support email/password registration, login, logout and password reset.
   Protect all dashboard routes and APIs.
   Store account identity and timestamps.
   Public testimonial submission must not require an account.
   Add basic abuse protection to public forms (rate limiting and a CAPTCHA/honeypot strategy).
   5.2 Dashboard
   Display account-level summary cards:
   Total testimonials collected across all spaces.
   Total unique submitters (use normalized email as the MVP uniqueness key).
   Number of active spaces.
   Current plan and usage against limits.
   Include a time-series chart of testimonials collected:
   Default range: last 30 days.
   Date range presets and custom date range.
   Granularity: daily, weekly or monthly, appropriate to selected range.
   Respect the account's timezone; default to UTC if not available.
   Show a free-plan upgrade banner with a clear link to Billing. Do not show it to paid users.
   5.3 Spaces
   List, create, edit and delete spaces.
   Each space has: title, subtitle, testimonial prompt/request, public slug, theme, rating-enabled setting, configured fields, status and timestamps.
   Generate a unique, non-guessable or collision-checked public slug. Allow the owner to copy the public URL.
   Provide a creation success page with the public link and copy action.
   Deleting a space must require confirmation and explain that its testimonials and embeds will also be deleted.
   Space status: active or archived. Archived spaces reject new submissions but retain existing data.
   Enforce plan space limits when creating spaces.
   5.4 Collection Form Configuration
   Required by default:
   Name (required).
   Email address (required and validated).
   Optional predefined fields that owners can enable:
   Company name.
   Profile photo/avatar upload.
   Website URL.
   LinkedIn URL.
   X/Twitter URL.
   Other social profile URL (label + URL).
   For every enabled optional field, the owner can set required or optional. Name and email remain required in the MVP.
   The owner can also:
   Enable or disable rating collection.
   Select a predefined page theme (at least 3 visually distinct themes).
   Preview the public form before publishing.
   Validation:
   Testimonial text is always required.
   Rating, when enabled, is required and uses a 1–5 scale.
   Validate email and URL formats.
   Enforce reasonable text and upload size/type limits.
   Public form must display the space title, subtitle, prompt, configured fields and consent control.
   5.5 Public Testimonial Submission
   Public route resolves a space by its slug.
   Show only active spaces.
   Allow submission without registration or login.
   Capture testimonial text, submitter name/email, configured optional fields, rating (if enabled), consent and submission timestamp.
   Include a clearly worded, unchecked-by-default consent checkbox: “I give permission for this testimonial to be shared on social media.” Consent must be stored separately from general submission acceptance.
   Do not imply that consent is required to submit; it is optional.
   On success, show a humorous confirmation message. A GIF/meme is optional and must not block the core flow.
   Prevent duplicate accidental submissions and provide clear validation/error states.
   Enforce per-space testimonial limits. When the limit is reached, show a friendly unavailable message and do not accept more submissions.
   5.6 Testimonial Inbox and Management
   Provide an inbox per space, with newest submissions first by default.
   Each row/card shows submitter name, email, testimonial text, rating (if enabled), submission date and visibility/favourite/Wall of Love states.
   Support search by name/email/text and basic filters (all, visible, hidden, favourites, Wall of Love).
   Actions:
   Favourite/unfavourite: favourited testimonials appear before non-favourites in the space's public display/embed; preserve selected sort order within each group.
   Wall of Love toggle: include/exclude the testimonial from the Wall of Love collection.
   Hide/show: hidden testimonials are excluded from all public pages and embeds but remain in the owner's inbox.
   Edit: owner can edit testimonial text and displayed submitter details; retain an updated timestamp and do not alter the original consent record.
   Delete: permanent deletion after confirmation.
   All actions must be available from the inbox.
   Add pagination or incremental loading for larger inboxes.
   5.7 Wall of Love
   Provide a dedicated owner-facing view of testimonials marked for Wall of Love.
   Only visible testimonials marked for Wall of Love may appear publicly.
   Provide a public Wall of Love page per space, or a clearly defined shareable URL, using the selected theme.
   If public Wall of Love pages are deferred, preserve the selection flag and make it available to embeds. For MVP, implement the public page.
   5.8 Embeds
   Dedicated embed management page for each space.
   Let owners create and save embed configurations.
   Layout options: masonry and carousel.
   Customisation controls:
   Light/dark mode.
   Background colour.
   Animation on/off (respect reduced-motion preferences).
   Optional display of rating, name, company and profile photo.
   Basic spacing and card style presets.
   Show a live preview that updates as settings change.
   Generate copyable embed code using a JavaScript loader and iframe-based rendering. The iframe should load a hosted widget URL and receive validated configuration parameters.
   Public embed output includes visible testimonials only; favourite items appear first.
   Do not expose private email addresses in public embeds.
   Provide a responsive widget that works on common desktop and mobile widths.
   Validate and sanitize all embed configuration values; never allow arbitrary script injection.
   Embed should continue to work without the owner being logged in.
   5.9 Billing and Plans
   Implement these initial plans:
   Feature Free Paid
   Price 0 999 per month*
   Spaces 3 25
   Testimonials per space 100 1,000

- Pricing assumption to confirm: use BDT 999/month for the initial Bangladesh launch, but keep currency, amount and billing interval configurable. Do not hard-code price values in UI or business logic.
  Billing page shows plan comparison, current plan, subscription status and usage.
  Upgrade action starts a Stripe Checkout Session for the paid monthly plan.
  On successful return, show a confirmation state, but treat the Stripe webhook—not the redirect—as the source of truth.
  Implement and verify Stripe webhooks for at least checkout completion, subscription creation/update/deletion and invoice payment failure/success as applicable.
  Verify webhook signatures and make webhook processing idempotent.
  Persist Stripe customer ID, subscription ID, price/plan, status and period dates.
  Handle cancelled, past-due and incomplete states clearly. Define paid access based on a valid active/trialing subscription; remove paid entitlements when the subscription is no longer entitled.
  Provide a manage/cancel subscription path using Stripe Customer Portal if enabled.
  Never store card numbers or CVC data in the application.
  Enforce plan limits on the server, not only in the UI. Existing data must not be deleted if a subscription downgrades; block new creations/submissions above the new limit and explain the restriction.

6. Key Business Rules
   A free account can own at most 3 spaces; each space can collect at most 100 testimonials.
   A paid account can own at most 25 spaces; each space can collect at most 1,000 testimonials.
   Count accepted submissions toward the limit, including subsequently hidden testimonials. Deleted testimonials may release capacity; document this behaviour in the UI.
   A submission is public only if it is not hidden. Consent to social sharing is a separate flag and does not automatically publish a testimonial.
   Only the owner can access private submitter email addresses and management functions.
   Favourites affect ordering, not visibility.
   Wall of Love selection is independent of favourite status.
   All limits and pricing must be centrally configurable.
7. Suggested Data Model
   Use relational storage. Suggested entities and key fields:
   User: id, name, email, password/auth provider fields, timezone, created_at.
   Plan: id, name, price, currency, billing_interval, max_spaces, max_testimonials_per_space.
   Subscription: id, user_id, plan_id, Stripe customer/subscription/price IDs, status, current_period_start/end.
   Space: id, user_id, title, subtitle, prompt, slug, theme, rating_enabled, status, created_at, updated_at.
   SpaceField: id, space_id, field_key, label, enabled, required, display_order.
   Testimonial: id, space_id, name, email, company, avatar_url, website_url, social_urls (or normalized related records), text, rating, social_consent, is_favourite, is_wall_of_love, is_hidden, created_at, updated_at.
   Embed: id, space_id, name, layout, theme_mode, background_colour, animation_enabled, display_options (JSON), created_at, updated_at.
   WebhookEvent: Stripe event ID, event type, processed status, received_at.
   Add foreign keys, indexes and uniqueness constraints (including unique space slug). Use soft deletion only where appropriate; permanent testimonial deletion should remove the record and associated uploaded assets.
8. UX and Design Requirements
   Minimal, clean SaaS interface with clear navigation: Dashboard, Spaces, Inbox, Wall of Love, Embeds, Billing, Account.
   Responsive desktop-first dashboard and mobile-friendly public collection form.
   Consistent empty, loading, success, validation and error states.
   Accessible labels, keyboard navigation, adequate contrast and focus states.
   Confirmation dialogs for destructive actions.
   Use a small set of reusable components and design tokens.
9. Technical and Security Requirements
   If starting from an empty repository, a suitable default stack is:
   Next.js + TypeScript for application and public routes.
   PostgreSQL with Prisma (or an equivalent typed ORM).
   Auth.js or a similarly maintained authentication solution.
   Stripe Checkout, Customer Portal and signed webhooks.
   Object storage for profile photos (with file type/size validation).
   A charting library for dashboard analytics.
   If the repository already has an established stack, inspect it first and follow its conventions rather than replacing it without reason.
   Additional requirements:
   Server-side authorization and ownership checks on every protected operation.
   Validate all inputs on the server; use parameterized database access.
   Rate-limit public submission and authentication endpoints.
   Escape user-provided text in rendered output; sanitize URLs and uploaded files.
   Keep secrets in environment variables; provide an `.env.example`.
   Log errors and webhook processing outcomes without logging passwords, payment details or unnecessary personal data.
   Use database migrations and seed the Free/Paid plan configuration.
   Include automated tests for plan enforcement, ownership isolation, public submission, moderation and Stripe webhook processing.
10. Analytics Definitions
    Total testimonials: accepted, non-deleted submissions across all account spaces, including hidden submissions.
    Unique submitters: distinct normalized email addresses across all account spaces.
    Daily count: accepted submissions grouped by the space/account timezone.
    Date filters apply consistently to cards and chart where relevant.
    Exclude test/seed records from production analytics.
11. MVP Acceptance Criteria
    The MVP is complete when:
    A user can register, log in and securely access their own dashboard.
    A user can create a space within plan limits and obtain a working public URL.
    A logged-out visitor can submit a valid testimonial using the configured fields.
    Submission confirmation is shown and the testimonial appears in the correct inbox.
    The owner can favourite, mark for Wall of Love, edit, hide/show and delete testimonials.
    Hidden testimonials never appear on public pages or embeds.
    Dashboard cards and date-filtered chart reflect stored submissions accurately.
    An owner can configure an embed, preview it and copy working code for an external page.
    Free and paid limits are enforced server-side.
    Stripe Checkout and signed webhooks correctly update subscription entitlements, including failure/cancellation paths.
    Data belonging to one account cannot be accessed or modified by another account.
    Core flows work on current desktop and mobile browsers.
12. Implementation Sequence
    Foundation: inspect repository, set up database/schema/migrations, authentication, account isolation and plan configuration.
    Spaces and public collection: space CRUD, field/theme configuration, public page, submission validation and success state.
    Inbox and moderation: listing, search/filter, favourite, Wall of Love, edit, hide and delete.
    Dashboard: metrics, date filters and chart.
    Embeds: configuration, live preview, hosted widget endpoint and copyable snippet.
    Billing: Stripe Checkout, webhook handling, subscription status, Customer Portal and server-side limits.
    Hardening: accessibility, responsive QA, rate limiting, automated tests, error handling and deployment documentation.
13. Environment Variables and External Setup
    Document and provide placeholders for:
    Database connection string.
    Authentication secret and allowed application URL.
    Stripe secret key, publishable key, webhook signing secret and paid Price ID.
    Object storage credentials and public asset base URL.
    CAPTCHA credentials, if selected.
    Provide setup instructions for local development, migrations, seed data, Stripe webhook forwarding/testing and production deployment.
14. Assumptions and Open Decisions
    Use these defaults unless the product owner changes them:
    Paid plan is BDT 999/month; currency and interval remain configurable.
    Rating is a required 1–5 score when enabled.
    Testimonial text is always required.
    Social-sharing consent is optional, unchecked by default, and stored separately.
    The public Wall of Love page is included in the MVP.
    The public form does not expose submitter email on any public surface.
    A unique normalized email is the basis for unique-submitter analytics; it is not a verified identity.
    Profile photo upload is optional and stored using managed object storage.
    The application timezone defaults to UTC until the user configures one.
    Before launch, confirm the pricing currency/interval, payment account and supported Stripe payment methods for the target market.

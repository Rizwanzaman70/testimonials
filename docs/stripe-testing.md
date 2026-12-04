# Stripe sandbox setup

The billing page is available even without Stripe credentials. Checkout is disabled by default, and the gateway refuses live-mode API keys and events. USD 9.99/month is a provisional development price, not confirmed production pricing. Use a dedicated Stripe sandbox; never use a real card or live key for this exercise.

## Configure test billing

1. In your authorized Stripe test environment, create a recurring monthly Product Price that matches the Pro plan catalogue (default 999 USD minor units, monthly, quantity one). Enable and configure the Customer Portal in the same environment.
2. Install Stripe CLI from https://docs.stripe.com/stripe-cli and authenticate using `stripe login`. In a separate terminal run:

```powershell
stripe listen --all-snapshot --forward-to http://localhost:8000/stripe/webhook
```

Keep the listener running in its own terminal. This command was verified with the installed Stripe CLI on Windows PowerShell on 2026-12-04. If using an older CLI that does not support `--all-snapshot`, consult `stripe listen --help` and pass the supported snapshot event selection (quote a comma-separated `--events` value as a single argument in PowerShell). Do not proceed if the listener reports invalid event names.

3. Set the following in the local ignored `.env` (not `.env.example` or source control). Replace placeholders privately with test credentials and the actual Price ID. The webhook signing secret is the one printed by the listener.

```dotenv
STRIPE_BILLING_ENABLED=true
STRIPE_KEY=your_sandbox_publishable_key
STRIPE_SECRET=your_sandbox_secret_key
STRIPE_WEBHOOK_SECRET=your_listener_signing_secret
STRIPE_PRO_PRICE_ID=your_matching_sandbox_price_id
STRIPE_PRO_PRICE_AMOUNT=999
STRIPE_PRO_CURRENCY=usd
```

4. Run `php artisan config:clear` and `php artisan db:seed --class=PlanSeeder`. The seeder preserves existing catalogue pricing; if a different price/currency is intended, reconcile the catalogue and historical mapping deliberately rather than overwriting existing subscription history. Restart the application processes after changing configuration.
5. Sign in with a verified disposable account, open `/billing` and choose Upgrade to Pro (test). Use Stripe's documented test card 4242 4242 4242 4242 with a future expiry and any valid test CVC, never a real card. See https://docs.stripe.com/testing.
6. Return to Billing. Confirm the event ledger records processed events, Pro appears only after the verified webhook, the limits are 25 Spaces / 1000 testimonials per Space, and the customer portal opens. Cancel the sandbox subscription and verify the status, period-end entitlement and eventual downgrade. Existing data must not be removed.

## Maintenance

Run Laravel's scheduler (`php artisan schedule:work` during local development or the platform's scheduler in deployment). `php artisan testimonials:maintain-webhooks` retries unresolved or abandoned claims and prunes processed payloads after the configured window; it does not erase event identifiers. Failures are recorded with sanitized categories in the `stripe` log channel and durable ledger. The automated tests use signed synthetic events and a mocked Stripe gateway, not real payments. A real sandbox checkout and portal require the account and credentials above. The local sandbox flow was verified on 2026-12-04; see the record below. Live activation is deliberately unsupported in this branch; confirm intended price/currency, account, security and operational requirements before enabling real charges.

## Verified local sandbox run — 2026-12-04

- A matching USD 9.99 monthly sandbox Price was configured; Checkout completed using a test payment method and the invoice was marked paid.
- Customer Portal opened and displayed the active subscription.
- Initial local plan remained Free because the listener event argument was invalid. Restarting the listener with `--all-snapshot` removed the warning. Updating metadata on the existing subscription (preserving `type=default`) generated `customer.subscription.updated`; the endpoint returned HTTP 200 and the local billing page displayed Pro and active.
- The owner reported completing the remaining local checks. Detailed evidence of cancellation, period-end downgrade and retention was not captured; repeat those checks when required. No live charges, production deployment, or remote cancellation on account deletion are claimed.

If an existing paid sandbox subscription is not reflected locally, do not create another subscription. Confirm the listener is running in the correct sandbox and its signing secret matches the ignored `.env`. Check the Stripe log and webhook ledger, and use `php artisan testimonials:maintain-webhooks` for recorded failed events. Once the listener is ready, a harmless metadata change on the existing sandbox subscription can generate a fresh signed update; verify the HTTP response and the local entitlement. Never share signing secrets or commit credentials.

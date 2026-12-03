# Stripe sandbox setup

The billing page is available even without Stripe credentials. Checkout is disabled by default, and the gateway refuses live-mode API keys and events. USD 9.99/month is a provisional development price, not confirmed production pricing. Use a dedicated Stripe sandbox; never use a real card or live key for this exercise.

## Configure test billing

1. In your authorized Stripe test environment, create a recurring monthly Product Price that matches the Pro plan catalogue (default 999 USD minor units, monthly, quantity one). Enable and configure the Customer Portal in the same environment.
2. Install Stripe CLI from https://docs.stripe.com/stripe-cli and authenticate using `stripe login`. In a separate terminal run:

```powershell
stripe listen --events checkout.session.completed,checkout.session.async_payment_succeeded,checkout.session.async_payment_failed,customer.subscription.created,customer.subscription.updated,customer.subscription.deleted,invoice.payment_succeeded,invoice.payment_failed,invoice.paid --forward-to http://localhost:8000/stripe/webhook
```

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

Run Laravel's scheduler (`php artisan schedule:work` during local development or the platform's scheduler in deployment). `php artisan testimonials:maintain-webhooks` retries unresolved or abandoned claims and prunes processed payloads after the configured window; it does not erase event identifiers. Failures are recorded with sanitized categories in the `stripe` log channel and durable ledger. The automated tests use signed synthetic events and a mocked Stripe gateway, not real payments. A real sandbox checkout and portal require the account and credentials above. Do not mark external verification complete unless it actually ran. Live activation is deliberately unsupported in this branch; confirm intended price/currency, account, security and operational requirements before enabling real charges.

---
description: "Operate billing on your own instance: Stripe setup, the public plan lineup, custom agency plans, and per-space quota overrides."
---

# Plans & pricing

Billing is **optional**. On a single-team instance you can skip this page entirely — with `B10CKS_EDITION=self-hosted`, `php artisan b10cks:setup` seeds one unlimited free plan (`plans:setup --self-hosted`), every space gets a subscription on it automatically, and nothing is metered or gated. Configure Stripe only when you run b10cks as a platform: for clients, for an agency, or as a product.

How plans, quotas, and the subscription lifecycle *behave* for the people using a space is described in the user guide under [Subscription & Billing](../ui/subscription.md). This page covers the operator side: setting billing up and shaping the plan lineup.

## Stripe setup

Payments run on [Stripe Managed Payments](https://docs.stripe.com/payments/managed-payments/how-it-works): Stripe, through Link, is the merchant of record. It collects and remits sales tax and VAT, handles disputes and refunds, and sends receipts. Your customers manage their orders on link.com or in the Stripe Customer Portal.

1. Turn on Managed Payments under **Settings → Managed Payments** in the Stripe Dashboard.
2. Create one product per paid plan with an eligible tax code, for example `txcd_10103001` (SaaS, business use), and a recurring price per billing interval. b10cks shows plan prices without VAT, so leave the prices tax-exclusive.
3. Activate the Customer Portal under **Settings → Billing → Customer portal**. **Manage billing** opens it.
4. Connect your account:

   ```bash
   STRIPE_SECRET=sk_live_…
   STRIPE_WEBHOOK_SECRET=whsec_…
   ```

5. Add a webhook endpoint at your instance:

   ```
   POST https://cms.example.com/webhooks/stripe
   ```

   with these events: `checkout.session.completed`, `checkout.session.expired`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`, `invoice.paid` and `invoice.payment_failed`. Its signing secret is `STRIPE_WEBHOOK_SECRET`.

Checkout always runs on Stripe's hosted page. Elements and other embedded payment forms don't work with Managed Payments.

The account may sell other products too: b10cks ignores events for subscriptions it didn't start. As a safety net, the scheduler runs an hourly `subscriptions:sync-stripe` reconciliation, so a missed webhook heals itself — another reason the [cron scheduler](installation.md#processes) is mandatory in production. It also ends checkouts that were never finished.

## The public plan lineup

The default public plans are bootstrapped with:

```bash
php artisan plans:setup          # idempotent — creates missing plans, leaves existing ones alone
php artisan plans:setup --list   # show the current lineup
php artisan plans:setup --link   # interactively connect plans to their Stripe price IDs
php artisan plans:setup --link-stripe  # link by lookup key b10cks_<plan>_<month|year>, no prompts
php artisan plans:setup --force  # overwrite with defaults
```

A plan carries monthly **soft quotas** — `traffic` (delivery + asset egress, bytes/month), `storage` (asset footprint, bytes) and `aiCredit` (AI spend cap, USD/month). Nothing is hard-blocked when quotas are exceeded; users with billing visibility are notified at 80% and 100%. The one inherently enforced limit is `aiCredit`, which caps the space's AI key. API requests are never metered.

Plans without a linked Stripe price can't be purchased; a plan with price `0` needs no price and activates directly (that's how the Free plan works). Plans may also carry a discounted `yearly_price` with its own yearly Stripe price. Switching plans changes the price of the running Stripe subscription: the prorated difference is charged at once, and the switch only applies once that payment succeeds.

## Custom plans

Besides the public lineup you can create **custom plans** — agency or subsidized deals with their own pricing and quotas. Custom plans never appear in the public plan list; they are visible only in the plan dialog of spaces they have been granted to.

### Creating a custom plan

```bash
php artisan plans:custom create \
  --name="Agency Deal" \
  --price=59.00 \
  --yearly-price=590.00 \
  --quotas='{"traffic":536870912000,"storage":53687091200,"aiCredit":25}'
```

Notes on the fields:

- **Quotas** are a JSON object with the keys `traffic` (bytes/month), `storage` (bytes), and `aiCredit` (USD spend cap/month). Omitted keys are unlimited; `--quotas` omitted entirely means an unlimited plan.
- **Pricing** is display-only until the plan is linked to Stripe. For a paid custom plan, create a product and price in Stripe first (see [Stripe setup](#stripe-setup)) and pass `--price-id` (plus `--yearly-price-id` if a yearly option should exist). Without a price, checkout reports the plan as not purchasable.
- A plan created with price `0` and no price ID becomes a **free custom plan** — useful for sponsored spaces.
- Custom plans are always created non-public (`is_public = false`) and sort after the public plans.

### Granting it to a space

```bash
php artisan plans:custom grant --plan=<plan-id> --space=<space-id-or-slug>
php artisan plans:custom list                # all custom plans + their grants
php artisan plans:custom revoke --plan=<plan-id> --space=<space-id-or-slug>
```

Once granted, the plan shows up in that space's plan dialog and in the [payment request](../ui/agency-billing.md) picker like any other plan; checkout validates the grant, so an ungranted space can never buy a custom plan — even with the plan ID.

### Per-space quota overrides

For one-off deals that don't warrant their own plan, a **quota override** can be written onto a space's current subscription. Overridden keys replace the plan's quotas at read time; everything else keeps following the plan:

```bash
php artisan plans:custom override --space=<space> --quotas='{"aiCredit":100}'
php artisan plans:custom override --space=<space> --quotas=null   # back to plan defaults
```

The override survives billing renewals but is dropped automatically when the subscription switches to a different plan.

## The agency flow

Custom plans combine with **payment requests**: an agency builds a space, you grant it the negotiated plan, and the agency invites the client-side billing contact to complete the checkout — making the client the billing owner. The whole flow is user-facing and documented in [Agency Billing](../ui/agency-billing.md).

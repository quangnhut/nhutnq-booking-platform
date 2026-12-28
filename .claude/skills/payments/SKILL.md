---
name: payments
description: How deposits, payments, refunds and payment webhooks work in this project. Use for PaymentGateway adapters, checkout, webhook handling, refunds or reconciliation.
---

# Payments

## Interface
```php
interface PaymentGateway
{
    public function createCheckout(Booking $booking, Money $amount, string $returnUrl): Checkout; // id + redirect url + expires_at
    public function refund(Payment $payment, Money $amount): RefundResult;
    public function verifyWebhook(Request $request): bool;      // signature on the RAW body
    public function parseEvent(Request $request): PaymentEvent;  // provider event id, type, ref, amount
}
```
Adapters: `FakeGateway` (tests, local), `StripeGateway` (first real one). VNPay/MoMo later.
Booking logic only talks to the interface.

## Money
- Integer minor units + ISO currency. VND: 0 decimals. USD: 2 decimals.
- Price and deposit are copied onto the booking at hold time.
- Never compare or add amounts of different currencies.

## Flow
1. `HoldSlot` → booking `held`.
2. If a deposit is due: `createCheckout`, store a `payments` row (`pending`, provider_ref),
   extend `hold_expires_at` to the checkout expiry (max 30 minutes).
3. Customer pays at the provider. The redirect back only shows "processing".
4. Webhook `/webhooks/payments/{provider}`:
   - `verifyWebhook` on `$request->getContent()`; fail → 400, store nothing
   - insert into `provider_events` with unique (provider, event_id); duplicate → 200, do nothing
   - dispatch `ProcessPaymentEvent` with `afterCommit()`, respond 200 quickly
5. `ProcessPaymentEvent` (locks the payment and booking rows):
   - success + booking still `held` → payment `succeeded`, booking `confirmed` (or `pending_approval`)
   - success + hold expired and slot taken → refund in full, email the customer
   - success + hold expired but slot still free → re-hold and confirm in one transaction, or refund on `23P01`
   - failure → payment `failed`; the hold expires normally

## Refunds
Amount comes from `CancellationPolicy` (pure). Record a `payments` row with type `refund`.
Refunds are idempotent: pass an idempotency key (`refund:{payment_id}:{reason}`) to the provider.

## Reconcile
`payments:reconcile` (hourly) asks the provider about payments `pending` for more than 1 hour
and applies the same processing as the webhook.

## Tests
- Duplicate webhook → one payment
- Bad signature → 400
- Success redirect without webhook → booking still `held`
- Late payment on a taken slot → refund
- Refund amounts for each cancellation policy level
- No real HTTP: `Http::fake()` or `FakeGateway`

## Never
- Store card data
- Confirm a booking from the redirect URL
- Trust the amount from the webhook without comparing it to the booking

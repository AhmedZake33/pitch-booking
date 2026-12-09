# Paymob payments

Paymob is optional. With no merchant keys the app behaves exactly as it did
before this integration: a booking is created as `pending`, holds its slots for
30 minutes (`Booking::HOLD_MINUTES`), and `bookings:expire` releases them if
nobody pays. No pay button is rendered and no request leaves the server.

## What is wired

| Piece | Where |
| --- | --- |
| Intention API client | `app/Services/Paymob/PaymobGateway.php` |
| HMAC check (SHA-512, Paymob's field order) | `app/Services/Paymob/PaymobSignature.php` |
| Start a payment | `GET /bookings/{reference}/pay` → `PaymobCheckoutController` |
| Return page (reads the database only) | `GET /payments/paymob/return/{reference}` |
| Transaction callback | `POST /api/payments/paymob/webhook` |
| Ledger | `PaymentService::record()` (paid → confirmed, refunded → cancelled) |

## Flow

1. The player books slots. The booking is `pending` and holds them for 30 minutes.
2. "Pay now" creates an Intention: `amount` in cents, `currency` EGP,
   `payment_methods` = the configured Integration IDs, `special_reference` = the
   booking reference, `notification_url` = the webhook, `redirection_url` = the
   return page, `expiration` = whatever is left of the hold (there is no second
   timer in the app).
3. The browser goes to Paymob's Unified Checkout.
4. Paymob posts the transaction callback. The HMAC is checked over the
   documented field order before anything in the body is trusted.
   `order.merchant_order_id` maps back to the booking, and
   `PaymentService::record()` writes the payment and confirms the booking.
5. The return page shows the booking as it stands in the database. The query
   string Paymob appends is only believed after its HMAC checks out, and then it
   goes through the same reconciler as the webhook: that covers a laptop or a
   tunnel Paymob cannot reach, where the callback never arrives. An unsigned or
   tampered query string changes nothing.

Two real-world details the docs get wrong, both handled in `PaymobSignature`:
the redirect sends the order id as `order` (the docs say `order_id`), and PHP
rewrites the dots in `source_data.pan` to underscores before the request reaches
the app.

A payment that lands after the hold expired is still recorded, so it can be
refunded or reconciled, but it never re-confirms the booking or takes the slot
again. The callback logs a warning with the booking reference when that happens.

## Environment

| Variable | What it is |
| --- | --- |
| `PAYMOB_SECRET_KEY` | Dashboard → Settings → API Keys. Server only, sent as `Authorization: Token …`. |
| `PAYMOB_PUBLIC_KEY` | Dashboard → Settings → API Keys. Goes in the checkout URL. |
| `PAYMOB_HMAC_SECRET` | Dashboard → Settings → API Keys. Verifies callbacks. |
| `PAYMOB_CARD_INTEGRATION_ID` | Developers → Payment Integrations, the card integration. |
| `PAYMOB_WALLET_INTEGRATION_ID` | Optional: the wallet integration (Vodafone Cash and the rest). |
| `PAYMOB_CHECKOUT_MODE` | `unified` (redirect to the hosted checkout). |
| `PAYMOB_BASE_URL` | API origin, `https://accept.paymob.com` for Egypt. |
| `PAYMOB_CHECKOUT_URL` | Checkout origin, `https://eg.checkout.paymob.com` for Egypt. |

## Getting the keys

1. Open a Paymob merchant account (commercial registration, tax card, bank account).
2. Developers → Payment Integrations: copy the Integration ID for cards, and one
   for wallets if you want them.
3. Settings → API Keys: Secret Key, Public Key, HMAC Secret.
4. Put them in `.env`. `APP_URL` must be a public HTTPS address: Paymob cannot
   call `localhost`, so the callback needs a tunnel (ngrok, Cloudflare Tunnel)
   during local testing.
5. Test with the sandbox keys and Paymob's test cards, then swap in the live
   keys. Test and live share the same URLs; the keys decide the mode.

## Tests

`php artisan test --filter=Paymob` covers the HMAC field order, every callback
state, a duplicate callback, a payment that lands after the hold expired, and
the behaviour with no keys configured.

## Not covered yet

- Refund API calls: a refund is recorded when Paymob sends a refunded callback.
- The embedded Pixel checkout: only the redirect flow is implemented.
- Saved cards / tokenisation.
- Email or push notifications after a payment.

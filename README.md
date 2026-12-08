# Pitch Booking

A full-stack football pitch booking system built with **Laravel 12 + Vue 3 (Inertia)**: players browse pitches, pick hourly slots and book them; pitch owners manage their pitches and see their bookings and revenue.

The core promise is the one that matters in this domain: **a slot is never sold twice**, and that guarantee lives in the database, not in a controller check.

![Pitch list](docs/screenshots/01-home.png)

## What it does

- **Browse** pitches by city and name, with hourly price and opening hours.
- **Pick a day and book** one or more slots from a slot grid that shows what is already taken.
- **Cancel** a booking and put the slot back on the board instantly.
- **Owner area**: create a pitch (a 14-day slot grid is generated from its opening hours), see bookings and revenue for the month.
- **Owner stats**: bookings, revenue and occupancy per pitch for today or this month, next to the previous period, with a daily/monthly trend — all in the owner's timezone.
- **REST API** with token auth (Sanctum) for the same flows, plus a signed payment webhook.

| Booking screen | My bookings | Owner dashboard |
| --- | --- | --- |
| ![Pitch detail](docs/screenshots/05-select-slots.png) | ![Bookings](docs/screenshots/06-after-booking.png) | ![Owner](docs/screenshots/07-owner-dashboard.png) |

![Owner stats](docs/screenshots/09-owner-stats.png)

## Stack

| Layer | Choice |
| --- | --- |
| Backend | Laravel 12 (PHP 8.3), Eloquent, Form Requests, Policies |
| Frontend | Vue 3 + Inertia + Tailwind (Breeze scaffolding) |
| Auth | Session auth for the app, Sanctum tokens for the API |
| Database | SQLite by default; MySQL/PostgreSQL compatible |
| Tests | PHPUnit, 68 tests / 169 assertions |

## Architecture

```
app/
├── Enums/            UserRole, BookingStatus, SlotStatus, PaymentStatus
├── Exceptions/       BookingConflictException (409), InvalidBookingException (422)
├── Http/
│   ├── Controllers/  web (Inertia) + Api/ (JSON) + Owner/
│   ├── Requests/     StoreBookingRequest, StorePitchRequest
│   ├── Resources/    PitchResource, SlotResource, BookingResource
│   └── Middleware/   EnsureUserHasRole ("role:pitch_owner,admin")
├── Models/           User, Pitch, Slot, Booking, BookingSlot, Payment
├── Policies/         PitchPolicy, BookingPolicy
├── Queries/          PitchAvailability (a day in the viewer's timezone → UTC window)
├── Services/         BookingService, PaymentService, PriceCalculator, SlotGenerator
└── Support/          Money (integer minor units)
```

Controllers stay thin: validation in form requests, authorization in policies, money and slot rules in services.

### Data model

```mermaid
erDiagram
    users ||--o{ pitches : owns
    users ||--o{ bookings : makes
    pitches ||--o{ slots : has
    pitches ||--o{ bookings : receives
    bookings ||--o{ booking_slots : holds
    slots ||--o| booking_slots : "booked by"
    bookings ||--o{ payments : "paid by"

    users { bigint id string name string email string role string timezone }
    pitches { bigint id bigint owner_id string name string slug int price_per_hour_cents time opens_at time closes_at int slot_minutes }
    slots { bigint id bigint pitch_id datetime starts_at datetime ends_at int price_cents string status }
    bookings { bigint id string reference bigint user_id bigint pitch_id string status int total_cents json slot_snapshot }
    booking_slots { bigint id bigint booking_id bigint slot_id int price_cents }
    payments { bigint id bigint booking_id string provider string provider_reference int amount_cents string status }
```

## The three decisions worth reading

**1. Double booking is stopped by the database.**
`booking_slots.slot_id` is `UNIQUE`. Booking runs in a transaction that locks the slots, re-checks them, then inserts. If two players race, the second insert violates the index and `BookingService` turns that into a `BookingConflictException` (HTTP 409). The pre-check exists only to return a friendly message; the index is the guarantee. A test inserts a duplicate row directly, bypassing the service, and asserts the database rejects it.

**2. Cancelling releases the slot, and the booking keeps its history.**
Because `slot_id` is unique, a cancelled booking cannot keep its slot links. Cancelling copies what was booked into `bookings.slot_snapshot` and deletes the links, so the slot can be sold again while the cancelled booking still shows what it held. Unpaid bookings hold their slot for 30 minutes; `bookings:expire` (scheduled every minute) releases the ones that time out.

**3. Times are stored in UTC, rendered in the viewer's zone.**
`slots.starts_at` is UTC. Each user has a `timezone`, and availability is queried as "that day in your timezone, converted to a UTC window". The API also accepts an explicit `timezone` parameter for the same day. A test pins a 14:00 UTC slot and asserts it renders as 16:00 in Cairo and 14:00 in UTC.

Money is integer minor units (piastres) everywhere; `Money::format()` is only for display.

## Getting started

```bash
git clone <repo-url> pitch-booking && cd pitch-booking
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # SQLite is the default
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Then open http://localhost:8000.

For MySQL or PostgreSQL, set `DB_CONNECTION` and the usual `DB_*` variables in `.env` before migrating. Nothing in the schema is SQLite-specific.

### Demo accounts (from the seeder)

| Role | Email | Password |
| --- | --- | --- |
| Player | `player@example.com` | `password` |
| Pitch owner | `owner@example.com` | `password` |
| Admin | `admin@example.com` | `password` |

The seeder creates three Cairo/Giza pitches with a 10-day slot grid, a paid booking, a pending booking and a cancelled one.

### Background job

`bookings:expire` is scheduled in `routes/console.php`. In development run `php artisan schedule:work`; in production add the usual cron entry (`* * * * * php artisan schedule:run`).

## API

| Method | Endpoint | Auth | Purpose |
| --- | --- | --- | --- |
| GET | `/api/pitches` | – | List active pitches (filter: `city`, `q`) |
| GET | `/api/pitches/{slug}` | – | One pitch |
| GET | `/api/pitches/{slug}/availability?date=YYYY-MM-DD&timezone=Africa/Cairo` | – | Slots for a day, with `is_bookable` |
| POST | `/api/bookings` | Sanctum | Book slots (`pitch_id`, `slots[]`, `notes`) |
| GET | `/api/bookings` | Sanctum | My bookings |
| GET | `/api/bookings/{reference}` | Sanctum | One booking (player, pitch owner or admin) |
| DELETE | `/api/bookings/{reference}` | Sanctum | Cancel |
| GET | `/api/owner/stats?period=day\|month` | Sanctum (owner/admin) | Per-pitch bookings, revenue, occupancy, previous period and trend |
| POST | `/api/payments/webhook` | HMAC signature | Gateway callback |

```bash
# book two slots
curl -X POST http://localhost:8000/api/bookings \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"pitch_id":1,"slots":[12,13],"notes":"Friday match"}'
```

The webhook body is signed with `hash_hmac('sha256', $rawBody, config('services.payments.webhook_secret'))` and sent as `X-Signature`. Payments are idempotent on `(provider, provider_reference)`, so a retried callback never creates a second payment; a paid payment confirms the booking, and an amount that does not match the booking total is rejected.

## Owner reporting

`App\Services\PitchStats` builds the numbers; the owner page and the API both read from it.

- **A booking counts on the day the pitch is played**, not the day it was booked. That is the slot's local date, so a booking made today for next Friday shows up on Friday.
- **Revenue is per slot**: a two-hour booking contributes both slot prices, while the booking itself is counted once.
- **Occupancy** is booked slots ÷ (all slots − blocked slots) for that period, per pitch.
- **Period boundaries are the owner's timezone**, not UTC. "Today" is midnight-to-midnight in the owner's zone, converted to a UTC window only for the query. This matters in Cairo, where the offset is +2 in winter and +3 in summer.
- **Previous period** is the day before, or the month before, with the change as a percentage (`null` when the previous period had no revenue, `0` when both were empty).
- Cancelled and expired bookings never count; pending and confirmed ones do.

The trend chart covers the last 14 days or the last 6 months, summed across the owner's pitches.

## Tests

```bash
php artisan test
```

76 tests covering:

- **Booking flow** – booking a slot, totals from slot prices, past/blocked/foreign slots, inactive pitch.
- **Conflicts** – the same slot twice (service and API 409), the raw database unique constraint, cancellation freeing the slot, expiry releasing it.
- **Availability** – booked slots marked unavailable, UTC storage with per-timezone rendering, invalid timezone, cancelled slot back on the board.
- **Authorization** – guests redirected, players kept out of the owner area, owners limited to their own bookings, owners/admin cancelling, admins managing any pitch.
- **API** – token required, booking returns 201 with resources, only your own bookings listed, validation.
- **Payments** – signed callback confirms the booking, bad signature refused, retry is idempotent, amount mismatch rejected, unknown reference 404.
- **Stats** – day buckets following the owner's timezone (a 21:30 UTC slot belongs to the previous Cairo day in winter and the next one in summer), multi-slot revenue, cancelled/expired excluded, occupancy with blocked slots, previous-period comparison, owner isolation, and the stats API being owner-only.
- **Pricing** – unit tests for the integer price calculator.

CI (`.github/workflows/ci.yml`) runs the suite and `pint --test` on every push.

## Trade-offs and what I would add next

- The payment gateway is a signed stub: it records and confirms payments but does not talk to a real provider. Swapping in Paymob/Stripe means implementing `PaymentService::record()` behind a gateway interface.
- A cancelled booking cannot be "un-cancelled"; the slot goes back on sale and the player rebooks. That is deliberate, and it keeps the unique index honest.
- No notifications yet (email/SMS on booking and cancellation), no recurring weekly bookings, no refund flow beyond marking a payment `refunded`.
- Deployment is not included: the app expects a normal Laravel host (nginx + php-fpm + a queue worker if you add jobs).

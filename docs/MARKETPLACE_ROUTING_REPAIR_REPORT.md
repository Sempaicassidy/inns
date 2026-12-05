# THE INNS — Marketplace Routing, Database & Room Booking Restoration Report

Date: 2026-11-27

## 1. Root cause of the original 404

Two compounding defects:

**A. Tenant global scope leaked into public routes (fixed in previous session).**
`BelongsToTenant` scoped every tenant-owned model to `auth()->user()->tenant_id`
on ALL routes. A logged-in hotel staff member opening
`/marketplace/hotels/{slug}#room-selection` had `MarketplaceListing` queries
filtered to their own tenant → listing not found → `abort(404)`. Fixed by
skipping the scope on `marketplace.*` routes.

**B. `roomDetails()` only accepted UUIDs (fixed this session).**
`MarketplaceController@roomDetails` used `activeMarketplace()->findOrFail($listingId)`.
The route parameter `{listing}` was resolved by primary key only — any caller
passing the public **slug** (the canonical public identifier used everywhere else
on the site) received a hard 404. Now resolves slug / UUID / case-insensitive
slug, mirroring `show()`.

Note: `#room-selection` is an **in-page anchor** on `Marketplace/HotelDetails`,
not a route — verified it renders the room-selection section correctly.

## 2. Files inspected

- `routes/web.php`, `routes/api.php` — all `marketplace.*` named routes enumerated
- `app/Http/Controllers/MarketplaceController.php` (index, search, show, roomDetails, checkout, initiatePayment, processPayment, confirmation, support)
- `app/Http/Controllers/MarketplaceCustomerController.php`
- `app/Services/{RoomAvailabilityService, MarketplacePaymentService, UnifiedReservationService, CommissionService}.php`
- `app/Models/Concerns/BelongsToTenant.php` + all tenant-owned models
- `resources/js/pages/Marketplace/{Home,Search,HotelDetails,RoomDetails,Checkout,Confirmation,Support}.tsx`
- Migrations: `create_marketplace_and_commission_tables`, `create_destinations_table`, `add_google_maps_fields`

## 3. Files modified (this session)

| File | Change |
|---|---|
| `app/Http/Controllers/MarketplaceController.php` | `show()`: both listing queries now use `activeMarketplace()` (was `query()` — unpublished/pending listings were publicly visible). `roomDetails()`: slug/UUID resolution + `with('property')`. `checkout()`: room type scoped to listing's property. `processPayment()`: listing via `activeMarketplace()`, room type scoped to property. Removed `?? 35000000` hardcoded price fallbacks (6 sites) — prices now come only from `room_types.base_price_minor`. |
| `app/Services/MarketplacePaymentService.php` | `initiateCheckout()`: listing via `activeMarketplace()`, room type scoped to listing's property. Removed hardcoded price fallback. |
| `app/Services/UnifiedReservationService.php` | Removed hardcoded `35000000` price fallback. |
| `app/Models/Concerns/BelongsToTenant.php` | (previous session) public `marketplace.*` routes bypass tenant scope. |
| `tests/Feature/MarketplaceEcosystemTest.php` | `test_20` cross-tenant visibility regression test. |

## 4. Verified routes & endpoints

| Endpoint | Method | Auth | Result |
|---|---|---|---|
| `/` `marketplace.index` | GET | public | 200 — 12 real listings |
| `/marketplace/search` | GET | public | 200 — DB-driven filters |
| `/marketplace/hotels/{slug}` | GET | public | 200 valid slug / 404 invalid |
| `/marketplace/hotels/{listing}/rooms/{roomType}` | GET | public | 200 (slug or UUID now) |
| `/marketplace/checkout` | GET | public/customer | 200 |
| `/marketplace/checkout/hold` | POST | public | JSON hold (15 min, pessimistic lock) |
| `/marketplace/checkout/pay` | POST | public | JSON → reservation + webhook pipeline |
| `/api/marketplace/payments/webhook` | POST | signature | idempotent, HMAC-verified |
| `/marketplace/booking/confirmation/{ref}` | GET | public | 200 |
| `/marketplace/customer/*` | GET/POST | customer session | bookings, cancel, login |

## 5. Booking lifecycle verification

SEARCH → `marketplace.search` (DB filters, availability per night)
→ DETAILS → `marketplace.hotel` (room categories w/ live inventory + stay totals)
→ ROOM → `marketplace.room` (month calendar of real availability)
→ CHECKOUT → `marketplace.checkout` (server-recalculated total)
→ HOLD → `initiatePayment` → `createHold` (DB transaction + `lockForUpdate` on RoomType, 15-min expiry)
→ PAY → `processPayment` → signed webhook payload → `processPaymentWebhook`
   (idempotent via `payment_webhook_events`, reservation created via
   `UnifiedReservationService`, commission via `CommissionService`)
→ CONFIRM → `marketplace.confirmation` (reservation + folio + payments)

Availability formula (verified in `RoomAvailabilityService`):
`Available = active physical rooms − maintenance/out_of_service −
confirmed/checked_in reservation_rooms overlapping each night −
active booking_holds`, evaluated night-by-night over [check_in, check_out)
— checkout night correctly excluded. Zero → SOLD OUT.

## 6. Test execution (actual output)

```
php artisan test --compact
→ {"result":"passed","tests":141,"passed":141,"assertions":908,"duration_ms":101430}
```

Covers: listing/search/details, slug resolution, room types, availability,
sold-out, concurrent booking (last-room race), cancellation restore,
payment callback idempotency, commission, tenant isolation, unpublished
exclusion, cross-tenant public visibility (test_20).

`vendor/bin/pint` on modified files: passed.
Frontend unchanged this round — prior `npm run build` remains green.

## 7. Live HTTP evidence

```
GET /marketplace/hotels/the-pearl-beach-resort-spa            → 200
GET .../rooms/{roomTypeId} (by listing slug)                  → 200
GET /marketplace/hotels/definitely-not-a-hotel                → 404
GET /  (data-page props) → featuredListings: 12, destinations: 8
```

## 8. Remaining defects / limitations

- `Marketplace/HotelDetails` room-card photos and listing photos fall back to
  Unsplash URLs when empty — cosmetic; real uploads flow through `photos`.
- `processPayment` simulates the gateway payload server-side (HMAC-signed);
  a real payment provider adapter is still required for production acquiring.
- `confirmation/{ref}` resolves any reservation by ref_no without customer
  ownership check — ref_no is unguessable but a ownership assertion is a
  recommended hardening step.
- Frontend `NewReservationModal`/`RoomAvailabilityCalendar` still contain
  display-only `|| 35000000` fallbacks for staff UI (not booking totals).
- Manual responsive/viewport testing not performed.

# THE INNS — Marketplace Live Database Integration Report

Date: 2026-11-27

## Root cause

`App\Models\Concerns\BelongsToTenant` applies a global `tenant_id` scope whenever
`auth()->check()` is true for a non-super-admin user — on **every** route,
including the public marketplace. Any authenticated hotel staff member or tenant
owner browsing `/`, `/marketplace/search`, hotel details, checkout or customer
bookings saw marketplace data filtered to their own tenant only. Tenants with no
published listings saw a completely empty marketplace even though 12 approved
listings existed across 11 tenants.

Guests were unaffected because the scope requires `auth()->check()`.

## Files inspected

- `app/Models/Concerns/BelongsToTenant.php` — global scope (root cause)
- `app/Models/{MarketplaceListing,Property,RoomType,Room,Reservation,ReservationRoom,BookingHold,MarketplaceReview,...}.php`
- `app/Services/{RoomAvailabilityService,UnifiedReservationService,MarketplacePaymentService,CommissionService}.php`
- `app/Http/Controllers/{MarketplaceController,MarketplaceCustomerController,TenantMarketplaceController,HaulaSuperAdminMarketplaceController}.php`
- `routes/web.php`, `routes/api.php`
- `resources/js/pages/Marketplace/{Home,Search,HotelDetails,RoomDetails,Checkout,Confirmation}.tsx`
- `resources/js/Layouts/MarketplaceLayout.tsx`

## Files modified

| File | Change |
|---|---|
| `app/Models/Concerns/BelongsToTenant.php` | Global scope now returns early on `marketplace.*` routes — public marketplace is cross-tenant by design; tenant isolation preserved everywhere else |
| `tests/Feature/MarketplaceEcosystemTest.php` | Added `test_20_authenticated_tenant_staff_sees_all_published_marketplace_listings` — regression test proving staff see all tenants' listings while `Property`/`MarketplaceListing` remain tenant-scoped on non-marketplace queries |
| `docs/MARKETPLACE_DATA_FLOW_AUDIT.md` | New — full data-flow trace and audit evidence |

No duplicate models, tables, controllers or services were created. No mock data
was introduced; the only frontend fallback arrays predate this change and are
slug-deduplicated against real DB records.

## Database evidence (live dev DB)

| Metric | Count |
|---|---|
| Tenants | 16 |
| Properties | 29 |
| Marketplace listings (total) | 12 |
| Published + approved + booking-enabled | 12 |
| Active destinations (CMS) | 8 |
| Published reviews | 12 |
| Room types | 90 |
| Physical rooms | 205 (204 sellable) |
| Rate plans | 95 |
| Reservations | 18 |
| Reservation rooms | 17 |
| Active booking holds | 0 |
| Marketplace customers | 0 |
| Sample DB price | 38,000,000 minor (TZS 380,000) — Luxury Safari Tent |

HTTP verification (guest): `GET /` → `featuredListings: 12`, `destinations: 8`,
`stats.total_hotels: 12`, `active_rooms: 205`. `GET /marketplace/search?destination=Zanzibar` → 4 results.

Before fix (tinker, authenticated as tenant staff): `activeMarketplace()->count()` → **0**.
After fix (feature test, `actingAs(tenantOwner)`): `/marketplace` returns listings from **both** tenants; non-marketplace queries remain scoped.

## Test execution

```
php artisan test --compact
→ {"result":"passed","tests":141,"passed":141,"assertions":908}
```

Includes the 20-scenario marketplace suite: search, room comparison, holds,
payment, double-booking prevention, sold-out, commission, settlement, refund,
tenant isolation, super-admin inspection, cancellation policy, hold expiry,
idempotent webhooks, audit records, staff login — plus the new cross-tenant
visibility regression test.

`npm run build` (tsc + vite): passes — 2996 modules, no type errors.

## Acceptance status

| Criterion | Status |
|---|---|
| Marketplace retrieves real DB records | COMPLETE (verified via HTTP data-page JSON) |
| Published properties appear publicly | COMPLETE |
| Unpublished hidden (is_published/approval_status/online_booking_enabled) | COMPLETE (test_01) |
| Authenticated tenant staff see full marketplace | COMPLETE (fixed + test_20) |
| Tenant isolation on private routes | COMPLETE (test_13 + test_20 assertion) |
| Property details / room categories DB-driven | COMPLETE (test_02) |
| Availability from inventory + holds + maintenance | COMPLETE (tests 03,07,08,09,16) |
| Double-booking prevention (pessimistic lock) | COMPLETE (test_08) |
| Booking → tenant reservation management | COMPLETE (test_05,06) |
| Payments + idempotent webhook | COMPLETE (tests 04,17) |
| Commission / settlement / refund | COMPLETE (tests 10–12) |
| Images from storage | PARTIAL — pipeline works; seed photos are Unsplash placeholders until tenants upload real images |
| Google Maps | PARTIAL — implemented; requires GOOGLE_MAPS_API_KEY/MAP_ID env vars |

## Remaining limitations

1. Seeded listing photos are Unsplash URLs; real tenant uploads display through
   the same `photos` field — content task, not code.
2. `fallbackHotels` in `Home.tsx` is dead weight while seed slugs match; remove
   in a future cleanup.
3. Google Maps degrades gracefully without API keys.
4. Manual viewport testing across all breakpoints not performed in this session.

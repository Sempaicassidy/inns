# THE INNS — Marketplace Data Flow Audit

Date: 2026-11-27
Scope: Public marketplace data path from tenant records to React/Inertia rendering.

## 1. Architecture map

```
TENANT REGISTRATION
  → tenants / users (tenant_id)
  → properties (BelongsToTenant, tenant_id)
    → room_types (BelongsToTenant)
      → rooms (BelongsToTenant, status_hk)
    → rate_plans (seasonal/meal pricing)
  → marketplace_listings (is_published, approval_status, online_booking_enabled)
    → marketplace_reviews (is_published)
    → destinations (CMS-managed, no tenant scope)

PUBLIC READ PATH
  GET /            → MarketplaceController@index     → Marketplace/Home
  GET /marketplace/search → MarketplaceController@search → Marketplace/Search
  GET /marketplace/hotels/{slug} → MarketplaceController@show → Marketplace/HotelDetails
  GET .../rooms/{roomType} → MarketplaceController@roomDetails → Marketplace/RoomDetails

BOOKING PATH
  POST /marketplace/checkout/hold → initiatePayment → BookingHold (15 min hold)
  POST /marketplace/checkout/pay  → processPayment → UnifiedReservationService
                                  → Reservation + ReservationRoom (tenant_id from property)
                                  → MarketplacePaymentService → Payment / webhook
  GET  /marketplace/booking/confirmation/{ref} → confirmation page
  POST api/marketplace/payments/webhook → payment callback (idempotent)

TENANT OPS (scope preserved)
  owner.marketplace.*      → TenantMarketplaceController (tenant dashboard/payouts)
  saas-admin.marketplace.* → HaulaSuperAdminMarketplaceController (approvals, CMS, commissions)
```

## 2. Tables involved

| Table | Role | Tenant-scoped? |
|---|---|---|
| tenants | SaaS tenants | no (Tenant model) |
| properties | Property records | yes (BelongsToTenant) |
| room_types | Room categories + base_price_minor | yes |
| rooms | Physical rooms, status_hk | yes |
| rate_plans | Seasonal/meal pricing | yes |
| reservations / reservation_rooms | Bookings | yes |
| booking_holds | Temporary 15-min inventory holds | yes |
| marketplace_listings | Public listing wrapper (slug, photos, amenities, approval) | yes |
| marketplace_reviews | Published reviews | yes |
| destinations | CMS destination cards | no |
| marketplace_commissions / rules | Haula commission | yes |
| tenant_settlements / payouts | Settlement ledger | yes |
| marketplace_customers | Customer accounts (session-based) | no |

## 3. ROOT CAUSE FOUND — tenant global scope leaked into public routes

`App\Models\Concerns\BelongsToTenant` registers a global scope on every tenant-owned
model (Property, RoomType, Room, Reservation, ReservationRoom, BookingHold,
MarketplaceListing, MarketplaceReview, Payment, commissions, settlements):

```php
static::addGlobalScope('tenant', function (Builder $builder) {
    if (auth()->check() && ! auth()->user()->isSuperAdmin() && auth()->user()->tenant_id) {
        $builder->where(...tenant_id...);
    }
});
```

The scope fired for **any authenticated non-super-admin user on every route**,
including the public marketplace (`/`, `/marketplace/*`).

### Reproduction (before fix)

```
auth()->login(tenant user, tenant_id = Haula Hospitality)
MarketplaceListing::activeMarketplace()->count()  → 0   (expected 12)
Property::count()                                  → 5   (scoped to own tenant)
```

Guests (`auth()->check() === false`) were unaffected — the public pages returned
all 12 published listings. Any hotel staff member or tenant owner browsing the
marketplace while logged in saw an empty or partial marketplace: property cards,
destination counts, availability, prices and room types all collapsed to their
own tenant's records.

### Fix applied

The scope now returns early on public marketplace routes
(`request()->routeIs('marketplace.*')`). All marketplace.* routes are public by
design; `owner.marketplace.*` and `saas-admin.marketplace.*` do NOT match the
`marketplace.*` pattern, so tenant and super-admin isolation is fully preserved.

File: `app/Models/Concerns/BelongsToTenant.php`

## 4. Data flow verification points

| Check | Result |
|---|---|
| Guest GET / returns featuredListings | 12 real listings (verified via HTTP data-page JSON) |
| Guest GET /marketplace/search?destination=Zanzibar | 4 real results |
| Destination cards | 8 DB-driven destinations with real counts |
| Availability engine | Night-by-night over [check_in, check_out), excludes checkout night; subtracts confirmed+checked_in reservation_rooms, active booking_holds, out_of_order/out_of_service rooms |
| Double-booking | Pessimistic `lockForUpdate` on RoomType inside DB transaction in `createHold`; availability re-validated under lock |
| Prices | `room_types.base_price_minor` + rate plans — DB-driven; no frontend defaults used for booking totals |
| Images | `marketplace_listings.photos` JSON + `properties` image fields → `Storage::disk('public')` URLs; seed data currently uses Unsplash URLs (content task, not code) |
| Google Maps | latitude/longitude/place_id + generated search/directions URLs on listings and properties |
| Booking → tenant | Reservation created with property tenant_id; appears in tenant reservation management (test_05) |
| Payments | Webhook endpoint idempotent (test_17); holds expire and release inventory (test_16) |
| Commission | CommissionService + MarketplaceCommission/Rule/TenantSettlement (tests 10–12) |

## 5. Remaining limitations

- Listing `photos` currently contain Unsplash placeholder URLs seeded into the
  DB; real tenant uploads flow through the same `photos` field and will display
  automatically. No code change needed — content upload via Tenant Marketplace /
  SaasAdmin CMS.
- `fallbackHotels` array in `Marketplace/Home.tsx` only renders hotels whose
  slugs do NOT exist in the DB; currently all 12 fallback slugs match seeded
  listings so zero mock cards display. Recommend removing the fallback in a
  future cleanup once seed data is replaced by real tenant content.
- Google Maps requires `GOOGLE_MAPS_API_KEY` / `GOOGLE_MAPS_MAP_ID` env vars.

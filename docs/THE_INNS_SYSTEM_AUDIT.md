# THE INNS — MASTER SYSTEM ARCHITECTURE & TECHNICAL AUDIT

## 1. System Overview & Technical Stack
**THE INNS** is an enterprise-grade multi-tenant hospitality management software-as-a-service (SaaS) and public booking marketplace designed specifically for African hospitality operators and global travelers.

### Core Stack
- **Backend Framework**: Laravel 11.x (PHP 8.4)
- **Frontend Stack**: React 18 with TypeScript and Inertia.js (SPA architecture without client-side API boilerplate)
- **Styling & UI**: Tailwind CSS with custom editorial brand styling (Deep Forest `#0F2922`, Golden Amber `#D99A32` / `#E5A93C`, Warm Ivory `#F8F6F0`)
- **Database**: MySQL / MariaDB relational engine with foreign key constraints, atomic ACID transactions, and pessimistic row locking
- **Spatial / Maps Integration**: Google Maps Embed, Geocoding, Places API, and dynamic search/direction links

---

## 2. Multi-Tenant Architecture & Data Isolation

### 2.1 Tenancy Model
THE INNS operates a high-efficiency shared database with strict tenant partitioning:
- Each hotel operator account is represented by a `Tenant` record.
- Operational properties are linked via `tenant_id` and `property_id`.
- Tenant identification is resolved via subdomain routing, session scoping, and `TenantScope` query constraints.

### 2.2 Marketplace Layer vs. Hotel PMS Layer
- **PMS Layer (Private)**: Operations, front desk check-in/out, room keys, physical inventory, folios, billing, occurrence book, housekeeping, POS, and TRA VFD fiscalization.
- **Marketplace Layer (Public)**: Discover destinations, search properties, review amenities and photos, inspect room availability in real-time, execute bookings, and calculate platform commissions.

---

## 3. Database Schema & Key Relationships

```
Tenant (1) ─── (N) Property (1) ─── (1) MarketplaceListing
                       │
                       ├─── (N) RoomType (1) ─── (N) Room
                       │            │
                       │            └─── (N) InventoryPeriod / PriceSchedule
                       │
                       ├─── (N) Reservation (1) ─── (1) Folio (1) ─── (N) Payment
                       │            │
                       │            └─── (1) MarketplaceBooking ─── (1) Commission
                       │
                       └─── (N) OccurrenceBook
```

### Key Models & Their Responsibilities
1. **`Property`** (`App\Models\Property`): The physical hotel establishment. Holds operational settings, TRA TIN/VRN, GPS coordinates (`latitude`, `longitude`), `region`, `street_neighbourhood`, currency, and policies.
2. **`MarketplaceListing`** (`App\Models\MarketplaceListing`): The public-facing catalog entry. Contains editorial copy, headlines, star ratings, amenities, cover images, gallery photos, and dynamic Google Maps URLs.
3. **`RoomType` & `Room`**: Define accommodation categories (Deluxe Safari Tent, Ocean Villa, Executive Suite) and physical inventory tracking.
4. **`Reservation`**: Transaction record tracking guest dates, occupants, booking status (`confirmed`, `checked_in`, `checked_out`, `cancelled`), and payment status.
5. **`Destination`**: Public destination hub (Zanzibar, Serengeti, Arusha, Moshi, Dodoma, Morogoro, Mwanza, Pemba) with cover photography, focal points, and descriptions.

---

## 4. Booking Engine & Inventory Locking

### 4.1 Real-Time Availability Algorithm (`AvailabilityService.php`)
Availability is never computed using mock or static figures:
$$\text{Available Count} = \text{Total Active Rooms of Type} - (\text{Rooms under Maintenance} + \text{Confirmed Overlapping Bookings})$$

- Dates: $\text{Check-in} \le \text{Existing Booking Check-out} \land \text{Check-out} \ge \text{Existing Booking Check-in}$.
- Prevents double bookings using `DB::transaction` and `lockForUpdate()` during checkout execution.

### 4.2 Financial Settlement Flow (`CommissionService.php`)
$$\text{Tenant Payable Amount} = \text{Gross Booking Amount} - \text{Haula Commission} - \text{Applicable Adjustments}$$

- Every marketplace reservation generates an automated ledger entry in `marketplace_commissions`.
- Tenants can request payouts via CRDB Bank, NMB Bank, or Mobile Money with full audit trails.

---

## 5. Web Routes & Portal Separation

1. **Public Marketplace**:
   - `/` &rarr; Homepage with cinematic hero, destination discovery, 2x2 stays grid, and interactive map.
   - `/marketplace/search` &rarr; Multi-criteria filtering (destination, dates, guests, price, rating, amenities).
   - `/marketplace/hotel/{slug}` &rarr; Property details, verified GPS map, and live room list.
   - `/marketplace/checkout` &rarr; Secure guest reservation and gateway processing.
2. **Authentication**:
   - `/login` &rarr; Unified authentication portal with backend role detection.
3. **Tenant Management (PMS)**:
   - `/dashboard` &rarr; General Manager and Front Desk operations.
   - `/owner` &rarr; Property Owner financial statements, payouts, and marketplace controls.
   - `/tenant/settings` &rarr; Hotel configuration and Google Maps Location Picker.
4. **Super Admin**:
   - `/saas-admin` &rarr; Platform overview, tenant provisioning, and global commission control.

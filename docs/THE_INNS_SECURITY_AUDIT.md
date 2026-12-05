# THE INNS — MASTER SECURITY & MULTI-TENANCY AUDIT REPORT

## 1. Executive Summary
This document records the security audit performed across **THE INNS** hospitality platform, covering multi-tenancy boundaries, role-based access controls (RBAC), authentication flows, financial transactions, payment webhooks, and data privacy.

---

## 2. Multi-Tenant Data Isolation Audit

### 2.1 Architecture
THE INNS employs a shared-database multi-tenant architecture with mandatory tenant identification keys (`tenant_id`, `property_id`) enforced across all tenant domain tables:
- `properties`
- `room_types`
- `rooms`
- `reservations`
- `folios` / `folio_items`
- `payments`
- `occurrence_books`
- `pos_orders`
- `inventory_items`

### 2.2 Scoping & Boundary Enforcements
1. **Model Global Scopes**: Models querying operational hotel data utilize `TenantScope` to automatically inject `WHERE tenant_id = ?` into all select, update, and delete queries.
2. **Controller Safeguards**: Route model bindings verify that requested entity IDs belong strictly to the authenticated tenant's property:
   ```php
   if ($reservation->property_id !== $currentProperty->id) {
       abort(403, 'Unauthorized access to reservation belonging to another property.');
   }
   ```
3. **Database Clearing Security**: Tenant administrative resets (`TenantDataClearModal`) are protected with mandatory password re-confirmation and strictly scoped to only the current tenant's transactional data, preserving root platform tables and marketplace listings.

---

## 3. Authentication & Authorization (RBAC)

### 3.1 Unified Multi-Portal Authentication
- A single entry point (`/login`) handles all user personas (Super Admin, Property Owner, General Manager, Receptionist, and Marketplace Guest).
- Passwords use bcrypt with cost factor 12.
- Session fixation protection: `session()->regenerate()` is executed upon every successful login.
- Intelligent backend routing ensures users are redirected exclusively to their authorized interface:
  - Super Admin & Platform Operators &rarr; `/saas-admin`
  - Property Owners & Investors &rarr; `/owner`
  - General Managers & Front Desk Staff &rarr; `/dashboard`
  - Marketplace Public Guests &rarr; `/marketplace/customer/bookings`

### 3.2 Role Hierarchy & Middleware
| Role | Authorized Portals | Middleware Applied | Cross-Tenant Access |
|---|---|---|---|
| `super_admin` | `/saas-admin`, Marketplace Controls | `auth`, `role:super_admin` | Global across SaaS platform |
| `owner` | `/owner`, Reports, Financials, Settings | `auth`, `role:owner` | Confined strictly to owned tenant property |
| `general_manager` | `/dashboard`, Inventory, Front Desk, POS | `auth`, `role:general_manager` | Confined to assigned property |
| `front_desk` / `receptionist`| Front Desk, Check-in/out, Folios | `auth`, `role:front_desk` | Confined to front-office operations |
| `customer` | `/marketplace/customer/*` | `auth:customer` or marketplace session | Confined to personal bookings |

---

## 4. Financial Integrity & Transactional Safety

### 4.1 Commission & Settlement Formula
All marketplace payouts and settlements adhere strictly to the immutable formula:
$$\text{Tenant Payable Amount} = \text{Gross Booking Amount} - \text{Haula Commission} - \text{Applicable Adjustments}$$

- Recorded in `marketplace_commissions` and `tenant_settlements` tables within atomic database transactions (`DB::transaction`).
- Overlapping booking prevention: Pessimistic locking (`lockForUpdate()`) ensures that concurrent reservation attempts on the last available room cannot result in duplicate confirmations.

### 4.2 Webhook Security & Idempotency
- External payment gateway webhooks (DPO, Pesapal, Selcom, Stripe) enforce HMAC signature verification before payload processing.
- Idempotency verification: Duplicate webhook callbacks for the same transaction reference (`checkout_session_id`, `payment_reference`) are detected and acknowledged with HTTP 200 without duplicate credit application.

---

## 5. File Upload & Storage Security

1. **Validation**: All image uploads (`photos`, `cover_image`) enforce MIME type validation (`image/jpeg`, `image/png`, `image/webp`) and a maximum file size of 5 MB.
2. **Storage Location**: Uploaded destination and property photography are stored in the public disk (`storage/app/public/...`) with randomly generated UUID filenames to prevent path traversal and direct overwrite attacks.
3. **Execution Prevention**: The web server configuration prevents execution of PHP or shell scripts within public asset directories.

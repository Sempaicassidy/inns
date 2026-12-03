# Rekodi ya Marekebisho ya Cashier — Super / Mini Market (`THE INNS`)

Faili hili linakusanya marekebisho yote yaliyofanyika kwenye moduli ya **Cashier wa Super / Mini Market** (`grocery_pos` / `GroceryController` / `Grocery/POS.tsx` / `Grocery/Dashboard.tsx`) katika mfumo wa **THE INNS**, likionyesha:
1. **Wapi ulipokosea (Kabla)**
2. **Usahihi wake (Baada / Marekebisho)**
3. **Mafaili na namba za mistari / commits husika**
4. **Mambo machache yaliyoonekana bado yanahitaji uangalizi (Bonus Audit)**

---

## Muhtasari wa Commits Zilizohusika

| Commit | Maelezo Mafupi |
| :--- | :--- |
| `6688b1d` | Kuanzisha POS Terminal ya Super/Mini Market, tenant isolation, stock lock, Ledger posting (`4003`), na offline grocery sync |
| `23a10f6` | Maboresho ya UI ya POS product grid, cart badges, na marekebisho ya 80mm thermal receipt (`72mm` width & cleanup delay) |
| `8a539c0` | Kuongeza `storeCategory()` kwa cashier, `EnsureModuleAccess::roleCanAccessModule()`, na redirect sahihi ya `grocery_cashier` |
| `57b1309` | Kurekebisha majina ya columns kwenye `OfflineSyncService` (`stock_quantity`, `base_price_minor`, `status_occupancy`, `status_hk`) na fallback ya `property_id` kwenye `GroceryController::storeOrder` |
| `9aa9912` | Kuongeza Barcode Scanner (`Enter`), Grid/List view, Cash Calculator (Chenji/Bado), na `Grocery/Dashboard.tsx` |
| `0f49617` | Kuondoa link ya Hotel `Dashboard` isiyohusika kwenye sidebar ya `pos_cashier` / `cashier` (`role-navigation.ts`) |
| `40725a6` | Kuongeza field ya `Reorder Level` kwenye Quick Add SKU modal (`Grocery/POS.tsx`) |
| `ee0a668` | Kuruhusu `line_type = 'grocery'` kwenye `FolioController`, `folio_lines`, `LedgerService`, na kurekebisha key length kwenye `fiscal_invoices` |
| `315aa5e` | Kuboresha `Grocery/Dashboard.tsx` na `GroceryController::dashboard()` (full inventory, restock/edit modals, tabs 4, thermal receipt reprint) |
| `3e625c0` | Kuzuia moduli/roles zisizowashwa (`grocery_pos`) zisionekane kwenye sidebar, role switcher, na dashboards |
| *Uncommitted* | Kuongeza `property()` & `cashier()` kwenye `CashierShift.php`, `property()` kwenye `PosOrder.php`, na dynamic RBAC check ya `grocery_pos -> grocery` kwenye `EnsureModuleAccess.php` |

---

## 1. Tenant Isolation, `property_id`, Stock Lock & Accounting (`GroceryController.php`)

### 1.1 Tenant Leak & Kukosa Validation ya Stock / Open Folio (`6688b1d`)
- **Wapi Ulipokosea (Kabla):**
  - `GroceryController` ilitumia fallback hatari:
    ```php
    $property = $user->property ?? Property::first();
    $tenantId = $user->tenant_id ?? $property?->tenant_id ?? Tenant::first()?->id;
    ```
    Kama mtumiaji hana `property_id`, mfumo ungeweza kuchukua `Property::first()` au `Tenant::first()` — hivyo kuingilia data za **tenant mwingine**.
  - Kwenye `storeOrder()`:
    - `PosItem::find($itemData['item_id'])` haikuweka `where('tenant_id', $tenantId)` wala `where('department', 'grocery')`.
    - Kama bidhaa haipo au haina stock, code ilifanya `continue;` kimya kimya au kupunguza stock bila `DB::transaction` na `lockForUpdate()`.
    - `Folio::find($validated['folio_id'])` haikukagua `tenant_id` wala kama folio iko wazi (`settled`, `closed`, `cancelled`).
    - Mauzo ya grocery hayakuwa yanaingizwa kwenye General Ledger (`LedgerService`) na hayakurudisha `sale_receipt` kwenye flash session.
- **Usahihi Wake (Baada):**
  - Kutumia `$tenantId = $user->tenant_id;` pekee (bila `Tenant::first()`) na kurudisha error kama `$tenantId` haipo.
  - Kuweka `where('tenant_id', $tenantId)` na `where('department', 'grocery')` kwenye `PosItem`, `Folio`, na `Stay`.
  - Kufanya pre-check ya stock (`$stockErrors`) kabla ya muamala, kisha kufunga stock decrement na `StockMovement` ndani ya `DB::transaction` + `lockForUpdate()`.
  - Kuzuia kuchaji folio iliyofungwa (`['settled', 'closed', 'cancelled']`).
  - Kuposti Ledger (`LedgerService::post`):
    - Kama ni `room_folio`: Debit `1050` (AR), Credit `4003` (Grocery Revenue).
    - Kama ni malipo ya kaunta (`cash`, `card`, `mpesa`): Debit `LedgerService::tenderCode(...)`, Credit `4003`.
  - Kurudisha `->with('sale_receipt', [...])` kwa ajili ya risiti ya POS.

### 1.2 `property_id` kuwa `NULL` kwenye `storeOrder()` kwa Cashier (`57b1309`)
- **Wapi Ulipokosea (Kabla):**
  - Kwenye `6688b1d`, `storeOrder()` iliandika:
    ```php
    $property = $user->property;
    ```
    Kwa cashier ambaye akaunti yake ya `users` haina `property_id` moja kwa moja, `$property?->id` ilikuwa `null`, na kusababisha `PosOrder`, `StockMovement`, na `LedgerService` zisave `property_id = null`.
- **Usahihi Wake (Baada — `app/Http/Controllers/GroceryController.php` lines 738–739):**
  ```php
  $property = $user->property ?? ($tenantId ? Property::where('tenant_id', $tenantId)->first() : null);
  $propertyId = $property?->id ?? ($tenantId ? Property::where('tenant_id', $tenantId)->value('id') : null);
  ```
  Kisha kutumia `$propertyId` kwenye `StockMovement::create()`, `PosOrder::create()`, na `LedgerService::post()`.

---

## 2. Kuchaji Chumba (`Room Folio`) na Key Length ya `fiscal_invoices` (`ee0a668`)

- **Wapi Ulipokosea (Kabla):**
  1. `app/Http/Controllers/FolioController.php` (line 97 zamani): `addCharge()` ilikuwa na validation:
     ```php
     'line_type' => 'required|in:room,restaurant,bar,laundry,tour,minibar,miscellaneous,adjustment'
     ```
     Haikujumuisha `'grocery'`.
  2. Database table `folio_lines` column `line_type`: Haikuruhusu thamani ya `'grocery'` kwenye MySQL `ENUM`, hivyo cashier wa supermarket akichaji oda kwenda `Room Folio` ilitoa database error.
  3. `app/Services/LedgerService.php` (`revenueCode`): Haikuwa na `'grocery' => '4003'`, hivyo revenue ya grocery iliangukia kwenye `default => '4004'`.
  4. `database/migrations/2026_11_11_034352_create_fiscal_invoices_table.php`: `invoice_number` (`unique`), `source_type`, na `source_id` zilikuwa `string` (255 chars), na kusababisha MySQL kutoa kosa la `Specified key was too long` (`1071`).
- **Usahihi Wake (Baada):**
  - `app/Http/Controllers/FolioController.php` (line 67): Imeongezwa `,grocery` kwenye `in:...`.
  - `database/migrations/2026_11_12_090000_add_grocery_to_folio_lines_line_type.php`: Ilibadilisha `folio_lines.line_type` kuwa `VARCHAR(50) NOT NULL DEFAULT 'room'`.
  - `app/Services/LedgerService.php` (line 110): Imeongezwa `'grocery' => '4003'`.
  - `database/migrations/2026_11_11_034352_create_fiscal_invoices_table.php`: `source_type` (`50`), `source_id` (`100`), na `invoice_number` (`191`).

---

## 3. Role Routing, Middleware & Navigation ya Supermarket Cashier

### 3.1 Redirect Loop & Wrong Landing Page (`8a539c0`, `9aa9912`, `3e625c0`)
- **Wapi Ulipokosea (Kabla):**
  - Awali `grocery_cashier` / `supermarket_cashier` walipelekwa `grocery.index` (ukurasa wa Manager) au hotel `dashboard`, badala ya workspace ya Supermarket (`grocery.pos` -> kisha `grocery.dashboard`).
  - `DashboardController::index()` haikukagua kama `tenant->hasFeature('grocery_pos')` na `EnsureModuleAccess::roleCanAccessModule(...)` ni `true` kabla ya ku-redirect; kama module ilizimwa au role hairuhusiwi, ilisababisha redirect loop.
  - Kwenye `resources/js/config/role-navigation.ts`:
    - `pos_cashier` / `cashier` ilikuwa na link ya `{ name: 'Dashboard', route: 'dashboard' }` iliyowapeleka kwenye Front Desk Dashboard (`0f49617` iliondoa hii).
    - Haikuwa na link za `Super Market Dashboard` (`grocery.dashboard`) na `Super / Mini Market POS` (`grocery.pos`) zenye `feature: 'grocery_pos'`.
  - Kwenye `EnsureModuleAccess.php`: Haikuangalia dynamic RBAC (`role_has_permissions`) pale role mpya ya custom inapopewa ruhusa ya module ya `grocery`.
- **Usahihi Wake (Baada):**
  - `app/Models/User.php` (lines 178, 268):
    - `isRoleDisabledByTenantFeatures()` inazima `grocery_cashier` / `supermarket_cashier` kama `grocery_pos` haijawashwa.
    - `getRoleDashboardRoute()` inapeleka `'grocery_cashier', 'supermarket_cashier' => 'grocery.dashboard'`.
  - `app/Http/Controllers/DashboardController.php` (lines 55–71): Ina-redirect kwenda `grocery.dashboard` tu baada ya kuthibitisha `$featureOk && $moduleOk`.
  - `app/Http/Middleware/EnsureModuleAccess.php`: Iliongeza `roleCanAccessModule()` (`8a539c0`) na dynamic RBAC fallback (`'grocery_pos' => 'grocery'`).
  - `resources/js/config/role-navigation.ts`: Inatoa navigation safi za `Super Market Dashboard` (`grocery.dashboard`) na `Super / Mini Market POS` (`grocery.pos`) zikiwa zimefungwa na `feature: 'grocery_pos'`.

---

## 4. Offline Sync kwa Cashier (`app/Services/Offline/OfflineSyncService.php`)

### 4.1 Majina ya Columns Yasiyokuwepo kwenye Database (`57b1309`)
- **Wapi Ulipokosea (Kabla):**
  - Kwenye `getBootstrapData()` na `getChanges()`, queries zilikuwa zinaita columns ambazo **hazipo** kwenye tables za database:
    - `PosItem`: iliomba `track_inventory`, `current_stock` (wakati DB ina `stock_quantity`)
    - `RoomType`: iliomba `base_rate_minor`, `capacity_adults` (wakati DB ina `base_price_minor`, `max_adults`)
    - `Room`: iliomba `status`, `hk_status` (wakati DB ina `status_occupancy`, `status_hk`)
    - `RatePlan`: iliomba `rate_modifier_type`, `rate_modifier_amount` (wakati DB ina `meal_plan`)
  - Matokeo yake `/api/offline/bootstrap` na `/api/offline/changes` zilikuwa zinarudisha **HTTP 500 SQL Error**!
- **Usahihi Wake (Baada — `57b1309`):**
  - Ku-select columns halisi za database (`stock_quantity`, `base_price_minor`, `max_adults`, `status_occupancy`, `status_hk`, `meal_plan`) na kuzimapping kwenda majina yanayotegemewa na frontend IndexedDB (`current_stock`, `base_rate_minor`, `capacity_adults`, `status`, `hk_status`).
  - Kuongeza `try/catch` kwenye `OfflineSyncController` (`sync`, `bootstrap`, `changes`) ili makosa yarudishwe kwa JSON safi.

### 4.2 Offline Sales Stock, Ledger & Folio Posting (`6688b1d`)
- **Wapi Ulipokosea (Kabla):**
  - `OfflineSyncService` haikuwa na `authorizeOperationType()` kwa `grocery_cashier` / `supermarket_cashier`.
  - Mauzo ya offline ya `grocery` hayakuwa yanashusha `stock_quantity`, hayakurekodi `StockMovement`, hayakuposti `LedgerService`, na hayakuposti `FolioLine` kwa `room_folio`.
- **Usahihi Wake (Baada — `app/Services/Offline/OfflineSyncService.php` lines 163–378):**
  - Imethibitisha roles za `grocery_cashier` na `supermarket_cashier` kwenye `authorizeOperationType()`.
  - Kama `department === 'grocery'`, inashusha `stock_quantity`, inarekodi `StockMovement` (`OFFLINE-...`), inaposti Ledger (`4003`), na inaposti `FolioLine` (`line_type => 'grocery'`) ikiwa ni `room_folio`.

---

## 5. Supermarket POS Terminal & Thermal Receipt (`Grocery/POS.tsx` & `receiptPrinter.ts`)

- **Wapi Ulipokosea (Kabla):**
  1. Awali hakukuwa na POS Terminal maalum (`/grocery/pos`) — kulikuwa na modal ndogo tu ndani ya `Grocery/Index.tsx` (`6688b1d`).
  2. `resources/js/Utils/receiptPrinter.ts` (`23a10f6`): Width ya thermal receipt ilikuwa `76mm` (kubwa kidogo kwa printable area ya baadhi ya printers za 80mm na kusababisha maandishi kukatwa pembeni), na iframe iliondolewa mara moja baada ya `afterprint` kabla printer driver haijamaliza kusoma.
  3. Cashier hakuwa na uwezo wa kuongeza Category mpya akiwa kaunta (`8a539c0`).
  4. Hakukuwa na **Barcode Scanner handler**, **Grid/List view toggle**, wala **Cash Calculator (Chenji / Bado)** (`9aa9912`).
  5. Quick Add SKU modal ilikuwa na `Initial Stock Qty` na `Unit` tu (`grid-cols-2`), bila `Reorder Level` (`40725a6`).
- **Usahihi Wake (Baada):**
  - `6688b1d`: Kuunda `Grocery/POS.tsx` kamili yenye category tabs, search, cart, payment methods (`cash`, `mpesa`, `card`, `room_folio`), na `ReceiptModal`.
  - `23a10f6`: Kurekebisha thermal receipt kuwa `72mm` printable width, `@page { size: 80mm auto; margin: 0mm !important; }`, na kuchelewesha cleanup kwa `1000ms`.
  - `8a539c0`: Kuongeza `GroceryController::storeCategory()` (`POST /grocery/categories`) na modal yake.
  - `9aa9912`: Kuongeza `handleSearchKeyDown` (exact barcode/SKU au exact name match kwa `Enter`), `viewMode` (`grid`/`list`), na `cashTendered` / `changeDue` ("Chenji" / "Bado").
  - `40725a6`: Kuongeza `reorder_level` input kwenye Quick Add SKU modal (`grid-cols-3`).

---

## 6. Supermarket Cashier Dashboard (`GroceryController::dashboard` & `Grocery/Dashboard.tsx`)

- **Wapi Ulipokosea (Kabla — `9aa9912`):**
  - Dashboard ilikuwa na muhtasari tu (overview cards + top 6 items + low stock iliyokatwa kwa `take(8)` + orders 10 bila line items).
  - Cashier/Manager hakuweza kuona orodha kamili ya bidhaa zote, kufanya **Restock**, **Edit SKU**, **Add SKU**, kuona **Stock Movements**, wala **ku-reprint thermal receipt** kutokea kwenye Dashboard.
- **Usahihi Wake (Baada — `315aa5e`):**
  - `GroceryController::dashboard()` sasa inatuma `items` zote (zikiwa na `margin_pct`, `stock_valuation_minor`, `status`), `categories`, `categoryBreakdown`, `lowStockItems` zote (bila truncation), `recentOrders` 25 pamoja na line `items` zake, `recentMovements` 20, na `activeStays`.
  - `Grocery/Dashboard.tsx` imejengwa upya na tabs 4 (`overview`, `inventory`, `sales`, `movements`), modals za Add / Restock / Edit, na `ReceiptModal` ya ku-reprint thermal receipt.

---

## 7. Mabadiliko ya Models (`CashierShift.php` & `PosOrder.php` — Uncommitted)

- **Wapi Ulipokosea (Kabla):**
  - `app/Models/CashierShift.php` haikuwa na relationship za `property()` na `cashier()` (ilikuwa na `user()` na `payments()` tu).
  - `app/Models/PosOrder.php` haikuwa na relationship ya `property()`.
- **Usahihi Wake (Baada):**
  - `app/Models/CashierShift.php` (lines 42–55): Imeongezwa `property(): BelongsTo` na `cashier(): BelongsTo` (`User::class, 'user_id'`).
  - `app/Models/PosOrder.php` (lines 56–59): Imeongezwa `property(): BelongsTo`.

---

## 8. Mapungufu Madogo Yaliyobaki (Kama Unataka Kuya-fix / Kuyarekodi)

Wakati wa ukaguzi wa mwisho wa kodi iliyopo sasa hivi, mambo haya 3 bado yanaweza kuleta hitilafu ndogo na ni vyema uyarekodi au uyafix:

1. **Tofauti ya VAT 18% kati ya Online na Offline Grocery Sale:**
   - **Tatizo:** `GroceryController::storeOrder()` (line 823) inarekodi `'tax_minor' => 0` (`total_minor = subtotal`), lakini `OfflineSyncService::processPosOrder()` (lines 272–275) inakokotoa `$taxMinor = (int) round($subtotalMinor * 0.18);` kwa mauzo yote yenye catalog items — hata kama `$department === 'grocery'`.
   - **Usahihi wake:** Kama supermarket inatumia bei bila kuongeza 18% juu yake (sawa na online POS), weka `$taxMinor = $department === 'grocery' ? 0 : (int) round($subtotalMinor * 0.18);`.

2. **Double-Queueing ya Offline Sale kwenye `Grocery/POS.tsx` (lines 323–349):**
   - **Tatizo:** Kwenye `queueOfflineSale()`, mauzo yanaingizwa kwa wakati mmoja kwenye mifumo **miwili** ya offline (`queueOperation` -> `/api/offline/sync` **NA** `offlineSync.queueOfflineAction` -> `POST /grocery/orders`). Mtandao ukirudi na zote mbili zika-sync, sale moja inaweza kurekodiwa mara mbili.
   - **Usahihi wake:** Tumia mfumo mmoja tu wa offline queue (mfano `queueOperation` ya Dexie/OfflineSyncEngine pekee, yenye `order_number` ya kipekee kwa idempotency).

3. **Wigo wa `DB::transaction` kwenye `GroceryController::storeOrder()` (lines 773–880):**
   - **Tatizo:** `DB::transaction` inafunika tu stock decrement na `StockMovement` (lines 773–808), wakati `PosOrder::create()`, `PosOrderItem::create()`, `LedgerService::post()`, na `FolioLine::create()` viko **nje** ya transaction. Kosa likitokea kwenye hatua ya mwisho, stock itakuwa imeshakatwa bila oda au ledger kurekodiwa.
   - **Usahihi wake:** Funga mchakato mzima (stock decrement + `StockMovement` + `PosOrder` + `PosOrderItem` + `LedgerService` + `FolioLine`) ndani ya `DB::transaction` moja, kama ilivyofanywa kwenye `PosController::store()`.

<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\ActiveRoleController;
use App\Http\Controllers\Auth\RoleSelectionController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FolioController;
use App\Http\Controllers\FrontOfficeReportController;
use App\Http\Controllers\GroceryController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\HaulaSuperAdminMarketplaceController;
use App\Http\Controllers\HousekeepingController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ManagerNotificationController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MarketplaceCustomerController;
use App\Http\Controllers\NightAuditController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OccurrenceBookController;
use App\Http\Controllers\OwnerPortalController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatePlanController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\RoomTypeController;
use App\Http\Controllers\SaasAdminController;
use App\Http\Controllers\SpreadsheetDataEntryController;
use App\Http\Controllers\TenantInspectionController;
use App\Http\Controllers\TenantMarketplaceController;
use App\Http\Controllers\TenantRoleController;
use App\Http\Controllers\TenantSettingsController;
use App\Http\Controllers\WhatsAppController;
use App\Services\MarketplacePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [MarketplaceController::class, 'index'])->name('home');

Route::get('/request-demo', function () {
    return redirect('/#request-demo');
})->name('request-demo');

Route::get('/demo', function () {
    return redirect('/#request-demo');
});

// PWA Assets (Web Manifest & Service Worker)
Route::get('/manifest.webmanifest', function () {
    return response()->file(public_path('manifest.webmanifest'), [
        'Content-Type' => 'application/manifest+json',
        'Cache-Control' => 'public, max-age=3600',
    ]);
});

Route::get('/sw.js', function () {
    return response()->file(public_path('sw.js'), [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache',
    ]);
});

// Logo & Static Asset Fallbacks for Production / cPanel Deployment
Route::get('/logo.png', function () {
    $path = public_path('logo.png');
    if (! file_exists($path)) {
        $path = base_path('logo.png');
    }

    return file_exists($path) ? response()->file($path, ['Content-Type' => 'image/png']) : abort(404);
});

Route::get('/images/logo.png', function () {
    $path = public_path('images/logo.png');
    if (! file_exists($path)) {
        $path = public_path('logo.png');
    }

    return file_exists($path) ? response()->file($path, ['Content-Type' => 'image/png']) : abort(404);
});

Route::get('/inns/logo.png', function () {
    $path = public_path('logo.png');

    return file_exists($path) ? response()->file($path, ['Content-Type' => 'image/png']) : abort(404);
});

Route::get('/inns/images/{file}', function ($file) {
    $path = public_path('images/'.$file);

    return file_exists($path) ? response()->file($path) : abort(404);
})->where('file', '.*');

Route::get('/inns/build/assets/{file}', function ($file) {
    $path = public_path('build/assets/'.$file);

    return file_exists($path) ? response()->file($path) : abort(404);
})->where('file', '.*');

// ==========================================
// THE INNS — GLOBAL HOTEL BOOKING MARKETPLACE
// ==========================================
Route::prefix('marketplace')->name('marketplace.')->group(function () {
    // Public Discovery & Booking
    Route::get('/', [MarketplaceController::class, 'index'])->name('index');
    Route::get('/search', [MarketplaceController::class, 'search'])->name('search');
    Route::get('/hotels/{slug}', [MarketplaceController::class, 'show'])->name('hotel');
    Route::get('/hotel/{slug}', [MarketplaceController::class, 'show'])->name('hotel.alias');
    Route::get('/hotels/{slug}/room-selection', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'))->name('hotels.room-selection');
    Route::get('/hotel/{slug}/room-selection', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'))->name('hotel.room-selection');
    Route::get('/hotels/{slug}/rooms', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'))->name('hotels.rooms');
    Route::get('/hotel/{slug}/rooms', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'))->name('hotel.rooms');
    Route::get('/hotels/{listing}/rooms/{roomType}', [MarketplaceController::class, 'roomDetails'])->name('room');
    Route::get('/hotel/{listing}/rooms/{roomType}', [MarketplaceController::class, 'roomDetails'])->name('room.alias');
    Route::get('/checkout', [MarketplaceController::class, 'checkout'])->name('checkout');
    Route::post('/checkout/hold', [MarketplaceController::class, 'initiatePayment'])->name('checkout.hold');
    Route::post('/checkout/pay', [MarketplaceController::class, 'processPayment'])->name('checkout.pay');
    Route::get('/checkout/status/{transactionRef}', [MarketplaceController::class, 'checkStatus'])->name('checkout.status');
    Route::post('/checkout/verify-pin', [MarketplaceController::class, 'verifyPin'])->name('checkout.verify-pin');
    Route::post('/checkout/cancel', [MarketplaceController::class, 'cancelPayment'])->name('checkout.cancel');
    Route::get('/booking/confirmation/{refNo}', [MarketplaceController::class, 'confirmation'])->name('confirmation');
    Route::get('/support', [MarketplaceController::class, 'support'])->name('support');

    // Customer Portal & Authentication
    Route::get('/customer/register', [MarketplaceCustomerController::class, 'showRegister'])->name('customer.register');
    Route::post('/customer/register', [MarketplaceCustomerController::class, 'register'])->name('customer.register.post');
    Route::get('/customer/login', [MarketplaceCustomerController::class, 'showLogin'])->name('customer.login');
    Route::post('/customer/login', [MarketplaceCustomerController::class, 'login'])->name('customer.login.post');
    Route::post('/customer/logout', [MarketplaceCustomerController::class, 'logout'])->name('customer.logout');
    Route::get('/customer/bookings', [MarketplaceCustomerController::class, 'bookings'])->name('customer.bookings');
    Route::post('/customer/bookings/{refNo}/cancel', [MarketplaceCustomerController::class, 'cancelBooking'])->name('customer.cancel');
});

// Trusted Payment Webhook Endpoint
Route::post('/api/marketplace/payments/webhook', function (Request $request) {
    $service = app(MarketplacePaymentService::class);
    $provider = $request->input('provider', 'simulation');
    $payload = $request->all();
    $signature = $request->header('X-Marketplace-Signature') ?? $request->input('signature');
    $result = $service->processPaymentWebhook($provider, $payload, $signature);

    return response()->json($result, $result['success'] ? 200 : 422);
})->name('marketplace.webhook');

// Root aliases & convenience redirects
Route::get('/hotels/{slug}', fn ($slug) => redirect()->route('marketplace.hotel', ['slug' => $slug]));
Route::get('/hotel/{slug}', fn ($slug) => redirect()->route('marketplace.hotel', ['slug' => $slug]));
Route::get('/hotels/{slug}/room-selection', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'));
Route::get('/hotel/{slug}/room-selection', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'));
Route::get('/hotels/{slug}/rooms', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'));
Route::get('/hotel/{slug}/rooms', fn ($slug) => redirect()->to(route('marketplace.hotel', ['slug' => $slug]).'#room-selection'));
Route::get('/checkout', fn (Illuminate\Http\Request $request) => redirect()->to(route('marketplace.checkout', $request->query())));
Route::get('/checkout/status/{transactionRef}', fn ($transactionRef) => redirect()->route('marketplace.checkout.status', ['transactionRef' => $transactionRef]));
Route::get('/booking/confirmation/{refNo}', fn ($refNo) => redirect()->route('marketplace.confirmation', ['refNo' => $refNo]));

Route::middleware(['auth', 'verified', 'tenant.isolation'])->group(function () {
    // 1. Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 1.01 Hotel Owner Executive Portal & Chain of Command
    Route::get('/owner', [OwnerPortalController::class, 'index'])->name('owner.index');
    Route::get('/owner/reports/export', [OwnerPortalController::class, 'exportReport'])->name('owner.reports.export');
    Route::post('/owner/directives', [OwnerPortalController::class, 'storeDirective'])->name('owner.directives.store');
    Route::put('/owner/directives/{directive}', [OwnerPortalController::class, 'updateDirective'])->name('owner.directives.update');
    Route::delete('/owner/directives/{directive}', [OwnerPortalController::class, 'deleteDirective'])->name('owner.directives.destroy');
    Route::post('/owner/requisitions/{requisition}/approve', [OwnerPortalController::class, 'approveRequisition'])->name('owner.requisitions.approve');
    Route::post('/owner/requisitions/{requisition}/reject', [OwnerPortalController::class, 'rejectRequisition'])->name('owner.requisitions.reject');
    Route::post('/owner/properties/{property}/target', [OwnerPortalController::class, 'updateBranchTarget'])->name('owner.properties.target');
    Route::post('/owner/drawings', [OwnerPortalController::class, 'recordDrawing'])->name('owner.drawings.store');
    Route::post('/owner/inspect/{property}', [OwnerPortalController::class, 'inspectBranch'])->name('owner.inspect');
    Route::post('/owner/inspect-leave', [OwnerPortalController::class, 'leaveInspectBranch'])->name('owner.inspect.leave');

    // 1.02 Hotel Owner Marketplace Performance & Listing Management
    Route::get('/owner/marketplace', [TenantMarketplaceController::class, 'dashboard'])->name('owner.marketplace.index');
    Route::post('/owner/marketplace/listing', [TenantMarketplaceController::class, 'updateListing'])->name('owner.marketplace.listing.update');
    Route::post('/owner/marketplace/payouts', [TenantMarketplaceController::class, 'requestPayout'])->name('owner.marketplace.payouts.store');

    // Manager Chain of Command Actions
    Route::post('/manager/requisitions', [DashboardController::class, 'storeRequisition'])->name('manager.requisitions.store');
    Route::post('/manager/directives/{directive}/acknowledge', [DashboardController::class, 'acknowledgeDirective'])->name('manager.directives.acknowledge');

    // 2. Room Availability Gantt Calendar
    Route::middleware(['tenant.feature:calendar', 'module.access:front_office'])->group(function () {
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
        Route::post('/calendar/block-room', [CalendarController::class, 'blockRoom'])->name('calendar.block-room');
        Route::post('/calendar/unblock-room', [CalendarController::class, 'unblockRoom'])->name('calendar.unblock-room');
    });

    // 3. Reservations & Front Desk
    Route::middleware(['tenant.feature:reservations', 'module.access:front_office'])->group(function () {
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/create', [ReservationController::class, 'index'])->name('reservations.create');
        Route::get('/reservations/check-in', [ReservationController::class, 'index'])->name('reservations.checkin');
        Route::get('/reservations/check-out', [ReservationController::class, 'index'])->name('reservations.checkout');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::post('/reservations/{reservation}/check-in', [ReservationController::class, 'checkIn'])->name('reservations.check-in');
        Route::post('/reservations/{reservation}/check-out', [ReservationController::class, 'checkOut'])->name('reservations.check-out');
        Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
        Route::match(['put', 'patch'], '/reservations/{reservation}', [ReservationController::class, 'update'])->name('reservations.update');

        // 3.01 Rate Plans & Meal Basis Management
        Route::get('/rate-plans', [RatePlanController::class, 'index'])->name('rate-plans.index');
        Route::post('/rate-plans', [RatePlanController::class, 'store'])->name('rate-plans.store');
        Route::match(['put', 'patch'], '/rate-plans/{ratePlan}', [RatePlanController::class, 'update'])->name('rate-plans.update');
        Route::delete('/rate-plans/{ratePlan}', [RatePlanController::class, 'destroy'])->name('rate-plans.destroy');

        // 3.02 Room Types Management
        Route::get('/room-types', [RoomTypeController::class, 'index'])->name('room-types.index');
        Route::post('/room-types', [RoomTypeController::class, 'store'])->name('room-types.store');
        Route::match(['put', 'patch'], '/room-types/{roomType}', [RoomTypeController::class, 'update'])->name('room-types.update');
        Route::delete('/room-types/{roomType}', [RoomTypeController::class, 'destroy'])->name('room-types.destroy');
    });

    // 3.1 Guest Portal & CRM
    Route::middleware(['tenant.feature:guests', 'module.access:front_office'])->group(function () {
        Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
        Route::get('/guest-portal', [GuestController::class, 'index'])->name('guest-portal.index');
        Route::get('/guest-requests', [GuestController::class, 'index'])->name('guest.requests.index');
        Route::post('/guests', [GuestController::class, 'store'])->name('guests.store');
        Route::match(['put', 'patch'], '/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');
        Route::delete('/guests/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
    });

    // 4. Folios & Billing
    Route::middleware(['tenant.feature:folios', 'module.access:front_office'])->group(function () {
        Route::get('/folios', [FolioController::class, 'index'])->name('folios.index');
        Route::get('/folios/{folio}', [FolioController::class, 'show'])->name('folios.show');
        Route::post('/folios/{folio}/charges', [FolioController::class, 'addCharge'])->name('folios.charges.store');
        Route::post('/folios/{folio}/payments', [FolioController::class, 'addPayment'])->name('folios.payments.store');
    });

    // 5. Housekeeping & Rooms
    Route::middleware(['tenant.feature:housekeeping', 'module.access:housekeeping'])->group(function () {
        Route::get('/housekeeping', [HousekeepingController::class, 'index'])->name('housekeeping.index');
        Route::get('/housekeeping/status', [HousekeepingController::class, 'index'])->name('housekeeping.status');
        Route::post('/housekeeping/rooms', [HousekeepingController::class, 'storeRoom'])->name('housekeeping.rooms.store');
        Route::post('/housekeeping/rooms/{room}/status', [HousekeepingController::class, 'updateRoomStatus'])->name('housekeeping.rooms.status');
        Route::delete('/housekeeping/rooms/{room}', [HousekeepingController::class, 'destroyRoom'])->name('housekeeping.rooms.destroy');
        Route::post('/housekeeping/tasks', [HousekeepingController::class, 'createTask'])->name('housekeeping.tasks.store');
        Route::post('/housekeeping/tasks/{task}/status', [HousekeepingController::class, 'updateTaskStatus'])->name('housekeeping.tasks.status');
    });

    // 5c. Security Occurrence Book (O.B.)
    Route::get('/security/occurrence-book', [OccurrenceBookController::class, 'index'])->name('security.ob.index');
    Route::post('/security/occurrence-book', [OccurrenceBookController::class, 'store'])->name('security.ob.store');
    Route::post('/security/occurrence-book/{entry}/amend', [OccurrenceBookController::class, 'amend'])->name('security.ob.amend');

    // 5b. Maintenance Tracking
    Route::middleware(['tenant.feature:maintenance', 'module.access:maintenance'])->group(function () {
        Route::get('/maintenance', [HousekeepingController::class, 'index'])->name('maintenance.index');
    });

    // 6. POS Restaurant Manager Portal & Report (Dedicated Independent Module)
    Route::middleware(['tenant.feature:restaurant_pos', 'module.access:restaurant_pos'])->group(function () {
        Route::get('/restaurant', [RestaurantController::class, 'index'])->name('restaurant.index');
        Route::post('/restaurant/items', [RestaurantController::class, 'storeItem'])->name('restaurant.items.store');
        Route::match(['put', 'patch'], '/restaurant/items/{item}', [RestaurantController::class, 'updateItem'])->name('restaurant.items.update');
        Route::post('/restaurant/items/{item}/toggle-availability', [RestaurantController::class, 'toggleAvailability'])->name('restaurant.items.toggle');
        Route::post('/restaurant/categories', [RestaurantController::class, 'storeCategory'])->name('restaurant.categories.store');
        Route::post('/restaurant/orders/{order}/status', [RestaurantController::class, 'updateOrderStatus'])->name('restaurant.orders.status');

        // 6b. Waitstaff & Cashier POS Terminal
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.store');
        Route::post('/pos/order-store', [PosController::class, 'store'])->name('pos.orders.store');
    });

    // 6c. POS Grocery & Retail Minimart Management (Manager Portal & Counter Sales)
    Route::middleware(['tenant.feature:grocery_pos', 'module.access:grocery_pos'])->group(function () {
        Route::get('/grocery', [GroceryController::class, 'index'])->name('grocery.index');
        Route::get('/grocery/dashboard', [GroceryController::class, 'dashboard'])->name('grocery.dashboard');
        Route::get('/grocery/pos', [GroceryController::class, 'pos'])->name('grocery.pos');
        Route::post('/grocery/categories', [GroceryController::class, 'storeCategory'])->name('grocery.categories.store');
        Route::post('/grocery/items', [GroceryController::class, 'storeItem'])->name('grocery.items.store');
        Route::match(['put', 'patch'], '/grocery/items/{item}', [GroceryController::class, 'updateItem'])->name('grocery.items.update');
        Route::delete('/grocery/items/{item}', [GroceryController::class, 'destroyItem'])->name('grocery.items.destroy');
        Route::post('/grocery/items/{item}/restock', [GroceryController::class, 'restock'])->name('grocery.items.restock');
        Route::post('/grocery/items/{item}/toggle-availability', [GroceryController::class, 'toggleAvailability'])->name('grocery.items.toggle');
        Route::post('/grocery/orders', [GroceryController::class, 'storeOrder'])->name('grocery.orders.store');
    });

    // 7. Hotel Accounting & Financial Engine
    Route::middleware(['tenant.feature:accounting', 'module.access:accounting'])->group(function () {
        Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::post('/accounting/expenses', [AccountingController::class, 'storeExpense'])->name('accounting.expenses.store');
        Route::post('/accounting/expenses/{expense}/approve', [AccountingController::class, 'approveExpense'])->name('accounting.expenses.approve');
        Route::get('/accounting/transactions', [AccountingController::class, 'transactions'])->name('accounting.transactions');
        Route::get('/accounting/refunds', [AccountingController::class, 'refunds'])->name('accounting.refunds');
        Route::get('/accounting/cashbook', [AccountingController::class, 'cashbook'])->name('accounting.cashbook');
        Route::get('/accounting/invoices/customer', [AccountingController::class, 'customerInvoices'])->name('accounting.invoices.customer');
        Route::get('/accounting/invoices/supplier', [AccountingController::class, 'supplierInvoices'])->name('accounting.invoices.supplier');
        Route::get('/accounting/credit-notes', [AccountingController::class, 'creditNotes'])->name('accounting.credit-notes');
        Route::get('/accounting/ar', [AccountingController::class, 'receivables'])->name('accounting.ar');
        Route::get('/accounting/ap', [AccountingController::class, 'payables'])->name('accounting.ap');
        Route::get('/accounting/customer-balances', [AccountingController::class, 'customerBalances'])->name('accounting.customer-balances');
        Route::get('/accounting/supplier-balances', [AccountingController::class, 'supplierBalances'])->name('accounting.supplier-balances');
        Route::get('/accounting/chart-of-accounts', [AccountingController::class, 'chartOfAccounts'])->name('accounting.chart-of-accounts');
        Route::get('/accounting/journals', [AccountingController::class, 'journals'])->name('accounting.journals');
        Route::get('/accounting/trial-balance', [AccountingController::class, 'trialBalance'])->name('accounting.trial-balance');
        Route::get('/accounting/statements', [AccountingController::class, 'statements'])->name('accounting.statements');
        Route::get('/accounting/bank-accounts', [AccountingController::class, 'bankAccounts'])->name('accounting.bank-accounts');
        Route::get('/accounting/bank-transactions', [AccountingController::class, 'bankTransactions'])->name('accounting.bank-transactions');
        Route::get('/accounting/bank-reconciliation', [AccountingController::class, 'bankReconciliation'])->name('accounting.bank-reconciliation');
        Route::get('/accounting/cash-reconciliation', [AccountingController::class, 'cashReconciliation'])->name('accounting.cash-reconciliation');
        Route::get('/accounting/reports/pnl', [AccountingController::class, 'reportPnl'])->name('accounting.reports.pnl');
        Route::get('/accounting/reports/balance-sheet', [AccountingController::class, 'reportBalanceSheet'])->name('accounting.reports.balance-sheet');
        Route::get('/accounting/reports/cash-flow', [AccountingController::class, 'reportCashFlow'])->name('accounting.reports.cash-flow');
        Route::get('/accounting/reports/revenue', [AccountingController::class, 'reportRevenue'])->name('accounting.reports.revenue');
        Route::get('/accounting/reports/expenses', [AccountingController::class, 'reportExpenses'])->name('accounting.reports.expenses');
        Route::get('/accounting/reports/tax', [AccountingController::class, 'reportTax'])->name('accounting.reports.tax');
        Route::get('/accounting/approvals/expenses', [AccountingController::class, 'approvalsExpenses'])->name('accounting.approvals.expenses');
        Route::get('/accounting/approvals/payments', [AccountingController::class, 'approvalsPayments'])->name('accounting.approvals.payments');
        Route::get('/accounting/approvals/journals', [AccountingController::class, 'approvalsJournals'])->name('accounting.approvals.journals');
    });

    // 8. HR & Staff Management
    Route::middleware(['tenant.feature:hr_payroll', 'can.hr', 'module.access:hr_payroll'])->group(function () {
        Route::get('/hr', [HrController::class, 'index'])->name('hr.index');
        Route::post('/hr/employees', [HrController::class, 'storeEmployee'])->name('hr.employees.store');
        Route::put('/hr/employees/{id}', [HrController::class, 'updateEmployee'])->name('hr.employees.update');
        Route::delete('/hr/employees/{id}', [HrController::class, 'destroyEmployee'])->name('hr.employees.destroy');
        Route::post('/hr/employees/{id}/resend-verification', [HrController::class, 'resendVerificationEmail'])->name('hr.employees.resend_verification');
        Route::post('/hr/shifts', [HrController::class, 'assignShift'])->name('hr.shifts.store');
        Route::post('/hr/schedules', [HrController::class, 'assignShift'])->name('hr.schedules.store');
        Route::delete('/hr/shifts/{id}', [HrController::class, 'destroyShift'])->name('hr.shifts.destroy');
        Route::post('/hr/attendance', [HrController::class, 'recordAttendance'])->name('hr.attendance.store');
        Route::post('/hr/leaves', [HrController::class, 'storeLeave'])->name('hr.leaves.store');
        Route::put('/hr/leaves/{id}/status', [HrController::class, 'updateLeaveStatus'])->name('hr.leaves.update_status');
        Route::post('/hr/payrolls/generate', [HrController::class, 'generatePayroll'])->name('hr.payrolls.generate');
        Route::put('/hr/payrolls/{id}/status', [HrController::class, 'updatePayrollStatus'])->name('hr.payrolls.update_status');
        Route::post('/hr/disciplinary', [HrController::class, 'storeDisciplinary'])->name('hr.disciplinary.store');
    });

    // 9. Central Store & Warehouse Inventory Management (Manager Portal & Requisition)
    Route::middleware(['tenant.feature:inventory', 'module.access:inventory'])->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/items', [InventoryController::class, 'storeItem'])->name('inventory.items.store');
        Route::match(['put', 'patch'], '/inventory/items/{item}', [InventoryController::class, 'updateItem'])->name('inventory.items.update');
        Route::delete('/inventory/items/{item}', [InventoryController::class, 'destroyItem'])->name('inventory.items.destroy');
        Route::post('/inventory/receive', [InventoryController::class, 'receiveStock'])->name('inventory.receive');
        Route::post('/inventory/issue', [InventoryController::class, 'issueStock'])->name('inventory.issue');
        Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock'])->name('inventory.adjust');
    });

    // 10. Manager Executive Reports & Analytics
    Route::middleware(['tenant.feature:hotel_reports', 'module.access:executive_reports'])->group(function () {
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportsController::class, 'exportReport'])->name('reports.export');
    });

    // 10-FO. Front Office Shift Progress Reports (Receptionist Operational Reporting)
    Route::middleware(['tenant.feature:front_office_reports', 'module.access:front_office'])->group(function () {
        Route::get('/front-office/reports', [FrontOfficeReportController::class, 'index'])->name('front-office.reports.index');
        Route::post('/front-office/reports', [FrontOfficeReportController::class, 'store'])->name('front-office.reports.store');
    });

    // 10a. Manager Automated Notifications (SMS, WhatsApp, Email & Scheduled Morning Reports)
    Route::middleware(['tenant.feature:manager_alerts', 'module.access:manager_alerts'])->group(function () {
        Route::get('/manager-notifications', [ManagerNotificationController::class, 'index'])->name('manager.notifications.index');
        Route::post('/manager-notifications/settings', [ManagerNotificationController::class, 'updateSettings'])->name('manager.notifications.settings.update');
        Route::post('/manager-notifications/send-test-report', [ManagerNotificationController::class, 'sendTestReport'])->name('manager.notifications.test-report');
        Route::post('/manager-notifications/send-test-reservation', [ManagerNotificationController::class, 'sendTestReservationAlert'])->name('manager.notifications.test-reservation');
    });

    // 10. WhatsApp Guest Messaging & API Settings
    Route::middleware(['tenant.feature:whatsapp_sms', 'module.access:whatsapp_sms'])->group(function () {
        Route::get('/whatsapp', [WhatsAppController::class, 'index'])->name('whatsapp.index');
        Route::post('/whatsapp/settings', [WhatsAppController::class, 'updateSettings'])->name('whatsapp.settings.update');
        Route::post('/whatsapp/send', [WhatsAppController::class, 'sendManualMessage'])->name('whatsapp.send');
    });

    // 10b. In-App System Notifications Hub & PWA Push API
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-latest', [NotificationController::class, 'unreadLatest'])->name('notifications.unread-latest');
    Route::get('/notifications/{notification}/go', [NotificationController::class, 'go'])->name('notifications.go');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::post('/notifications/clear-all', [NotificationController::class, 'clearAll'])->name('notifications.clear-all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // 11. SaaS Admin & Centralized Ecosystem (Platform Super Admin only)
    Route::middleware('saas.admin')->group(function () {
        Route::get('/saas-admin', [SaasAdminController::class, 'index'])->name('saas-admin.index');
        Route::post('/saas-admin/tenants', [SaasAdminController::class, 'storeTenant'])->name('saas-admin.tenants.store');
        Route::put('/saas-admin/tenants/{tenant}', [SaasAdminController::class, 'updateTenantDetails'])->name('saas-admin.tenants.update');
        Route::put('/saas-admin/tenants/{tenant}/features', [SaasAdminController::class, 'updateTenantFeatures'])->name('saas-admin.tenants.features.update');
        Route::delete('/saas-admin/tenants/{tenant}', [SaasAdminController::class, 'destroyTenant'])->name('saas-admin.tenants.destroy');
        Route::get('/saas-admin/tenants/{tenant}/module-counts', [SaasAdminController::class, 'getTenantModuleCounts'])->name('saas-admin.tenants.module-counts');
        Route::post('/saas-admin/tenants/{tenant}/clear-module-data', [SaasAdminController::class, 'clearTenantModuleData'])->name('saas-admin.tenants.clear-module-data');
        Route::post('/saas-admin/tenants/{tenant}/toggle', [SaasAdminController::class, 'toggleTenantStatus'])->name('saas-admin.tenants.toggle');
        Route::post('/saas-admin/tenants/{tenant}/impersonate', [SaasAdminController::class, 'impersonateTenant'])->name('saas-admin.tenants.impersonate');
        Route::post('/saas-admin/impersonate/leave', [SaasAdminController::class, 'leaveImpersonation'])->name('saas-admin.impersonate.leave');

        // Super Admin Global Tenant Monitoring, Inspection & Audit Center
        Route::get('/saas-admin/inspection', [TenantInspectionController::class, 'index'])->name('saas-admin.inspection.index');
        Route::get('/saas-admin/inspection/timeline', [TenantInspectionController::class, 'timeline'])->name('saas-admin.inspection.timeline');
        Route::get('/saas-admin/inspection/financials', [TenantInspectionController::class, 'financials'])->name('saas-admin.inspection.financials');
        Route::get('/saas-admin/inspection/{tenant}', [TenantInspectionController::class, 'show'])->name('saas-admin.inspection.show');
        Route::post('/saas-admin/inspection/{tenant}/session/start', [TenantInspectionController::class, 'startSession'])->name('saas-admin.inspection.session.start');
        Route::post('/saas-admin/inspection/session/{session}/end', [TenantInspectionController::class, 'endSession'])->name('saas-admin.inspection.session.end');
        Route::get('/saas-admin/inspection/{tenant}/export', [TenantInspectionController::class, 'exportReport'])->name('saas-admin.inspection.export');

        // SaaS Billing, Quotations, Invoices, Payments, Receipts
        Route::post('/saas-admin/quotations', [SaasAdminController::class, 'storeQuotation'])->name('saas-admin.quotations.store');
        Route::post('/saas-admin/quotations/{quotation}/convert', [SaasAdminController::class, 'convertQuotationToInvoice'])->name('saas-admin.quotations.convert');
        Route::post('/saas-admin/invoices', [SaasAdminController::class, 'storeInvoice'])->name('saas-admin.invoices.store');
        Route::post('/saas-admin/payments', [SaasAdminController::class, 'recordPayment'])->name('saas-admin.payments.store');
        Route::post('/saas-admin/payments/{payment}/verify', [SaasAdminController::class, 'verifyPayment'])->name('saas-admin.payments.verify');

        // SaaS Contracts
        Route::post('/saas-admin/contracts', [SaasAdminController::class, 'storeContract'])->name('saas-admin.contracts.store');
        Route::post('/saas-admin/contracts/{contract}/sign', [SaasAdminController::class, 'signContract'])->name('saas-admin.contracts.sign');

        // Financial SMS & Messaging
        Route::post('/saas-admin/sms/issue', [SaasAdminController::class, 'issueSms'])->name('saas-admin.sms.issue');
        Route::post('/saas-admin/sms/provider', [SaasAdminController::class, 'updateSmsProvider'])->name('saas-admin.sms.provider.update');
        Route::post('/saas-admin/sms/test', [SaasAdminController::class, 'testSmsProvider'])->name('saas-admin.sms.test');
        Route::post('/saas-admin/sms/owner-report/preview', [SaasAdminController::class, 'previewOwnerReportSms'])->name('saas-admin.sms.owner-report.preview');
        Route::post('/saas-admin/sms/owner-report/send', [SaasAdminController::class, 'sendOwnerReportSms'])->name('saas-admin.sms.owner-report.send');

        // WhatsApp
        Route::post('/saas-admin/whatsapp/settings', [SaasAdminController::class, 'updateWhatsAppSettings'])->name('saas-admin.whatsapp.settings.update');
        Route::post('/saas-admin/whatsapp/test', [SaasAdminController::class, 'testWhatsAppMessage'])->name('saas-admin.whatsapp.test');

        // Notices & System Health
        Route::post('/saas-admin/notices/broadcast', [SaasAdminController::class, 'sendNotice'])->name('saas-admin.notices.broadcast');
        Route::post('/saas-admin/system/clear-cache', [SaasAdminController::class, 'clearSystemCache'])->name('saas-admin.system.clear-cache');

        // Users & Roles Management
        Route::post('/saas-admin/users', [SaasAdminController::class, 'storeGlobalUser'])->name('saas-admin.users.store');
        Route::put('/saas-admin/users/{user}', [SaasAdminController::class, 'updateGlobalUser'])->name('saas-admin.users.update');
        Route::delete('/saas-admin/users/{user}', [SaasAdminController::class, 'destroyGlobalUser'])->name('saas-admin.users.destroy');
        Route::post('/saas-admin/users/{user}/toggle', [SaasAdminController::class, 'toggleUserStatus'])->name('saas-admin.users.toggle');

        // Website CMS settings
        Route::post('/saas-admin/cms/update', [SaasAdminController::class, 'updateCmsSettings'])->name('saas-admin.cms.update');

        // Haula Super Admin Marketplace Control Center & Commission Ecosystem
        Route::get('/saas-admin/marketplace', [HaulaSuperAdminMarketplaceController::class, 'index'])->name('saas-admin.marketplace.index');
        Route::post('/saas-admin/marketplace/listings/{id}/approve', [HaulaSuperAdminMarketplaceController::class, 'approveListing'])->name('saas-admin.marketplace.listings.approve');
        Route::post('/saas-admin/marketplace/commission-rules', [HaulaSuperAdminMarketplaceController::class, 'storeCommissionRule'])->name('saas-admin.marketplace.commission-rules.store');
        Route::post('/saas-admin/marketplace/payouts/{id}/approve', [HaulaSuperAdminMarketplaceController::class, 'approvePayout'])->name('saas-admin.marketplace.payouts.approve');
        Route::post('/saas-admin/marketplace/reservations/{id}/refund', [HaulaSuperAdminMarketplaceController::class, 'processRefund'])->name('saas-admin.marketplace.reservations.refund');
        Route::post('/saas-admin/marketplace/destinations', [HaulaSuperAdminMarketplaceController::class, 'storeDestination'])->name('saas-admin.marketplace.destinations.store');
        Route::post('/saas-admin/marketplace/destinations/{id}', [HaulaSuperAdminMarketplaceController::class, 'updateDestination'])->name('saas-admin.marketplace.destinations.update');
        Route::delete('/saas-admin/marketplace/destinations/{id}', [HaulaSuperAdminMarketplaceController::class, 'destroyDestination'])->name('saas-admin.marketplace.destinations.destroy');
        Route::post('/saas-admin/marketplace/destinations/{id}/toggle', [HaulaSuperAdminMarketplaceController::class, 'toggleDestination'])->name('saas-admin.marketplace.destinations.toggle');
    });

    // 12. Night Audit
    Route::get('/night-audit', [NightAuditController::class, 'index'])->name('night-audit.index');
    Route::post('/night-audit/run', [NightAuditController::class, 'runAudit'])->name('night-audit.run');

    // 13. SaaS Branch / Property Management & Switcher
    Route::middleware('tenant.feature:multi_branch')->group(function () {
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::patch('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');
        Route::post('/branches/{branch}/switch', [BranchController::class, 'switchBranch'])->name('branches.switch');
    });

    // 14. Manager Hotel Identity, Receipt & System Branding Settings
    Route::middleware('tenant.feature:branding_settings')->group(function () {
        Route::get('/settings/tenant', [TenantSettingsController::class, 'edit'])->name('tenant.settings');
        Route::post('/settings/tenant', [TenantSettingsController::class, 'update'])->name('tenant.settings.update');
        Route::get('/settings/tenant/module-counts', [TenantSettingsController::class, 'getModuleCounts'])->name('tenant.settings.module-counts');
        Route::post('/settings/tenant/clear-module-data', [TenantSettingsController::class, 'clearModuleData'])->name('tenant.settings.clear-module-data');
        Route::post('/settings/tenant/test-vfd', [TenantSettingsController::class, 'testVfd'])->name('tenant.settings.test-vfd');
    });

    // 14b. Dynamic Staff Roles & Permission Management (RBAC)
    Route::get('/settings/roles', [TenantRoleController::class, 'index'])->name('tenant.roles.index');
    Route::post('/settings/roles', [TenantRoleController::class, 'store'])->name('tenant.roles.store');
    Route::put('/settings/roles/{id}', [TenantRoleController::class, 'update'])->name('tenant.roles.update');
    Route::post('/settings/roles/{id}/permissions', [TenantRoleController::class, 'syncPermissions'])->name('tenant.roles.permissions');
    Route::post('/settings/roles/{id}/duplicate', [TenantRoleController::class, 'duplicate'])->name('tenant.roles.duplicate');
    Route::post('/settings/roles/{id}/toggle', [TenantRoleController::class, 'toggle'])->name('tenant.roles.toggle');
    Route::post('/settings/roles/{id}/assign-staff', [TenantRoleController::class, 'assignStaff'])->name('tenant.roles.assign-staff');
    Route::delete('/settings/roles/{id}', [TenantRoleController::class, 'destroy'])->name('tenant.roles.destroy');

    // 15. Universal Spreadsheet CSV Data Entry (Importer & Exporter)
    Route::middleware('module.access:data_entry')->group(function () {
        Route::get('/data-entry', [SpreadsheetDataEntryController::class, 'index'])->name('data-entry.index');
        Route::get('/data-entry/template/{type}', [SpreadsheetDataEntryController::class, 'downloadTemplate'])->name('data-entry.template');
        Route::get('/data-entry/export/{type}', [SpreadsheetDataEntryController::class, 'exportCsv'])->name('data-entry.export');
        Route::post('/data-entry/import/{type}', [SpreadsheetDataEntryController::class, 'importCsv'])->name('data-entry.import');
        Route::post('/data-entry/batch-save/{type}', [SpreadsheetDataEntryController::class, 'batchSave'])->name('data-entry.batch-save');
    });

    // Profile Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Active Workspace Role Switching (multi-role users)
    Route::post('/active-role/switch', [ActiveRoleController::class, 'switch'])->name('active-role.switch');

    // Role Selection (for multi-role users)
    Route::get('/select-role', [RoleSelectionController::class, 'show'])->name('role.select');
    Route::post('/select-role', [RoleSelectionController::class, 'select'])->name('role.select.post');
});

require __DIR__.'/auth.php';

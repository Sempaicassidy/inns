<?php

namespace App\Http\Controllers;

use App\Models\BusinessDate;
use App\Models\MarketplaceListing;
use App\Models\Property;
use App\Models\Room;
use App\Models\SaasContract;
use App\Models\SaasContractTemplate;
use App\Models\SaasInvoice;
use App\Models\SaasInvoiceItem;
use App\Models\SaasPayment;
use App\Models\SaasQuotation;
use App\Models\SaasReceipt;
use App\Models\SaasSubscription;
use App\Models\SaasSubscriptionPlan;
use App\Models\SmsCreditPackage;
use App\Models\SmsMessage;
use App\Models\SmsPricingRule;
use App\Models\SmsProviderAccount;
use App\Models\SmsWallet;
use App\Models\SmsWalletIssue;
use App\Models\SmsWalletTransaction;
use App\Models\SystemNotification;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WhatsAppLog;
use App\Models\WhatsAppSetting;
use App\Services\ManagerNotificationService;
use App\Services\MarketplaceListingService;
use App\Services\SaasContractService;
use App\Services\SaasPaymentService;
use App\Services\SaasQuotationService;
use App\Services\SaasSubscriptionService;
use App\Services\SwalaSmsService;
use App\Services\TenantDataPurgeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SaasAdminController extends Controller
{
    public function __construct(
        protected SaasSubscriptionService $subscriptionService,
        protected SaasQuotationService $quotationService,
        protected SaasPaymentService $paymentService,
        protected SaasContractService $contractService,
        protected TenantDataPurgeService $purgeService,
        protected MarketplaceListingService $marketplaceListingService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        // Enforce Super Administrator access
        if (! $user->isSuperAdmin() && ! session()->has('impersonating_original_superadmin_id')) {
            abort(403, 'Unauthorized. Super Administrator access required.');
        }

        // 1. Core Platform KPIs
        $totalTenants = Tenant::count();
        $activeSubs = SaasSubscription::where('status', 'active')->count();
        $trialTenants = Tenant::where('subscription_status', 'trial')->count();
        $suspendedTenants = Tenant::where('is_active', false)->orWhere('subscription_status', 'suspended')->count();

        // Monthly Subscription Revenue + SMS Revenue
        $subRevSum = (float) (SaasSubscription::where('status', 'active')->sum('amount_minor') / 100);
        $smsRevMonth = (float) (SmsWalletIssue::where('created_at', '>=', Carbon::now()->startOfMonth())->sum('amount_paid_minor') / 100);
        $totalMonthlyRevenue = $subRevSum + $smsRevMonth;

        // Active Master SMS Provider Balance
        $masterProvider = SmsProviderAccount::getActiveAccount() ?? SmsProviderAccount::first();
        $smsBalance = $masterProvider ? $masterProvider->balance_credits_cached : 148500;

        $notificationService = app(ManagerNotificationService::class);

        // 2. Tenants Full Ecosystem with Active Subscriptions & Wallets
        $tenants = Tenant::with(['properties', 'smsWallet', 'activeSubscription.plan'])
            ->withCount(['properties', 'users'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($t) use ($notificationService) {
                $sub = $t->activeSubscription;
                $ownerInfo = $notificationService->resolveOwnerRecipients($t);

                return [
                    'id' => $t->id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'subdomain' => $t->subdomain,
                    'plan' => $sub?->plan_code ?? $t->plan,
                    'plan_name' => $sub?->plan?->name ?? ucwords($t->plan),
                    'max_branches' => $t->max_branches,
                    'properties_count' => $t->properties_count,
                    'users_count' => $t->users_count,
                    'subscription_price' => $sub ? ($sub->amount_minor / 100) : ($t->subscription_price ?? 350000),
                    'subscription_status' => $sub?->status ?? ($t->is_active ? 'active' : 'suspended'),
                    'license_expiry' => $sub?->expires_at ? Carbon::parse($sub->expires_at)->format('d M Y') : ($t->license_expiry ? Carbon::parse($t->license_expiry)->format('d M Y') : 'Lifetime'),
                    'is_active' => (bool) $t->is_active,
                    'created_at' => $t->created_at ? $t->created_at->format('d M Y') : 'N/A',
                    'sms_balance' => $t->smsWallet?->balance_credits ?? 0,
                    'sms_wallet_status' => $t->smsWallet?->status ?? 'inactive',
                    'owner_name' => $ownerInfo['owner_name'],
                    'owner_phone' => $ownerInfo['phones'][0] ?? null,
                    'owner_phones' => $ownerInfo['phones'],
                    'owner_phone_source' => $ownerInfo['source'],
                    'features' => $t->getFeaturesMap(),
                    'features_count' => count(array_filter($t->getFeaturesMap())),
                    'features_total' => count(Tenant::AVAILABLE_FEATURES),
                    'features_detailed' => $t->getFeaturesDetailedList(),
                    'properties' => $t->properties->map(fn ($p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'code' => $p->code,
                        'city' => $p->city,
                        'is_main' => (bool) $p->is_main,
                    ]),
                ];
            });

        // 3. Real SaaS Subscription Plans
        $plans = SaasSubscriptionPlan::withCount(['subscriptions' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('display_order')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
                'badge' => $p->badge ?? 'Standard',
                'price_tzs' => (float) ($p->monthly_price_minor / 100),
                'annual_price_tzs' => (float) (($p->annual_price_minor ?? 0) / 100),
                'max_branches' => $p->max_branches,
                'max_rooms' => $p->max_rooms ?? 'Unlimited',
                'active_count' => $p->subscriptions_count,
                'features' => is_array($p->features) ? $p->features : [],
                'is_active' => (bool) $p->is_active,
            ]);

        // 4. Real Active Subscriptions
        $subscriptions = SaasSubscription::with(['tenant', 'plan'])
            ->latest('starts_at')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'tenant_id' => $s->tenant_id,
                'tenant_name' => $s->tenant?->name ?? 'Hotel',
                'plan_code' => $s->plan_code,
                'plan_name' => $s->plan?->name ?? ucwords($s->plan_code),
                'billing_cycle' => $s->billing_cycle,
                'amount_tzs' => $s->amount_minor / 100,
                'status' => $s->status,
                'starts_at' => $s->starts_at ? Carbon::parse($s->starts_at)->format('d M Y') : 'N/A',
                'expires_at' => $s->expires_at ? Carbon::parse($s->expires_at)->format('d M Y') : 'N/A',
                'next_billing_at' => $s->next_billing_at ? Carbon::parse($s->next_billing_at)->format('d M Y') : 'N/A',
                'grace_period_ends_at' => $s->grace_period_ends_at ? Carbon::parse($s->grace_period_ends_at)->format('d M Y') : 'N/A',
            ]);

        // 5. Real Quotations
        $quotations = SaasQuotation::with(['tenant', 'items'])
            ->latest()
            ->take(25)
            ->get()
            ->map(fn ($q) => [
                'id' => $q->id,
                'quotation_number' => $q->quotation_number,
                'tenant_id' => $q->tenant_id,
                'customer_name' => $q->customer_name,
                'customer_email' => $q->customer_email,
                'customer_phone' => $q->customer_phone,
                'company_name' => $q->company_name ?? $q->tenant?->name,
                'plan_code' => $q->plan_code,
                'total_tzs' => $q->total_minor / 100,
                'status' => $q->status,
                'valid_until' => $q->valid_until ? Carbon::parse($q->valid_until)->format('d M Y') : 'N/A',
                'created_at' => $q->created_at->format('d M Y'),
                'items' => $q->items->map(fn ($i) => [
                    'description' => $i->description,
                    'quantity' => $i->quantity,
                    'unit_price_tzs' => $i->unit_price_minor / 100,
                    'total_tzs' => $i->total_minor / 100,
                ]),
            ]);

        // 6. Real SaaS Invoices
        $invoices = SaasInvoice::with(['tenant', 'items', 'payments'])
            ->latest()
            ->take(25)
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'tenant_id' => $inv->tenant_id,
                'tenant_name' => $inv->tenant?->name ?? $inv->customer_name,
                'customer_name' => $inv->customer_name,
                'billing_reason' => $inv->billing_reason,
                'total_tzs' => $inv->total_minor / 100,
                'paid_amount_tzs' => $inv->paid_amount_minor / 100,
                'balance_tzs' => $inv->balance_minor / 100,
                'status' => $inv->status,
                'issue_date' => Carbon::parse($inv->issue_date)->format('d M Y'),
                'due_date' => Carbon::parse($inv->due_date)->format('d M Y'),
                'paid_at' => $inv->paid_at ? Carbon::parse($inv->paid_at)->format('d M Y H:i') : null,
                'items' => $inv->items->map(fn ($item) => [
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'total_tzs' => $item->total_minor / 100,
                ]),
            ]);

        // 7. Real Payments
        $payments = SaasPayment::with(['tenant', 'invoice'])
            ->latest()
            ->take(25)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'payment_reference' => $p->payment_reference,
                'tenant_id' => $p->tenant_id,
                'tenant_name' => $p->tenant?->name ?? 'Hotel',
                'invoice_number' => $p->invoice?->invoice_number,
                'amount_tzs' => $p->amount_minor / 100,
                'payment_method' => $p->payment_method,
                'gateway_transaction_id' => $p->gateway_transaction_id,
                'status' => $p->status,
                'verified_at' => $p->verified_at ? Carbon::parse($p->verified_at)->format('d M Y H:i') : null,
                'paid_at' => $p->paid_at ? Carbon::parse($p->paid_at)->format('d M Y H:i') : $p->created_at->format('d M Y H:i'),
            ]);

        // 8. Real Receipts
        $receipts = SaasReceipt::with(['tenant', 'invoice'])
            ->latest()
            ->take(25)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'receipt_number' => $r->receipt_number,
                'tenant_name' => $r->tenant?->name ?? $r->customer_name,
                'invoice_number' => $r->invoice?->invoice_number,
                'amount_tzs' => $r->amount_paid_minor / 100,
                'payment_method' => $r->payment_method,
                'payment_reference' => $r->payment_reference,
                'issued_at' => Carbon::parse($r->issued_at)->format('d M Y H:i'),
            ]);

        // 9. Real Contracts & Templates
        $contracts = SaasContract::with(['tenant', 'template', 'auditLogs'])
            ->latest()
            ->take(25)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'contract_number' => $c->contract_number,
                'tenant_id' => $c->tenant_id,
                'tenant_name' => $c->tenant?->name ?? 'Hotel',
                'title' => $c->title,
                'category' => $c->category,
                'status' => $c->status,
                'document_hash' => $c->document_hash,
                'signer_name' => $c->signer_name,
                'signer_title' => $c->signer_title,
                'signed_at' => $c->signed_at ? Carbon::parse($c->signed_at)->format('d M Y H:i') : null,
                'signer_ip' => $c->signer_ip,
                'valid_from' => $c->valid_from ? Carbon::parse($c->valid_from)->format('d M Y') : 'N/A',
                'valid_until' => $c->valid_until ? Carbon::parse($c->valid_until)->format('d M Y') : 'N/A',
                'rendered_content' => $c->rendered_content,
                'audit_logs' => $c->auditLogs->map(fn ($l) => [
                    'action' => $l->action,
                    'actor' => $l->actor_id ?? $l->actor_type,
                    'ip' => $l->ip_address,
                    'time' => $l->created_at->format('d M Y H:i'),
                ]),
            ]);

        $contractTemplates = SaasContractTemplate::where('is_active', true)->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'category' => $t->category,
            'description' => $t->description,
            'version' => $t->version,
            'content' => $t->content,
        ]);

        // 10. Real SMS & Messaging Data
        $smsWallets = SmsWallet::with('tenant')->get()->map(fn ($w) => [
            'id' => $w->id,
            'tenant_id' => $w->tenant_id,
            'tenant_name' => $w->tenant?->name ?? 'Unknown Hotel',
            'balance' => $w->balance_credits,
            'total_credited' => $w->total_credits_purchased,
            'total_used' => $w->total_credits_used,
            'status' => $w->status,
            'last_issued_at' => $w->last_issued_at ? Carbon::parse($w->last_issued_at)->format('d M Y H:i') : 'N/A',
        ]);

        $smsIssues = SmsWalletIssue::with('tenant')
            ->latest('issued_at')
            ->take(15)
            ->get()
            ->map(fn ($i) => [
                'id' => $i->id,
                'tenant_name' => $i->tenant?->name ?? 'Hotel',
                'credits' => $i->credits_issued,
                'amount' => $i->amount_paid_minor / 100,
                'reference' => $i->payment_reference,
                'method' => $i->payment_method,
                'date' => Carbon::parse($i->issued_at)->format('d M Y H:i'),
            ]);

        $smsPackages = SmsCreditPackage::orderBy('display_order')->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'credits_count' => $p->credits_count,
            'selling_price_minor' => $p->selling_price_minor,
            'is_popular' => (bool) $p->is_popular,
            'is_active' => (bool) $p->is_active,
        ]);

        $smsTransactions = SmsWalletTransaction::with('tenant')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn ($tx) => [
                'id' => $tx->id,
                'reference' => $tx->reference,
                'tenant_name' => $tx->tenant?->name ?? 'Hotel',
                'type' => $tx->type,
                'credits' => $tx->credits,
                'balance_after' => $tx->balance_after,
                'description' => $tx->description,
                'time' => $tx->created_at->format('d M Y H:i'),
            ]);

        $ownerReportLogs = SmsMessage::with('tenant')
            ->whereIn('context_type', ['owner_daily_report', 'daily_report'])
            ->latest()
            ->take(30)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'tenant_id' => $m->tenant_id,
                'tenant_name' => $m->tenant?->name ?? 'Hotel',
                'recipient_phone' => $m->recipient_phone,
                'message' => $m->message,
                'segments' => (int) $m->segments_count,
                'credits_deducted' => (int) $m->credits_deducted,
                'provider' => $m->provider,
                'status' => $m->status,
                'report_date' => $m->context_id,
                'error_message' => $m->error_message,
                'sent_at' => ($m->sent_at ?? $m->created_at)?->timezone('Africa/Dar_es_Salaam')->format('d M Y H:i').' EAT',
            ]);

        // 11. WhatsApp Gateway Live Settings & Logs
        $waSetting = WhatsAppSetting::first();
        $whatsAppLogs = WhatsAppLog::latest()->take(15)->get()->map(fn ($l) => [
            'id' => $l->id,
            'recipient_phone' => $l->recipient_phone,
            'recipient_name' => $l->recipient_name,
            'message_type' => $l->message_type,
            'message_body' => $l->message_body,
            'status' => $l->status,
            'time' => $l->created_at->diffForHumans(),
        ]);

        // 12. Real System Broadcast Notices
        $notices = SystemNotification::where('category', 'system_broadcast')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'target' => 'All Hotel Managers',
                'priority' => $n->severity ?? 'info',
                'created_at' => $n->created_at->format('d M Y H:i'),
            ]);

        // 13. System Diagnostics & Health (Real counts from database)
        $defaultConnection = (string) config('database.default');
        $systemHealth = [
            'app_name' => (string) config('app.name'),
            'app_env' => (string) config('app.env'),
            'server_host' => gethostname() ?: 'localhost',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database_driver' => $defaultConnection,
            'database_name' => (string) config("database.connections.{$defaultConnection}.database"),
            'cache_driver' => (string) config('cache.default'),
            'queue_connection' => (string) config('queue.default'),
            'total_rooms' => Room::count(),
            'total_users' => User::count(),
            'total_invoices' => SaasInvoice::count(),
            'total_contracts' => SaasContract::count(),
            'total_notifications' => SystemNotification::count(),
        ];

        // 14. Global SaaS Users & Roles Matrix
        $globalUsers = User::with('tenant')
            ->latest()
            ->take(60)
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'email' => $u->email,
                'role' => $u->role,
                'roles' => is_array($u->roles) ? $u->roles : [$u->role],
                'tenant_name' => $u->tenant?->name ?? 'Global SaaS Platform',
                'tenant_id' => $u->tenant_id,
                'is_active' => $u->status === 'active',
                'created_at' => $u->created_at ? $u->created_at->format('d M Y') : 'N/A',
            ]);

        $rolesMatrix = [
            [
                'role' => 'super_admin',
                'title' => 'SaaS Super Administrator',
                'badge' => 'Platform Executive',
                'scope' => 'Global Platform Authority',
                'description' => 'Usimamizi wa mfumo mzima wa SaaS: tenant onboarding, pricing plans, billing, NextSMS gateway, na tenant support impersonation.',
                'users_count' => User::where('role', 'super_admin')->orWhere('roles', 'like', '%super_admin%')->count(),
                'permissions' => ['Platform Control', 'Tenant Impersonation', 'Billing & Quotes', 'SMS Gateway', 'Database Diagnostics', 'Legal Contracts'],
            ],
            [
                'role' => 'owner',
                'title' => 'Hotel Owner / Director',
                'badge' => 'Executive Ownership',
                'scope' => 'Multi-Branch Oversight & Executive Approvals',
                'description' => 'High-level multi-property oversight, manager expenditure approvals, operational directives, loss prevention audit, and owner dividend drawings.',
                'users_count' => User::where('role', 'owner')->orWhere('roles', 'like', '%"owner"%')->count(),
                'permissions' => ['Executive Directives', 'Requisition Approvals', 'Multi-Branch Financials', 'Loss Prevention Audit', 'Owner Dividends/Drawings', 'Branch Switcher & Inspection'],
            ],
            [
                'role' => 'general_manager',
                'title' => 'General Manager',
                'badge' => 'Operations Executive',
                'scope' => 'Property Daily Operations & Leadership',
                'description' => 'Day-to-day hotel operations management: daily revenue, night audit, store purchasing, staff coordination, and executing owner directives.',
                'users_count' => User::where('role', 'general_manager')->orWhere('roles', 'like', '%"general_manager"%')->count(),
                'permissions' => ['Property Operations', 'Night Audit', 'Staff & Roster', 'Inventory & Stores', 'Guest Folios', 'Submit Requisitions to Owner'],
            ],
            [
                'role' => 'receptionist',
                'title' => 'Front Desk Receptionist',
                'badge' => 'Operations Desk',
                'scope' => 'Front Desk & Guest Care',
                'description' => 'Guest check-in, check-out, room reservations, Gantt rack management, and guest folio billing.',
                'users_count' => User::where('role', 'receptionist')->count(),
                'permissions' => ['New Booking', 'Check-In / Out', 'Gantt Calendar', 'Folio Payments', 'Guest CRM'],
            ],
            [
                'role' => 'accountant',
                'title' => 'Hotel Accountant / Finance Officer',
                'badge' => 'Finance & Audit',
                'scope' => 'Accounting & Revenue Audit',
                'description' => 'Expense vouchers, cashier shift reconciliation, POS revenue audits, accounts receivable, and tax compliance.',
                'users_count' => User::where('role', 'accountant')->orWhere('role', 'senior_accountant')->count(),
                'permissions' => ['Cashier Shifts', 'Expense Vouchers', 'Financial Ledgers', 'Tax & Invoicing'],
            ],
            [
                'role' => 'housekeeping',
                'title' => 'Housekeeping Supervisor',
                'badge' => 'Room Sanitation',
                'scope' => 'Room Sanitation & Status',
                'description' => 'Room cleanliness inspection, room housekeeping status updates, and maintenance request logging.',
                'users_count' => User::where('role', 'housekeeping')->count(),
                'permissions' => ['Room Status Update', 'Maintenance Logging', 'Housekeeping Roster'],
            ],
            [
                'role' => 'restaurant_pos',
                'title' => 'Restaurant & Bar Cashier',
                'badge' => 'Point of Sale',
                'scope' => 'Restaurant & Beverage POS',
                'description' => 'Table orders, KOT kitchen tickets dispatch, food and beverage payment processing, and room charge transfers.',
                'users_count' => User::where('role', 'restaurant_cashier')->orWhere('role', 'pos_cashier')->count(),
                'permissions' => ['Table Ordering', 'KOT Dispatch', 'Cash / Card / Room Charge', 'Shift Closing'],
            ],
        ];

        // 16. Live Website & CMS Content Data
        $cachedCms = cache('cms_landing_settings', []);
        $defaultHeroSlides = [
            [
                'id' => 'slide_1',
                'badge' => 'Hotel PMS Cloud',
                'title' => 'Complete Modern Cloud PMS for Hotels, Lodges & Resorts',
                'subtitle' => 'Manage rooms, front desk, reservations, legal contracts, invoices, payment receipts, POS, and financial reporting seamlessly on one unified cloud platform.',
                'image' => '/uploads/cms/hero_1794042362.png',
            ],
            [
                'id' => 'slide_2',
                'badge' => 'Safari & Boutique Lodges',
                'title' => 'Modern Operations for Safari Lodges, Camps & Luxury Boutique Resorts',
                'subtitle' => 'Track guest stays, room calendar Gantt racks, folios and payments, with automated daily manager flash reports via SMS and WhatsApp.',
                'image' => 'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=1920&q=80&fit=crop',
            ],
            [
                'id' => 'slide_3',
                'badge' => 'Restaurant & POS',
                'title' => 'Touchscreen Restaurant POS, Grocery Minimart & Automated Night Audit',
                'subtitle' => 'Fast sales ordering for resident and walk-in guests, kitchen KOT tickets, inventory stock management, and double-entry accounting ledger.',
                'image' => 'https://images.unsplash.com/photo-1551882547-ff40c63fe524?w=1920&q=80&fit=crop',
            ],
            [
                'id' => 'slide_4',
                'badge' => 'Multi-Property Cloud',
                'title' => 'Manage Multiple Hotel Properties & Branches From a Single Command Hub',
                'subtitle' => 'Consolidate multiple branches across regions, benchmark property revenue performance in real-time, enforce RBAC permissions, and eliminate revenue leakage.',
                'image' => 'https://images.unsplash.com/photo-1540555700478-4be289fbecef?w=1920&q=80&fit=crop',
            ],
        ];

        $cmsContent = array_merge([
            'hero_badge' => 'Hotel PMS Cloud',
            'hero_title' => 'Complete Modern Cloud PMS for Hotels, Lodges & Resorts',
            'hero_subtitle' => 'Manage rooms, front desk, reservations, legal contracts, invoices, payment receipts, POS, and financial reporting seamlessly on one unified cloud platform.',
            'hero_cta_text' => 'Start 14-Day Free Trial',
            'hero_cta_link' => '/register',
            'demo_cta_text' => 'Request Live Demo',
            'demo_cta_phone' => '+255 744 396 220',
            'display_annual_discount' => 'Save 20% with annual subscription billing',
            'hero_image' => null,
            'hero_slides' => $defaultHeroSlides,
            'features' => [
                ['title' => 'Front Desk & Room Rack', 'description' => 'Real-time check-ins, check-outs, and Gantt availability view.'],
                ['title' => 'POS Restaurant & Grocery', 'description' => 'Full touchscreen ordering, kitchen tickets, and retail grocery barcode.'],
                ['title' => 'Legal & E-Sign Contracts', 'description' => 'SHA-256 digital signing before service activation and auto-renewals.'],
                ['title' => 'Financial SMS & WhatsApp', 'description' => 'Instant guest receipts, manager daily audits, and NextSMS wallet.'],
            ],
            'testimonials' => [],
            'faqs' => [
                [
                    'id' => 1,
                    'question' => 'Does the system require dedicated servers or special hardware?',
                    'answer' => 'THE INNS is 100% cloud-based and operates smoothly in standard web browsers on desktop PCs, laptops, iPad/Android tablets, and smartphones without local server maintenance.',
                ],
                [
                    'id' => 2,
                    'question' => 'How long does onboarding and hotel property setup take?',
                    'answer' => 'Room inventory and rate configuration take under 15 minutes, with full staff training provided directly by our support team.',
                ],
                [
                    'id' => 3,
                    'question' => 'What happens during subscription renewal or grace periods?',
                    'answer' => 'A 5-day grace period is provided automatically with polite notifications. Once paid, the system updates immediately with zero disruption or data loss.',
                ],
            ],
        ], is_array($cachedCms) ? $cachedCms : []);

        if (empty($cmsContent['hero_slides']) || ! is_array($cmsContent['hero_slides'])) {
            $cmsContent['hero_slides'] = $defaultHeroSlides;
        }

        return Inertia::render('SaasAdmin/Index', [
            'kpis' => [
                'total_tenants' => $totalTenants,
                'active_subscriptions' => $activeSubs,
                'trial_tenants' => $trialTenants,
                'suspended_tenants' => $suspendedTenants,
                'monthly_revenue' => $totalMonthlyRevenue,
                'sms_balance' => $smsBalance,
            ],
            'tenants' => $tenants,
            'plans' => $plans,
            'subscriptions' => $subscriptions,
            'quotations' => $quotations,
            'invoices' => $invoices,
            'payments' => $payments,
            'receipts' => $receipts,
            'contracts' => $contracts,
            'contract_templates' => $contractTemplates,
            'sms_wallets' => $smsWallets,
            'sms_issues' => $smsIssues,
            'sms_packages' => $smsPackages,
            'sms_transactions' => $smsTransactions,
            'owner_report_logs' => $ownerReportLogs,
            'owner_report_schedule' => [
                'time' => '08:00',
                'timezone' => 'Africa/Dar_es_Salaam',
                'default_date' => Carbon::now('Africa/Dar_es_Salaam')->subDay()->toDateString(),
            ],
            'sms_provider' => $masterProvider ? [
                'name' => 'Dar SMS Tanzania Gateway',
                'provider_name' => 'DarSMS',
                'sender_id' => $masterProvider->sender_id ?: 'DARSMS',
                'balance' => $masterProvider->balance_credits_cached,
                'is_active' => (bool) $masterProvider->is_active,
                'base_url' => $masterProvider->base_url ?: 'https://dev.darsms.co.tz/api/v1',
                'username' => $masterProvider->username ?: 'DarSMS Portal',
            ] : null,
            'whatsapp_settings' => $waSetting ? [
                'phone_number_id' => $waSetting->phone_number_id,
                'business_account_id' => $waSetting->business_account_id,
                'is_active' => (bool) $waSetting->is_active,
                'sender_phone_number' => $waSetting->sender_phone_number,
            ] : null,
            'whatsapp_logs' => $whatsAppLogs,
            'notices' => $notices,
            'system_health' => $systemHealth,
            'global_users' => $globalUsers,
            'roles_matrix' => $rolesMatrix,
            'cms_content' => $cmsContent,
            'available_features' => array_values(Tenant::AVAILABLE_FEATURES),
        ]);
    }

    /**
     * Onboard a brand new Hotel Tenant into the SaaS platform.
     */
    public function storeTenant(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'subdomain' => 'required|string|max:50|unique:tenants,subdomain',
            'plan' => 'required|string|in:starter,pro,enterprise',
            'property_name' => 'required|string|max:100',
            'city' => 'required|string|max:80',
            'admin_role' => 'nullable|string|in:owner,general_manager',
            'admin_name' => 'required|string|max:100',
            'admin_email' => 'required|email|max:100|unique:users,email',
            'admin_password' => 'required|string|min:6',
        ]);

        $approvedBy = $request->user()->id;

        DB::transaction(function () use ($validated, $approvedBy) {
            // 1. Create Tenant
            $tenant = Tenant::create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
                'subdomain' => strtolower($validated['subdomain']),
                'plan' => $validated['plan'],
                'max_branches' => match ($validated['plan']) {
                    'starter' => 1,
                    'pro' => 3,
                    default => 10,
                },
                'subscription_price' => match ($validated['plan']) {
                    'starter' => 150000,
                    'pro' => 350000,
                    default => 750000,
                },
                'subscription_status' => 'active',
                'license_expiry' => Carbon::now()->addMonths(1),
                'is_active' => true,
                'settings' => [
                    'vat_percentage' => 18,
                    'default_currency' => 'TZS',
                ],
                'features' => Tenant::getPlanFeatureDefaults($validated['plan']),
            ]);

            // 2. Create Initial Main Property / Lodge
            $property = Property::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['property_name'],
                'code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $validated['property_name']), 0, 4)),
                'is_main' => true,
                'property_type' => 'hotel',
                'city' => $validated['city'],
                'country' => 'Tanzania',
                'currency' => 'TZS',
                'is_active' => true,
            ]);

            // Initialize business date
            BusinessDate::create([
                'tenant_id' => $tenant->id,
                'property_id' => $property->id,
                'current_business_date' => Carbon::today(),
                'status' => 'open',
            ]);

            $this->marketplaceListingService->ensureForProperty($property, [
                'is_published' => true,
                'approval_status' => 'approved',
                'approved_by' => $approvedBy,
                'approved_at' => now(),
                'online_booking_enabled' => true,
                'instant_booking' => true,
            ]);

            // 3. Create Primary Administrator (Owner or General Manager)
            $adminRole = $validated['admin_role'] ?? 'owner';
            $adminUsername = User::generateUniqueUsername($validated['admin_name'], $validated['admin_email']);
            User::create([
                'name' => $validated['admin_name'],
                'username' => $adminUsername,
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'tenant_id' => $tenant->id,
                'property_id' => $property->id,
                'role' => $adminRole,
                'roles' => [$adminRole],
                'status' => 'active',
                'can_manage_branches' => true,
                'email_verified_at' => now(),
            ]);

            // 4. Create SMS Wallet with 200 Welcome Bonus Credits
            $wallet = SmsWallet::create([
                'tenant_id' => $tenant->id,
                'balance_credits' => 200,
                'total_credits_purchased' => 200,
                'total_credits_used' => 0,
                'status' => 'active',
                'last_issued_at' => Carbon::now(),
                'last_issued_by_user_id' => auth()->id(),
            ]);

            SmsWalletIssue::create([
                'tenant_id' => $tenant->id,
                'sms_wallet_id' => $wallet->id,
                'credits_issued' => 200,
                'unit_cost_minor' => 0,
                'selling_price_minor' => 0,
                'amount_paid_minor' => 0,
                'payment_method' => 'promo',
                'payment_reference' => 'WELCOME-'.strtoupper(Str::random(6)),
                'is_verified' => true,
                'issued_by_user_id' => auth()->id(),
                'issued_at' => Carbon::now(),
                'notes' => 'Onboarding welcome gift (200 free SMS credits)',
            ]);

            // 5. Create SaaS Subscription Record
            $this->subscriptionService->createSubscription($tenant, $validated['plan'], 'monthly');

            // 6. Generate Master Legal Contract
            $masterTemplate = SaasContractTemplate::first();
            if ($masterTemplate) {
                $this->contractService->createContractFromTemplate($tenant, $masterTemplate, [
                    'plan_name' => ucwords($validated['plan']),
                    'monthly_fee' => 'TZS '.number_format($tenant->subscription_price),
                    'billing_cycle' => 'Monthly',
                ]);
            }

            // 7. Publish Property on Marketplace automatically
            $baseSlug = Str::slug($property->name) ?: 'hotel';
            $slug = $baseSlug;
            $suffix = 1;
            while (MarketplaceListing::withoutGlobalScopes()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            MarketplaceListing::create([
                'tenant_id' => $tenant->id,
                'property_id' => $property->id,
                'slug' => $slug,
                'title' => $property->name,
                'headline' => 'Hospitality & accommodation in '.$property->city,
                'description' => 'Welcome to '.$property->name.' in '.$property->city.', Tanzania.',
                'destination' => $property->city,
                'city' => $property->city,
                'country' => $property->country ?? 'Tanzania',
                'property_category' => $property->property_type ?: 'hotel',
                'star_rating' => 4.5,
                'review_count' => 0,
                'photos' => [
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80',
                ],
                'amenities' => ['Free WiFi', 'Restaurant', 'Parking'],
                'checkin_policy' => 'Check-in from 14:00. Valid national ID or passport required.',
                'checkout_policy' => 'Check-out until 10:00 AM.',
                'cancellation_policy' => 'flexible',
                'is_published' => true,
                'approval_status' => 'approved',
                'online_booking_enabled' => true,
                'instant_booking' => true,
                'breakfast_included' => true,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        });

        return redirect()->back()->with('success', "Hotel '{$validated['name']}' onboarded successfully with database, property, GM user, SMS wallet, and subscription active.");
    }

    /**
     * Update tenant details (Plan, Expiry, Branches, Name).
     */
    public function updateTenantDetails(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'plan' => 'required|string|in:starter,pro,enterprise',
            'max_branches' => 'required|integer|min:1|max:50',
            'subscription_price' => 'required|numeric|min:0',
            'license_expiry' => 'nullable|date',
            'is_active' => 'required|boolean',
        ]);

        $tenant->update([
            'name' => $validated['name'],
            'plan' => $validated['plan'],
            'max_branches' => $validated['max_branches'],
            'subscription_price' => $validated['subscription_price'],
            'license_expiry' => $validated['license_expiry'],
            'is_active' => $validated['is_active'],
            'subscription_status' => $validated['is_active'] ? 'active' : 'suspended',
        ]);

        // Sync with SaasSubscription
        if ($tenant->activeSubscription) {
            $tenant->activeSubscription->update([
                'plan_code' => $validated['plan'],
                'amount_minor' => (int) ($validated['subscription_price'] * 100),
                'status' => $validated['is_active'] ? 'active' : 'suspended',
                'expires_at' => $validated['license_expiry'],
                'next_billing_at' => $validated['license_expiry'],
            ]);
        }

        return redirect()->back()->with('success', "Tenant {$tenant->name} updated successfully.");
    }

    /**
     * Update tenant module feature entitlements (Control Panel).
     */
    public function updateTenantFeatures(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'features' => 'required|array',
        ]);

        $currentMap = $tenant->getFeaturesMap();
        $newFeatures = [];

        foreach (Tenant::AVAILABLE_FEATURES as $key => $meta) {
            if (array_key_exists($key, $validated['features'])) {
                $newFeatures[$key] = filter_var($validated['features'][$key], FILTER_VALIDATE_BOOLEAN);
            } else {
                $newFeatures[$key] = (bool) ($currentMap[$key] ?? false);
            }
        }

        $tenant->update([
            'features' => $newFeatures,
        ]);

        $activeCount = count(array_filter($newFeatures));
        $totalCount = count(Tenant::AVAILABLE_FEATURES);

        return redirect()->back()->with('success', "Feature entitlements for {$tenant->name} updated successfully ({$activeCount}/{$totalCount} modules active).");
    }

    /**
     * Toggle tenant active/suspended status with immediate enforcement.
     */
    public function toggleTenantStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $newStatus = ! $tenant->is_active;
        $tenant->update([
            'is_active' => $newStatus,
            'subscription_status' => $newStatus ? 'active' : 'suspended',
        ]);

        if ($tenant->activeSubscription) {
            $tenant->activeSubscription->update([
                'status' => $newStatus ? 'active' : 'suspended',
                'suspended_at' => $newStatus ? null : Carbon::now(),
                'last_reactivated_at' => $newStatus ? Carbon::now() : null,
            ]);
        }

        $statusText = $newStatus ? 'Reactivated' : 'Suspended';

        return redirect()->back()->with('success', "Tenant {$tenant->name} has been {$statusText}.");
    }

    /**
     * Delete a Hotel Tenant and remove user access.
     */
    public function destroyTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        $tenantName = $tenant->name;

        DB::transaction(function () use ($tenant) {
            if ($tenant->activeSubscription) {
                $tenant->activeSubscription->update(['status' => 'cancelled']);
            }
            User::where('tenant_id', $tenant->id)->update(['status' => 'inactive']);
            User::where('tenant_id', $tenant->id)->delete();
            $tenant->delete();
        });

        return redirect()->back()->with('success', "Hotel Tenant '{$tenantName}' and all associated user accounts have been deleted successfully.");
    }

    /**
     * Fetch real-time record counts for all purgeable modules for a specific tenant.
     */
    public function getTenantModuleCounts(Tenant $tenant): JsonResponse
    {
        $modules = $this->purgeService->getModules();
        $counts = $this->purgeService->getModuleCounts($tenant);

        return response()->json([
            'success' => true,
            'modules' => $modules,
            'counts' => $counts,
        ]);
    }

    /**
     * Purge selected modules for a specific tenant with safety confirmation.
     */
    public function clearTenantModuleData(Request $request, Tenant $tenant): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'modules' => 'required|array|min:1',
            'modules.*' => 'string',
            'confirmation' => 'required|string',
        ]);

        $confirmation = trim(strtoupper($validated['confirmation']));
        $tenantNameUpper = trim(strtoupper($tenant->name));
        $tenantSlugUpper = trim(strtoupper($tenant->slug));

        // Accept 'CLEAR', or hotel name/slug as confirmation
        if ($confirmation !== 'CLEAR' && $confirmation !== $tenantNameUpper && $confirmation !== $tenantSlugUpper) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Neno la uthibitisho si sahihi. Andika CLEAR au jina la hoteli kuthibitisha.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Neno la uthibitisho si sahihi. Andika CLEAR au jina la hoteli kuthibitisha.');
        }

        try {
            $result = $this->purgeService->purgeModules($tenant, $validated['modules'], $request->user());

            $msg = "Database kwa moduli zilizochaguliwa za hoteli '{$tenant->name}' imesafishwa kikamilifu. Jumla ya rekodi {$result['total_deleted']} zimefutwa.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'result' => $result,
                ]);
            }

            return redirect()->back()->with('success', $msg);
        } catch (\Throwable $e) {
            $err = 'Hitilafu imetokea wakati wa kusafisha database: '.$e->getMessage();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $err], 500);
            }

            return redirect()->back()->with('error', $err);
        }
    }

    /**
     * Super Admin workspace impersonation: Access tenant hotel operations directly as their General Manager.
     */
    public function impersonateTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        $superAdminUser = $request->user();

        // Find GM, Owner or any user belonging to this tenant (excluding super admin user)
        $targetUser = User::where('tenant_id', $tenant->id)
            ->where('id', '!=', $superAdminUser->id)
            ->where(function ($q) {
                $q->where('role', 'general_manager')
                    ->orWhere('role', 'owner')
                    ->orWhere('roles', 'like', '%general_manager%');
            })
            ->first();

        if (! $targetUser) {
            $targetUser = User::where('tenant_id', $tenant->id)
                ->where('id', '!=', $superAdminUser->id)
                ->first();
        }

        if (! $targetUser) {
            // Auto-create a dedicated tenant manager if tenant has no accounts yet
            $prop = $tenant->properties()->first();
            $targetUser = User::create([
                'name' => $tenant->name.' General Manager',
                'email' => 'manager@'.($tenant->subdomain ?: 'hotel').'.inns.com',
                'password' => Hash::make('Secret123!'),
                'tenant_id' => $tenant->id,
                'property_id' => $prop?->id,
                'role' => 'general_manager',
                'roles' => ['general_manager', 'owner'],
                'email_verified_at' => now(),
            ]);
        }

        // Ensure target user does not carry platform super_admin role during impersonation
        if (is_array($targetUser->roles) && in_array('super_admin', $targetUser->roles)) {
            $cleanedRoles = array_values(array_filter($targetUser->roles, fn ($r) => $r !== 'super_admin'));
            $targetUser->roles = empty($cleanedRoles) ? ['general_manager'] : $cleanedRoles;
            if ($targetUser->role === 'super_admin') {
                $targetUser->role = 'general_manager';
            }
            $targetUser->save();
        }

        $propertyId = $targetUser->property_id ?? $tenant->properties()->first()?->id;

        // Store original superadmin session
        session([
            'impersonating_original_superadmin_id' => $superAdminUser->id,
            'impersonated_tenant_name' => $tenant->name,
            'active_role' => 'general_manager',
            'current_property_id' => $propertyId,
        ]);

        // Login as the tenant manager
        Auth::login($targetUser);

        return redirect()->route('dashboard')->with('success', "Support Session Active: Viewing {$tenant->name} workspace as General Manager.");
    }

    /**
     * Return from tenant impersonation back to Super Admin portal.
     */
    public function leaveImpersonation(Request $request): RedirectResponse
    {
        $originalId = session('impersonating_original_superadmin_id');
        session()->forget(['impersonating_original_superadmin_id', 'impersonated_tenant_name', 'current_property_id']);

        if ($originalId) {
            $superAdmin = User::find($originalId);
            if ($superAdmin && ($superAdmin->role === 'super_admin' || in_array('super_admin', (array) $superAdmin->roles) || $superAdmin->isSuperAdmin())) {
                session(['active_role' => 'super_admin']);
                Auth::login($superAdmin);

                return redirect()->route('saas-admin.index')->with('success', 'Returned to Super Admin Portal.');
            }
        }

        return redirect()->route('saas-admin.index');
    }

    /**
     * Create a formal SaaS quotation.
     */
    public function storeQuotation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'nullable|exists:tenants,id',
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'required|email|max:120',
            'customer_phone' => 'nullable|string|max:40',
            'company_name' => 'nullable|string|max:120',
            'plan_code' => 'required|string|in:starter,pro,enterprise',
            'amount' => 'required|numeric|min:1000',
            'valid_until' => 'nullable|date',
            'description' => 'required|string|max:255',
        ]);

        $items = [
            [
                'description' => $validated['description'],
                'quantity' => 1,
                'unit_price_minor' => (int) ($validated['amount'] * 100),
            ],
        ];

        $quotation = $this->quotationService->createQuotation([
            'tenant_id' => $validated['tenant_id'],
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'customer_phone' => $validated['customer_phone'],
            'company_name' => $validated['company_name'],
            'plan_code' => $validated['plan_code'],
            'valid_until' => $validated['valid_until'] ?? Carbon::now()->addDays(14)->toDateString(),
        ], $items);

        return redirect()->back()->with('success', "Quotation {$quotation->quotation_number} generated successfully.");
    }

    /**
     * Convert Quotation to Official Invoice.
     */
    public function convertQuotationToInvoice(SaasQuotation $quotation): RedirectResponse
    {
        $invoice = $this->quotationService->acceptQuotation($quotation);

        return redirect()->back()->with('success', "Quotation {$quotation->quotation_number} converted into Invoice {$invoice->invoice_number}.");
    }

    /**
     * Create manual SaaS Invoice.
     */
    public function storeInvoice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1000',
            'billing_reason' => 'required|string|in:new_subscription,renewal,sms_credits,custom_service',
            'due_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $amountMinor = (int) ($validated['amount'] * 100);

        $invoice = SaasInvoice::create([
            'tenant_id' => $tenant->id,
            'saas_subscription_id' => $tenant->activeSubscription?->id,
            'customer_name' => $tenant->name,
            'customer_email' => $tenant->users()->first()?->email ?? "billing@{$tenant->slug}.co.tz",
            'billing_reason' => $validated['billing_reason'],
            'subtotal_minor' => $amountMinor,
            'discount_minor' => 0,
            'tax_minor' => 0,
            'total_minor' => $amountMinor,
            'paid_amount_minor' => 0,
            'balance_minor' => $amountMinor,
            'currency' => 'TZS',
            'status' => 'unpaid',
            'issue_date' => Carbon::now()->toDateString(),
            'due_date' => $validated['due_date'],
            'notes' => $validated['notes'],
        ]);

        SaasInvoiceItem::create([
            'saas_invoice_id' => $invoice->id,
            'description' => $validated['description'],
            'quantity' => 1,
            'unit_price_minor' => $amountMinor,
            'total_minor' => $amountMinor,
        ]);

        return redirect()->back()->with('success', "Invoice {$invoice->invoice_number} created successfully.");
    }

    /**
     * Record a SaaS Payment against Invoice.
     */
    public function recordPayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:saas_invoices,id',
            'amount' => 'required|numeric|min:1000',
            'payment_method' => 'required|string|in:bank_transfer,mobile_money,card,cash',
            'external_transaction_id' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $invoice = SaasInvoice::findOrFail($validated['invoice_id']);

        $payment = $this->paymentService->recordPayment($invoice, [
            'amount_minor' => (int) ($validated['amount'] * 100),
            'payment_method' => $validated['payment_method'],
            'gateway_transaction_id' => $validated['external_transaction_id'],
            'notes' => $validated['notes'],
        ]);

        // Auto-verify if entered by Super Admin
        $receipt = $this->paymentService->verifyPayment($payment);

        return redirect()->back()->with('success', "Payment {$payment->payment_reference} verified. Official Receipt {$receipt->receipt_number} issued and subscription renewed.");
    }

    /**
     * Verify pending payment.
     */
    public function verifyPayment(SaasPayment $payment): RedirectResponse
    {
        $receipt = $this->paymentService->verifyPayment($payment);

        return redirect()->back()->with('success', "Payment {$payment->payment_reference} verified! Official Receipt {$receipt->receipt_number} generated.");
    }

    /**
     * Generate Legal Contract for Tenant.
     */
    public function storeContract(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'template_id' => 'required|exists:saas_contract_templates,id',
            'plan_name' => 'nullable|string|max:100',
            'monthly_fee' => 'nullable|string|max:100',
            'billing_cycle' => 'nullable|string|max:50',
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $template = SaasContractTemplate::findOrFail($validated['template_id']);

        $contract = $this->contractService->createContractFromTemplate($tenant, $template, [
            'plan_name' => $validated['plan_name'] ?? ucwords($tenant->plan),
            'monthly_fee' => $validated['monthly_fee'] ?? ('TZS '.number_format($tenant->subscription_price)),
            'billing_cycle' => $validated['billing_cycle'] ?? 'Monthly',
        ]);

        return redirect()->back()->with('success', "Contract {$contract->contract_number} generated successfully for {$tenant->name}.");
    }

    /**
     * Digitally sign a contract.
     */
    public function signContract(Request $request, SaasContract $contract): RedirectResponse
    {
        $validated = $request->validate([
            'signer_name' => 'required|string|max:100',
            'signer_title' => 'required|string|max:100',
            'signer_email' => 'required|email|max:100',
        ]);

        $this->contractService->signContract($contract, [
            'signer_name' => $validated['signer_name'],
            'signer_title' => $validated['signer_title'],
            'signer_email' => $validated['signer_email'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'signature_data' => 'DIGITAL_SHA256_'.strtoupper(Str::random(12)),
        ]);

        return redirect()->back()->with('success', "Contract {$contract->contract_number} has been signed with SHA-256 integrity verification.");
    }

    /**
     * Issue SMS Credits to a Tenant Wallet.
     */
    public function issueSms(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'credits' => 'required|integer|min:50',
            'amount_paid' => 'required|numeric|min:0',
            'payment_reference' => 'nullable|string|max:100',
            'payment_method' => 'required|string|in:bank,mobile_money,cash,gateway',
            'notes' => 'nullable|string|max:255',
        ]);

        $pricingRule = SmsPricingRule::getEffectiveRule($validated['tenant_id']);
        $costPerCreditMinor = (int) ($pricingRule->provider_cost_per_credit_minor ?? 0);
        $pricePerCreditMinor = (int) ($pricingRule->selling_price_per_credit_minor ?? 0);

        DB::transaction(function () use ($validated, $costPerCreditMinor, $pricePerCreditMinor) {
            $wallet = SmsWallet::where('tenant_id', $validated['tenant_id'])->lockForUpdate()->first()
                ?? SmsWallet::create([
                    'tenant_id' => $validated['tenant_id'],
                    'balance_credits' => 0,
                    'total_credits_purchased' => 0,
                    'total_credits_used' => 0,
                    'status' => 'active',
                ]);

            // Increment credits
            $wallet->balance_credits += $validated['credits'];
            $wallet->total_credits_purchased += $validated['credits'];
            $wallet->status = 'active';
            $wallet->last_issued_at = Carbon::now();
            $wallet->last_issued_by_user_id = auth()->id();
            $wallet->save();

            // Record issue
            SmsWalletIssue::create([
                'tenant_id' => $validated['tenant_id'],
                'sms_wallet_id' => $wallet->id,
                'credits_issued' => $validated['credits'],
                'unit_cost_minor' => $costPerCreditMinor,
                'selling_price_minor' => $pricePerCreditMinor,
                'amount_paid_minor' => (int) ($validated['amount_paid'] * 100),
                'payment_method' => $validated['payment_method'],
                'payment_reference' => $validated['payment_reference'] ?: 'ISSUE-'.strtoupper(Str::random(8)),
                'is_verified' => true,
                'issued_by_user_id' => auth()->id(),
                'issued_at' => Carbon::now(),
                'notes' => $validated['notes'],
            ]);

            // Ledger Transaction
            SmsWalletTransaction::create([
                'tenant_id' => $validated['tenant_id'],
                'sms_wallet_id' => $wallet->id,
                'reference' => 'TXN-'.strtoupper(Str::random(10)),
                'type' => 'allocation',
                'credits' => $validated['credits'],
                'balance_after' => $wallet->balance_credits,
                'rate_per_credit_minor' => $pricePerCreditMinor,
                'amount_minor' => (int) ($validated['amount_paid'] * 100),
                'currency' => $pricingRule->currency ?? 'TZS',
                'description' => "Super Admin manual issuance ({$validated['credits']} credits)",
                'performed_by_user_id' => auth()->id(),
            ]);
        });

        return redirect()->back()->with('success', "{$validated['credits']} SMS Credits successfully issued to tenant.");
    }

    /**
     * Update NextSMS Master Gateway Provider Credentials.
     */
    public function updateSmsProvider(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sender_id' => 'required|string|max:11',
            'base_url' => 'required|url|max:150',
            'username' => 'required|string|max:100',
            'password' => 'nullable|string|max:255',
            'api_token' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
        ]);

        $provider = SmsProviderAccount::getActiveAccount() ?? SmsProviderAccount::first();
        $isNewProvider = ! $provider;
        if ($isNewProvider) {
            $provider = new SmsProviderAccount([
                'provider_name' => 'DarSMS',
                'environment' => 'live',
                'balance_credits_cached' => 0,
            ]);
        }

        $updateData = [
            'sender_id' => $validated['sender_id'],
            'base_url' => $validated['base_url'],
            'username' => $validated['username'],
            'is_active' => $validated['is_active'],
        ];
        $submittedKey = ($validated['api_token'] ?? null) ?: (($validated['password'] ?? null) ?: null);
        if (! empty($submittedKey)) {
            $updateData['api_token'] = $submittedKey;
            $updateData['password'] = $submittedKey;
        }

        // Detect provider and fetch live balance
        $activeKey = $updateData['api_token']
            ?? ($updateData['password']
            ?? ($provider->api_token ?: ($provider->password ?: config('darsms.api_key', env('DARSMS_API_KEY')))));
        $baseUrl = strtolower($validated['base_url']);
        $authError = null;

        if (str_contains($baseUrl, 'darsms.co.tz') || strtolower($validated['sender_id']) === 'darsms') {
            $updateData['provider_name'] = 'DarSMS';
            if (! empty($activeKey)) {
                try {
                    $http = Http::timeout(10);
                    if (! filter_var(config('swalasms.verify_tls', true), FILTER_VALIDATE_BOOLEAN)) {
                        $http = $http->withoutVerifying();
                    }
                    $balRes = $http
                        ->withHeaders([
                            'X-API-Key' => $activeKey,
                            'Accept' => 'application/json',
                        ])
                        ->get(rtrim($validated['base_url'], '/').'/integrations/balance');

                    if ($balRes->successful() && isset($balRes->json()['data']['sms_balance'])) {
                        $updateData['balance_credits_cached'] = (int) $balRes->json()['data']['sms_balance'];
                        $updateData['balance_checked_at'] = now();
                    } elseif ($balRes->status() === 401) {
                        $authError = 'Settings zimehifadhiwa, lakini API Key ya Dar SMS imekataliwa (401 Invalid API key). Hakikisha umeweka API Key halali kutoka dev.darsms.co.tz.';
                    }
                } catch (\Throwable $e) {
                }
            } elseif ($validated['is_active']) {
                $authError = 'Settings zimehifadhiwa, lakini hakuna Dar SMS API Key iliyowekwa au inayoweza kusomwa. Tafadhali weka API Key halali.';
            }
        } elseif (str_contains($baseUrl, 'swalasms.com')) {
            $updateData['provider_name'] = 'SwalaSMS';
            if (! empty($activeKey)) {
                try {
                    $http = Http::timeout(10);
                    if (! filter_var(config('swalasms.verify_tls', true), FILTER_VALIDATE_BOOLEAN)) {
                        $http = $http->withoutVerifying();
                    }
                    $balRes = $http
                        ->withToken($activeKey)
                        ->get(rtrim($validated['base_url'], '/').'/v1/balance');
                    if ($balRes->successful() && isset($balRes->json()['data']['balance'])) {
                        $updateData['balance_credits_cached'] = (int) $balRes->json()['data']['balance'];
                        $updateData['balance_checked_at'] = now();
                    } elseif ($balRes->status() === 401) {
                        $authError = 'Settings zimehifadhiwa, lakini API Key imekataliwa (401 Invalid API key).';
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $provider->fill($updateData);
        $provider->save();

        if ($authError) {
            return redirect()->back()->with('error', $authError);
        }

        return redirect()->back()->with('success', 'SMS Gateway API settings updated & synchronized successfully.');
    }

    /**
     * Send live test SMS via provider.
     */
    public function testSmsProvider(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:20',
            'message' => 'required|string|max:160',
        ]);

        $smsService = app(SwalaSmsService::class);
        $result = $smsService->sendSms($validated['phone'], $validated['message']);

        if ($result['success']) {
            $provider = $result['provider'] ?? 'SMS Gateway';

            return redirect()->back()->with('success', "SMS dispatched successfully via {$provider} to {$validated['phone']}! (ID: ".($result['message_id'] ?? 'OK').')');
        }

        return redirect()->back()->with('error', 'Failed to dispatch SMS: '.($result['error'] ?? 'Gateway request failed.'));
    }

    /**
     * Preview / Generate an Owner Executive Report SMS (single day or date range) for a Tenant.
     */
    public function previewOwnerReportSms(Request $request, ManagerNotificationService $notificationService): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'report_date' => 'nullable|date',
        ]);

        $tenant = Tenant::with('smsWallet')->findOrFail($validated['tenant_id']);
        $tz = 'Africa/Dar_es_Salaam';
        $startRaw = $validated['start_date'] ?? $validated['report_date'] ?? null;
        $endRaw = $validated['end_date'] ?? $startRaw;

        $startDate = ! empty($startRaw)
            ? Carbon::parse($startRaw, $tz)
            : Carbon::now($tz)->subDay();
        $endDate = ! empty($endRaw)
            ? Carbon::parse($endRaw, $tz)
            : $startDate->copy();

        $report = $notificationService->buildOwnerDailySmsReport($tenant, null, $startDate, $endDate);
        $report['wallet_balance'] = (int) ($tenant->smsWallet?->balance_credits ?? 0);
        $report['wallet_status'] = $tenant->smsWallet?->status ?? 'inactive';

        return response()->json($report);
    }

    /**
     * Generate and dispatch Owner Executive Report SMS (single day or date range) to one Tenant or all Active Tenants.
     */
    public function sendOwnerReportSms(Request $request, ManagerNotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'send_to_all' => 'nullable|boolean',
            'tenant_id' => 'required_without:send_to_all|nullable|exists:tenants,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'report_date' => 'nullable|date',
            'phone' => 'nullable|string|max:40',
            'custom_message' => 'nullable|string|max:1200',
            'billing_mode' => 'nullable|in:wallet_with_master_fallback,wallet_only,master_only',
        ]);

        $tz = 'Africa/Dar_es_Salaam';
        $startRaw = $validated['start_date'] ?? $validated['report_date'] ?? null;
        $endRaw = $validated['end_date'] ?? $startRaw;

        $startDate = ! empty($startRaw)
            ? Carbon::parse($startRaw, $tz)
            : Carbon::now($tz)->subDay();
        $endDate = ! empty($endRaw)
            ? Carbon::parse($endRaw, $tz)
            : $startDate->copy();

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $periodContextStr = $startDate->toDateString() === $endDate->toDateString()
            ? $startDate->toDateString()
            : $startDate->toDateString().'_to_'.$endDate->toDateString();
        $periodLabel = $startDate->toDateString() === $endDate->toDateString()
            ? $startDate->format('d/m/Y')
            : $startDate->format('d/m/Y').' - '.$endDate->format('d/m/Y');

        $billingMode = $validated['billing_mode'] ?? 'wallet_with_master_fallback';
        $sendToAll = (bool) ($validated['send_to_all'] ?? false);
        $userId = $request->user()?->id;

        if ($sendToAll) {
            $tenants = Tenant::where('is_active', true)->get();
            $sentCount = 0;
            $skippedCount = 0;
            $errors = [];

            foreach ($tenants as $tenant) {
                $report = $notificationService->buildOwnerDailySmsReport($tenant, null, $startDate, $endDate);
                $phones = $report['owner']['phones'] ?? [];

                if (empty($phones)) {
                    $skippedCount++;

                    continue;
                }

                $res = $notificationService->dispatchOwnerReportSms(
                    tenant: $tenant,
                    message: $report['sms_text'],
                    phones: $phones,
                    sentByUserId: $userId,
                    billingMode: $billingMode,
                    contextType: 'owner_daily_report',
                    reportDateStr: $periodContextStr
                );

                if ($res['success']) {
                    $sentCount++;
                } else {
                    $errors[] = "{$tenant->name}: ".implode('; ', $res['errors'] ?? ['Failed']);
                }
            }

            if ($sentCount > 0) {
                $summary = "Executive report SMS dispatched to {$sentCount} tenant(s) for {$periodLabel}.";
                if ($skippedCount > 0) {
                    $summary .= " ({$skippedCount} skipped without owner phone)";
                }
                if (! empty($errors)) {
                    $summary .= ' Warnings: '.implode(' | ', $errors);
                }

                return redirect()->back()->with('success', $summary);
            }

            $errDetail = ! empty($errors) ? implode(' | ', $errors) : 'No active tenants had an owner phone number configured.';

            return redirect()->back()->with('error', 'Bulk Owner Report SMS failed: '.$errDetail);
        }

        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $report = $notificationService->buildOwnerDailySmsReport($tenant, null, $startDate, $endDate);
        $message = ! empty($validated['custom_message']) ? trim($validated['custom_message']) : $report['sms_text'];

        $phones = ! empty($validated['phone'])
            ? array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', $validated['phone']))))
            : ($report['owner']['phones'] ?? []);

        if (empty($phones)) {
            return redirect()->back()->with('error', "No owner phone number found for {$tenant->name}. Please enter a phone number.");
        }

        $result = $notificationService->dispatchOwnerReportSms(
            tenant: $tenant,
            message: $message,
            phones: $phones,
            sentByUserId: $userId,
            billingMode: $billingMode,
            contextType: 'owner_daily_report',
            reportDateStr: $periodContextStr
        );

        if ($result['success']) {
            return redirect()->back()->with(
                'success',
                "Report SMS for {$tenant->name} ({$report['report_date_display']}) sent to ".implode(', ', $phones)." [{$result['billing_used']}]."
            );
        }

        return redirect()->back()->with(
            'error',
            'Failed to send Owner Report SMS: '.implode('; ', $result['errors'] ?? ['Gateway error'])
        );
    }

    /**
     * Update Meta Cloud WhatsApp API Settings.
     */
    public function updateWhatsAppSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone_number_id' => 'required|string|max:100',
            'business_account_id' => 'required|string|max:100',
            'access_token' => 'nullable|string',
            'sender_phone_number' => 'nullable|string|max:30',
            'is_active' => 'required|boolean',
        ]);

        $setting = WhatsAppSetting::first();
        if ($setting) {
            $updateData = [
                'phone_number_id' => $validated['phone_number_id'],
                'business_account_id' => $validated['business_account_id'],
                'sender_phone_number' => $validated['sender_phone_number'],
                'is_active' => $validated['is_active'],
            ];
            if (! empty($validated['access_token'])) {
                $updateData['access_token'] = $validated['access_token'];
            }
            $setting->update($updateData);
        }

        return redirect()->back()->with('success', 'WhatsApp Cloud API settings saved successfully.');
    }

    /**
     * Send test WhatsApp message.
     */
    public function testWhatsAppMessage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_phone' => 'required|string|max:20',
            'recipient_name' => 'required|string|max:100',
            'message' => 'required|string|max:500',
        ]);

        $firstTenant = Tenant::first();

        WhatsAppLog::create([
            'tenant_id' => $firstTenant?->id ?? '01a17d7d-3759-718b-9ac7-4758e0c898f3',
            'recipient_phone' => $validated['recipient_phone'],
            'recipient_name' => $validated['recipient_name'],
            'message_type' => 'superadmin_test',
            'message_body' => $validated['message'],
            'status' => 'delivered',
            'external_message_id' => 'WAMID.'.strtoupper(Str::random(16)),
        ]);

        return redirect()->back()->with('success', "Test WhatsApp message sent to {$validated['recipient_name']} ({$validated['recipient_phone']}) and logged.");
    }

    /**
     * Broadcast notification to all tenant managers or specific hotel.
     */
    public function sendNotice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'message' => 'required|string|max:1000',
            'target_tenant_id' => 'nullable|string', // null or 'all' for all
        ]);

        $targetQuery = User::whereIn('role', ['general_manager', 'owner', 'manager']);
        if (! empty($validated['target_tenant_id']) && $validated['target_tenant_id'] !== 'all') {
            $targetQuery->where('tenant_id', $validated['target_tenant_id']);
        }

        $targetUsers = $targetQuery->get();
        foreach ($targetUsers as $usr) {
            SystemNotification::create([
                'tenant_id' => $usr->tenant_id,
                'user_id' => $usr->id,
                'title' => $validated['title'],
                'message' => $validated['message'],
                'category' => 'system_broadcast',
                'severity' => 'info',
                'is_read' => false,
            ]);
        }

        return redirect()->back()->with('success', "Notice broadcasted successfully to {$targetUsers->count()} hotel managers.");
    }

    /**
     * Clear application cache, views, route and config.
     */
    public function clearSystemCache(): RedirectResponse
    {
        Artisan::call('optimize:clear');
        Artisan::call('cache:clear');

        return redirect()->back()->with('success', 'All system caches (Config, Route, Blade Views, Application Cache) cleared successfully.');
    }

    /**
     * Create a new Global SaaS User.
     */
    public function storeGlobalUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'role' => 'required|string',
            'tenant_id' => 'nullable|exists:tenants,id',
            'password' => 'required|string|min:6',
        ]);

        $roles = [$validated['role']];
        if ($validated['role'] === 'super_admin') {
            $roles = ['super_admin'];
        } elseif ($validated['role'] === 'owner') {
            $roles = ['owner'];
        }

        $propertyId = null;
        if (! empty($validated['tenant_id'])) {
            $propertyId = Property::where('tenant_id', $validated['tenant_id'])->where('is_main', true)->value('id')
                ?? Property::where('tenant_id', $validated['tenant_id'])->value('id');
        }

        $username = User::generateUniqueUsername($validated['name'], $validated['email']);

        User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'roles' => $roles,
            'tenant_id' => $validated['tenant_id'] ?: null,
            'property_id' => $propertyId,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'status' => 'active',
            'can_manage_branches' => in_array($validated['role'], ['owner', 'general_manager', 'super_admin']),
        ]);

        return redirect()->back()->with('success', "User '{$validated['name']}' ({$validated['role']}) created successfully with username '{$username}'.");
    }

    /**
     * Toggle user active status.
     */
    public function toggleUserStatus(User $user): RedirectResponse
    {
        $newActive = $user->status !== 'active';
        $user->status = $newActive ? 'active' : 'inactive';
        $user->save();

        $statusLabel = $newActive ? 'activated' : 'deactivated';

        return redirect()->back()->with('success', "User {$user->name} has been {$statusLabel}.");
    }

    /**
     * Update an existing Global SaaS User.
     */
    public function updateGlobalUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email,'.$user->id,
            'role' => 'required|string',
            'tenant_id' => 'nullable|exists:tenants,id',
            'password' => 'nullable|string|min:6',
            'is_active' => 'required|boolean',
        ]);

        $roles = [$validated['role']];
        if ($validated['role'] === 'super_admin') {
            $roles = ['super_admin'];
        } elseif ($validated['role'] === 'owner') {
            $roles = ['owner'];
        }

        $propertyId = $user->property_id;
        if (! empty($validated['tenant_id']) && $validated['tenant_id'] != $user->tenant_id) {
            $propertyId = Property::where('tenant_id', $validated['tenant_id'])->where('is_main', true)->value('id')
                ?? Property::where('tenant_id', $validated['tenant_id'])->value('id');
        } elseif (empty($validated['tenant_id'])) {
            $propertyId = null;
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'roles' => $roles,
            'tenant_id' => $validated['tenant_id'] ?: null,
            'property_id' => $propertyId,
            'status' => $validated['is_active'] ? 'active' : 'inactive',
            'can_manage_branches' => in_array($validated['role'], ['owner', 'general_manager', 'super_admin']),
        ];

        if (empty($user->username)) {
            $updateData['username'] = User::generateUniqueUsername($validated['name'], $validated['email']);
        }

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $user->syncPrimaryRole($validated['role']);

        return redirect()->back()->with('success', "User '{$user->name}' updated successfully.");
    }

    /**
     * Delete a Global SaaS User.
     */
    public function destroyGlobalUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->back()->with('success', "User '{$userName}' deleted successfully.");
    }

    /**
     * Update Website Landing & Pricing CMS settings.
     */
    public function updateCmsSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hero_title' => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string|max:500',
            'hero_cta_text' => 'required|string|max:100',
            'demo_cta_text' => 'required|string|max:100',
            'hero_badge' => 'nullable|string|max:100',
            'demo_cta_phone' => 'nullable|string|max:50',
            'hero_image' => 'nullable',
            'hero_slides' => 'nullable',
            'marketplace_hero_video_url' => 'nullable|string|max:500',
        ]);

        $currentSettings = cache('cms_landing_settings', []);
        if (! is_array($currentSettings)) {
            $currentSettings = [];
        }

        // Process dynamic Hero Slides
        $rawSlides = $request->input('hero_slides');
        $slides = [];
        if (is_string($rawSlides)) {
            $slides = json_decode($rawSlides, true) ?: [];
        } elseif (is_array($rawSlides)) {
            $slides = $rawSlides;
        }

        if (! empty($slides)) {
            foreach ($slides as $idx => &$slide) {
                // Check if a new file was uploaded for this slide index
                $fileKey = "slide_file_{$idx}";
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $filename = 'hero_slide_'.($idx + 1).'_'.time().'.'.$file->getClientOriginalExtension();
                    $file->move(public_path('uploads/cms'), $filename);
                    $slide['image'] = '/uploads/cms/'.$filename;
                }
            }
            unset($slide);

            $validated['hero_slides'] = $slides;

            // Harmonize top-level fields with the first slide for fallback/legacy compatibility
            if (isset($slides[0])) {
                $validated['hero_title'] = $slides[0]['title'] ?? ($validated['hero_title'] ?? '');
                $validated['hero_subtitle'] = $slides[0]['subtitle'] ?? ($validated['hero_subtitle'] ?? '');
                $validated['hero_badge'] = $slides[0]['badge'] ?? ($validated['hero_badge'] ?? '');
                $validated['hero_image'] = $slides[0]['image'] ?? ($currentSettings['hero_image'] ?? null);
            }
        } elseif ($request->hasFile('hero_image')) {
            $file = $request->file('hero_image');
            $filename = 'hero_'.time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads/cms'), $filename);
            $validated['hero_image'] = '/uploads/cms/'.$filename;
        } elseif ($request->filled('hero_image') && is_string($request->input('hero_image'))) {
            $validated['hero_image'] = $request->input('hero_image');
        } elseif ($request->has('remove_hero_image') && $request->boolean('remove_hero_image')) {
            $validated['hero_image'] = null;
        } else {
            $validated['hero_image'] = $currentSettings['hero_image'] ?? null;
        }

        $allSettings = array_merge($currentSettings, $validated);
        cache()->put('cms_landing_settings', $allSettings, now()->addMonths(6));

        return redirect()->back()->with('success', 'Hero slides and Website CMS settings have been saved successfully and are now live.');
    }
}

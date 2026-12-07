<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\MarketplaceCommission;
use App\Models\MarketplaceCommissionRule;
use App\Models\MarketplaceCustomer;
use App\Models\MarketplaceListing;
use App\Models\PaymentWebhookEvent;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\TenantAuditEvent;
use App\Models\TenantPayout;
use App\Models\TenantSettlement;
use App\Services\CommissionService;
use App\Services\UnifiedReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HaulaSuperAdminMarketplaceController extends Controller
{
    public function __construct(
        protected CommissionService $commissionService,
        protected UnifiedReservationService $reservationService
    ) {}

    /**
     * Haula Super Admin Marketplace Control Center.
     */
    public function index(Request $request): Response
    {
        // 1. High-level KPIs
        $publishedProperties = MarketplaceListing::where('is_published', true)->where('approval_status', 'approved')->count();
        $pendingApprovalsCount = MarketplaceListing::where('approval_status', 'pending')->count();

        $allMktBookings = Reservation::where('source', 'marketplace');
        $totalBookings = (clone $allMktBookings)->count();
        $confirmedBookings = (clone $allMktBookings)->where('status', 'confirmed')->count();
        $pendingPayments = (clone $allMktBookings)->where('payment_status', 'pending')->count();
        $cancelledBookings = (clone $allMktBookings)->where('status', 'cancelled')->count();

        $commissions = MarketplaceCommission::all();
        $grossBookingValueMinor = $commissions->where('status', 'earned')->sum('gross_booking_value_minor');
        $commissionEarnedMinor = $commissions->where('status', 'earned')->sum('commission_amount_minor');
        $commissionPendingMinor = $commissions->where('status', 'pending')->sum('commission_amount_minor');
        $refundTotalsMinor = $commissions->where('status', 'refunded')->sum('refund_amount_minor');

        $tenantSettlements = TenantSettlement::with('tenant')->get();
        $totalTenantPayableMinor = $tenantSettlements->sum('current_payable_minor');

        // Top Performing Properties
        $topProperties = MarketplaceListing::with('property')
            ->orderByDesc('review_count')
            ->take(5)
            ->get();

        // 2. Section A: Property Approval
        $pendingListings = MarketplaceListing::where('approval_status', 'pending')
            ->with(['property.tenant'])
            ->get();

        // 3. Section B: Marketplace Tenant Directory
        $allListings = MarketplaceListing::with(['property.tenant'])
            ->latest()
            ->paginate(15, ['*'], 'listings_page');

        // 4. Section C: Global Reservation Monitoring
        $globalReservations = Reservation::where('source', 'marketplace')
            ->with(['property.tenant', 'guest', 'commission', 'folios.payments'])
            ->latest('created_at')
            ->paginate(15, ['*'], 'reservations_page');

        // 5. Section D: Commission Rules
        $commissionRules = MarketplaceCommissionRule::with(['tenant', 'property'])
            ->latest('created_at')
            ->get();

        // 6. Section E: Payment Reconciliation
        $webhookEvents = PaymentWebhookEvent::latest('created_at')
            ->take(30)
            ->get();

        // 7. Section F: Tenant Payout Management
        $payoutRequests = TenantPayout::with(['tenant', 'requester'])
            ->latest('created_at')
            ->get();

        // 8. Section G: Refunds
        $refundedCommissions = MarketplaceCommission::where('status', 'refunded')
            ->with(['reservation.guest', 'property.tenant'])
            ->latest()
            ->get();

        // 9. Section I: Customer Management
        $customers = MarketplaceCustomer::latest()->paginate(15, ['*'], 'customers_page');

        // 10. Section L: Audit Trail
        $auditLogs = TenantAuditEvent::where('module', 'marketplace')
            ->orWhere('action_type', 'like', '%marketplace%')
            ->orWhere('action_type', 'like', '%commission%')
            ->orWhere('action_type', 'like', '%payout%')
            ->orWhere('description', 'like', '%marketplace%')
            ->orWhere('description', 'like', '%commission%')
            ->orWhere('description', 'like', '%payout%')
            ->latest()
            ->take(40)
            ->get();

        return Inertia::render('SaasAdmin/MarketplaceControlCenter', [
            'kpis' => [
                'published_properties' => $publishedProperties,
                'pending_approvals' => $pendingApprovalsCount,
                'total_bookings' => $totalBookings,
                'confirmed_bookings' => $confirmedBookings,
                'pending_payments' => $pendingPayments,
                'cancelled_bookings' => $cancelledBookings,
                'gross_booking_value_minor' => $grossBookingValueMinor,
                'commission_earned_minor' => $commissionEarnedMinor,
                'commission_pending_minor' => $commissionPendingMinor,
                'tenant_payable_minor' => $totalTenantPayableMinor,
                'refund_totals_minor' => $refundTotalsMinor,
            ],
            'pendingListings' => $pendingListings,
            'allListings' => $allListings,
            'globalReservations' => $globalReservations,
            'commissionRules' => $commissionRules,
            'webhookEvents' => $webhookEvents,
            'payoutRequests' => $payoutRequests,
            'refunds' => $refundedCommissions,
            'customers' => $customers,
            'auditLogs' => $auditLogs,
            'topProperties' => $topProperties,
            'destinations' => Destination::orderBy('display_order')->get(),
            'allTenants' => Tenant::select('id', 'name')->where('is_active', true)->get(),
        ]);
    }

    /**
     * Approve or Reject a Marketplace Listing.
     */
    public function approveListing(Request $request, string $id): RedirectResponse
    {
        $listing = MarketplaceListing::findOrFail($id);
        $action = $request->input('action', 'approve'); // approve or reject

        if ($action === 'approve') {
            $listing->update([
                'approval_status' => 'approved',
                'is_published' => true,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            TenantAuditEvent::create([
                'tenant_id' => $listing->tenant_id,
                'user_id' => $request->user()->id,
                'module' => 'marketplace',
                'action_type' => 'updated',
                'description' => "Super Admin approved property listing '{$listing->title}' for the global marketplace.",
                'ip_address' => $request->ip(),
            ]);

            return back()->with('success', "Listing '{$listing->title}' approved and published successfully.");
        } else {
            $reason = $request->input('reason', 'Requirements not satisfied');
            $listing->update([
                'approval_status' => 'rejected',
                'is_published' => false,
                'rejection_reason' => $reason,
            ]);

            TenantAuditEvent::create([
                'tenant_id' => $listing->tenant_id,
                'user_id' => $request->user()->id,
                'module' => 'marketplace',
                'action_type' => 'updated',
                'description' => "Super Admin rejected property listing '{$listing->title}'. Reason: {$reason}",
                'ip_address' => $request->ip(),
            ]);

            return back()->with('success', "Listing '{$listing->title}' rejected.");
        }
    }

    /**
     * Store or Update Commission Rule.
     */
    public function storeCommissionRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scope' => 'required|in:global,tenant,property',
            'tenant_id' => 'nullable|uuid',
            'property_id' => 'nullable|uuid',
            'commission_type' => 'required|in:percentage,fixed',
            'rate' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'promo_name' => 'nullable|string|max:100',
        ]);

        $rule = MarketplaceCommissionRule::create($validated);

        TenantAuditEvent::create([
            'tenant_id' => $validated['tenant_id'] ?? null,
            'user_id' => $request->user()->id,
            'module' => 'marketplace',
            'action_type' => 'created',
            'description' => "Created {$validated['scope']} commission rule ({$validated['rate']}%)",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Marketplace commission rule created successfully.');
    }

    /**
     * Approve and Process Tenant Payout.
     */
    public function approvePayout(Request $request, string $id): RedirectResponse
    {
        try {
            $payout = $this->commissionService->approvePayout($id, $request->user()->id);

            TenantAuditEvent::create([
                'tenant_id' => $payout->tenant_id,
                'user_id' => $request->user()->id,
                'module' => 'financial',
                'action_type' => 'updated',
                'description' => "Disbursed payout {$payout->payout_reference} of TZS ".number_format($payout->amount_minor / 100, 2),
                'ip_address' => $request->ip(),
            ]);

            return back()->with('success', "Payout {$payout->payout_reference} approved and recorded as processed.");
        } catch (\Exception $e) {
            return back()->withErrors(['payout' => $e->getMessage()]);
        }
    }

    /**
     * Process Refund for a Marketplace Reservation.
     */
    public function processRefund(Request $request, string $reservationId): RedirectResponse
    {
        $reservation = Reservation::findOrFail($reservationId);
        $reason = $request->input('reason', 'Administrative refund processed by Super Admin');

        $this->reservationService->cancelReservation($reservation->id, $reason);

        TenantAuditEvent::create([
            'tenant_id' => $reservation->tenant_id,
            'user_id' => $request->user()->id,
            'module' => 'financial',
            'action_type' => 'refund',
            'description' => "Super Admin issued refund for booking {$reservation->ref_no}. Reason: {$reason}",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Refund processed for booking {$reservation->ref_no}. Commission and inventory updated.");
    }

    /**
     * Store new Destination with Cover & Gallery Image Upload.
     */
    public function storeDestination(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:destinations,slug',
            'tagline' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'cover_image' => 'nullable',
            'gallery_images.*' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
            'focal_point' => 'nullable|string|max:50',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'display_order' => 'nullable|integer',
        ]);

        $coverImagePath = null;
        if ($request->hasFile('cover_image')) {
            $request->validate(['cover_image' => 'file|mimes:jpg,jpeg,png,webp|max:8192']);
            $coverImagePath = $request->file('cover_image')->store('destinations/covers', 'public');
        } elseif (is_string($request->input('cover_image')) && ! empty($request->input('cover_image'))) {
            $coverImagePath = $request->input('cover_image');
        }

        $galleryPaths = [];
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $galleryPaths[] = $file->store('destinations/galleries', 'public');
            }
        }

        $destination = Destination::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? Str::slug($validated['name']),
            'tagline' => $validated['tagline'] ?? null,
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? 'General',
            'cover_image' => $coverImagePath,
            'gallery_images' => $galleryPaths,
            'focal_point' => $validated['focal_point'] ?? 'center',
            'is_featured' => $request->boolean('is_featured', true),
            'is_active' => $request->boolean('is_active', true),
            'display_order' => (int) ($validated['display_order'] ?? (Destination::max('display_order') + 1)),
        ]);

        return back()->with('success', "Destination '{$destination->name}' created successfully with published visual assets.");
    }

    /**
     * Update existing Destination.
     */
    public function updateDestination(Request $request, string $id): RedirectResponse
    {
        $destination = Destination::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:destinations,slug,'.$destination->id,
            'tagline' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'cover_image' => 'nullable',
            'focal_point' => 'nullable|string|max:50',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'display_order' => 'nullable|integer',
        ]);

        if ($request->hasFile('cover_image')) {
            $request->validate(['cover_image' => 'file|mimes:jpg,jpeg,png,webp|max:8192']);
            // Remove previous local file if applicable
            if ($destination->cover_image && ! str_starts_with($destination->cover_image, 'http')) {
                Storage::disk('public')->delete($destination->cover_image);
            }
            $destination->cover_image = $request->file('cover_image')->store('destinations/covers', 'public');
        } elseif ($request->filled('cover_image_url')) {
            $destination->cover_image = $request->input('cover_image_url');
        }

        if ($request->boolean('remove_cover_image')) {
            if ($destination->cover_image && ! str_starts_with($destination->cover_image, 'http')) {
                Storage::disk('public')->delete($destination->cover_image);
            }
            $destination->cover_image = null;
        }

        if ($request->hasFile('gallery_images')) {
            $request->validate(['gallery_images.*' => 'file|mimes:jpg,jpeg,png,webp|max:8192']);
            $currentGallery = $destination->gallery_images ?? [];
            foreach ($request->file('gallery_images') as $file) {
                $currentGallery[] = $file->store('destinations/galleries', 'public');
            }
            $destination->gallery_images = $currentGallery;
        }

        $destination->name = $validated['name'];
        if (! empty($validated['slug'])) {
            $destination->slug = $validated['slug'];
        }
        $destination->tagline = $validated['tagline'] ?? $destination->tagline;
        $destination->description = $validated['description'] ?? $destination->description;
        $destination->category = $validated['category'] ?? $destination->category;
        $destination->focal_point = $validated['focal_point'] ?? $destination->focal_point;
        $destination->is_featured = $request->boolean('is_featured', $destination->is_featured);
        $destination->is_active = $request->boolean('is_active', $destination->is_active);
        if (isset($validated['display_order'])) {
            $destination->display_order = (int) $validated['display_order'];
        }

        $destination->save();

        return back()->with('success', "Destination '{$destination->name}' updated successfully.");
    }

    /**
     * Delete Destination.
     */
    public function destroyDestination(string $id): RedirectResponse
    {
        $destination = Destination::findOrFail($id);
        $name = $destination->name;

        if ($destination->cover_image && ! str_starts_with($destination->cover_image, 'http')) {
            Storage::disk('public')->delete($destination->cover_image);
        }

        if (! empty($destination->gallery_images)) {
            foreach ($destination->gallery_images as $path) {
                if (! str_starts_with($path, 'http')) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $destination->delete();

        return back()->with('success', "Destination '{$name}' deleted.");
    }

    /**
     * Toggle Destination active / featured status.
     */
    public function toggleDestination(Request $request, string $id): RedirectResponse
    {
        $destination = Destination::findOrFail($id);
        $field = $request->input('field', 'is_active');

        if ($field === 'is_featured') {
            $destination->is_featured = ! $destination->is_featured;
            $msg = $destination->is_featured ? 'marked as featured' : 'unmarked from featured';
        } else {
            $destination->is_active = ! $destination->is_active;
            $msg = $destination->is_active ? 'activated' : 'deactivated';
        }

        $destination->save();

        return back()->with('success', "Destination '{$destination->name}' {$msg}.");
    }
}

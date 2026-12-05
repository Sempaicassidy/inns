<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceCustomer;
use App\Models\Reservation;
use App\Models\User;
use App\Services\UnifiedReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class MarketplaceCustomerController extends Controller
{
    public function __construct(
        protected UnifiedReservationService $reservationService
    ) {}

    /**
     * Show registration page.
     */
    public function showRegister(): Response
    {
        return Inertia::render('Marketplace/Customer/Register');
    }

    /**
     * Handle customer registration.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|string|email|max:100|unique:marketplace_customers,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $customer = MarketplaceCustomer::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        session(['marketplace_customer' => $customer]);

        return redirect()->route('marketplace.customer.bookings')->with('success', 'Account created successfully!');
    }

    /**
     * Show login page (Redirects to unified login).
     */
    public function showLogin(): RedirectResponse
    {
        if (session('marketplace_customer')) {
            return redirect()->route('marketplace.customer.bookings');
        }

        return redirect()->route('login');
    }

    /**
     * Handle customer & staff portal login.
     * Authenticates public guests to customer portal, or platform superadmins & hotelier staff to management dashboards.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim($credentials['email']);

        // 1. Authenticate Public Marketplace Customer
        $customer = MarketplaceCustomer::where('email', $loginInput)->first();

        if ($customer && Hash::check($credentials['password'], $customer->password)) {
            if (! $customer->is_active) {
                return back()->withErrors([
                    'email' => 'This account has been deactivated. Please contact support.',
                ]);
            }

            session(['marketplace_customer' => $customer]);

            return redirect()->route('marketplace.customer.bookings')->with('success', 'Welcome back!');
        }

        // 2. Authenticate Platform Super Admin or Tenant Hotelier Staff
        $user = User::where('email', $loginInput)->orWhere('username', $loginInput)->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            if ($user->status !== 'active') {
                return back()->withErrors([
                    'email' => 'This account is suspended or inactive. Please contact system administrator.',
                ]);
            }

            Auth::login($user, true);
            $request->session()->regenerate();
            $request->session()->forget(['impersonating_original_superadmin_id', 'impersonated_tenant_name', 'active_role']);

            if ($user->isSuperAdmin()) {
                session(['active_role' => 'super_admin']);

                return redirect()->route('saas-admin.index');
            }

            if ($user->hasMultipleRoles()) {
                session()->forget('active_role');

                return redirect()->route('role.select');
            }

            $singleRole = $user->roles_list[0] ?? $user->role ?? 'general_manager';
            session(['active_role' => $singleRole]);
            $targetRoute = User::getRoleDashboardRoute($singleRole);

            return redirect()->route($targetRoute);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Handle customer logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        session()->forget('marketplace_customer');

        return redirect()->route('marketplace.index')->with('success', 'You have been logged out.');
    }

    /**
     * Customer Booking History.
     */
    public function bookings(Request $request): Response|RedirectResponse
    {
        $customer = session('marketplace_customer');
        if (! $customer) {
            return redirect()->route('marketplace.customer.login');
        }

        $bookings = Reservation::where(function ($q) use ($customer) {
            $q->whereHas('guest', fn ($gq) => $gq->where('email', $customer->email))
                ->orWhere('created_by', $customer->id);
        })
            ->with(['property', 'marketplaceListing', 'reservationRooms.roomType', 'reservationRooms.room'])
            ->latest('created_at')
            ->get();

        return Inertia::render('Marketplace/Customer/Bookings', [
            'customer' => $customer,
            'bookings' => $bookings,
        ]);
    }

    /**
     * Cancel Booking by Customer (with cancellation policy check).
     */
    public function cancelBooking(Request $request, string $refNo): RedirectResponse
    {
        $customer = session('marketplace_customer');
        if (! $customer) {
            return redirect()->route('marketplace.customer.login');
        }

        $reservation = Reservation::where('ref_no', $refNo)
            ->with(['marketplaceListing', 'property'])
            ->firstOrFail();

        // Enforce ownership: guest email must match customer email
        if ($reservation->guest?->email !== $customer->email && $reservation->created_by !== $customer->id) {
            abort(403, 'Unauthorized to cancel this booking.');
        }

        $reason = $request->input('reason', 'Cancelled by guest via customer portal');

        $result = $this->reservationService->cancelReservation($reservation->id, $reason);

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', 'Booking cancelled successfully. Room inventory has been updated.');
    }
}

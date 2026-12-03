<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = Auth::user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        // Platform super admins and support impersonation bypass permission gating
        if ($user->isSuperAdmin() || session()->has('impersonating_original_superadmin_id')) {
            return $next($request);
        }

        // Check if user has ANY of the specified permissions (separated by pipe or arguments)
        $permList = [];
        foreach ($permissions as $p) {
            foreach (explode('|', $p) as $single) {
                $permList[] = trim($single);
            }
        }

        $authorized = false;
        foreach ($permList as $perm) {
            if ($user->hasPermission($perm)) {
                $authorized = true;
                break;
            }
        }

        if (! $authorized) {
            Log::warning('permission.access.denied', [
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
                'active_role' => $user->active_role,
                'required_permissions' => $permList,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            $message = 'Access Denied: You do not possess the required permission to perform this action.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'error' => 'Permission Denied',
                    'message' => $message,
                    'required_permissions' => $permList,
                    'active_role' => $user->active_role,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}

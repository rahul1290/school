<?php

namespace App\Http\Middleware;

use App\Models\ParentAccount;
use Closure;
use Illuminate\Http\Request;

class EnsureSanctumParent
{
    /**
     * Ensure the authenticated Sanctum user is an active ParentAccount.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! ($user instanceof ParentAccount)) {
            return response()->json([
                'message' => 'Forbidden. Parent authorization required.',
            ], 403);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your parent portal access is inactive. Please contact the school office.',
            ], 403);
        }

        return $next($request);
    }
}

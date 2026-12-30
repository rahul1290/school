<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureSanctumAdmin
{
    /**
     * Ensure the authenticated Sanctum user is an Admin User rather than a ParentAccount.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! ($user instanceof User)) {
            return response()->json([
                'message' => 'Forbidden. Admin authorization required.',
            ], 403);
        }

        return $next($request);
    }
}

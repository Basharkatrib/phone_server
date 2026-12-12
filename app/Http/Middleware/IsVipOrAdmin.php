<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsVipOrAdmin
{
    /**
     * Allow access only to VIP subscribers or administrators.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if ($user && ($user->is_vip || $user->isAdmin)) {
            return $next($request);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'VIP subscription is required to access partner vendor features.',
        ], 403);
    }
}

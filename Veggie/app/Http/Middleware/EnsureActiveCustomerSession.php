<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCustomerSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user()->fresh(['role']);
            if (!$user || $user->status !== 'active' || $user->role?->name !== 'customer') {
                // Keep the independent admin guard/session intact.
                Auth::guard('web')->logout();
            }
        }

        return $next($request);
    }
}

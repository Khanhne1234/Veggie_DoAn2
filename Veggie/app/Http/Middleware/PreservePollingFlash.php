<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreservePollingFlash
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } finally {
            // A background read should not consume a notice intended for the next page.
            if ($request->hasSession()) {
                $request->session()->reflash();
            }
        }
    }
}

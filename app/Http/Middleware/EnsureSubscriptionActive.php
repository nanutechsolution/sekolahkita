<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionActive
{
    public function __construct(protected SubscriptionService $subscriptions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->isSuperAdmin() || ! $user->foundation_id) {
            return $next($request);
        }

        // Billing page itself stays reachable so a suspended foundation can pay.
        if ($request->routeIs('langganan*') || $request->is('langganan*')) {
            return $next($request);
        }

        $foundation = $user->foundation;
        if ($foundation && ! $this->subscriptions->foundationIsUsable($foundation)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Langganan yayasan tidak aktif. Silakan perbarui di halaman langganan.'], 402);
            }

            return redirect()->route('langganan')->with('warning', 'Langganan yayasan Anda tidak aktif (trial berakhir / ditangguhkan). Data Anda aman dan tidak terhapus — silakan perbarui langganan untuk melanjutkan.');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBranchBillingAccess
{
    /**
     * Stage 4 enforcement: redirect suspended branches (> grace + soft-lock days overdue)
     * to the dedicated Billing Suspended page while keeping customer devices protected.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBranchScoped()) {
            $branch = $user->branch;

            if ($branch && !$branch->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('error', 'Cabang Anda sedang dinonaktifkan oleh Administrator.');
            }

            if ($branch) {
                $billing = $branch->getBillingStage();
                if ($billing['is_suspended'] && !$request->routeIs('billing.suspended')) {
                    return redirect()->route('billing.suspended');
                }
            }
        }

        return $next($request);
    }
}

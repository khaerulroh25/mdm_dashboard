<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBranchTrial
{
    /**
     * Enforce both Trial expiry and Stage 3/4 Billing Soft-Lock on operational actions
     * (enrollment QR generation, remote commands, lock/unlock, policy switch, sync).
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

            if ($branch && $branch->isTrialExpired()) {
                return back()->with(
                    'error',
                    'Masa Coba Gratis Anda telah berakhir pada ' . $branch->trial_ends_at->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB. Silakan hubungi tim KitaPantau via WhatsApp untuk upgrade akun, atau klik "Lepaskan Perangkat (Lunas)" jika ingin melepas HP uji coba.'
                );
            }

            if ($branch) {
                $billing = $branch->getBillingStage();
                if ($billing['is_suspended']) {
                    return redirect()->route('billing.suspended');
                }
                if ($billing['is_restricted']) {
                    $bill = $branch->calculateCurrentBill();
                    return back()->with(
                        'error',
                        "Fitur ini dikunci sementara karena tagihan langganan cabang ({$bill['formatted_total']}) telah melewati masa tenggang (H+{$billing['overdue_days']}). Seluruh HP nasabah Anda tetap aman terproteksi. Silakan selesaikan pembayaran dan konfirmasi ke Admin KitaPantau via WhatsApp."
                    );
                }
            }
        }

        return $next($request);
    }
}

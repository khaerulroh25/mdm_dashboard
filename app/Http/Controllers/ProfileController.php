<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\AuditLog;

class ProfileController extends Controller
{
    /**
     * Show the self-service change password page for any authenticated user.
     */
    public function editPassword()
    {
        $user = auth()->user()->load('branch');

        return view('profile.password', compact('user'));
    }

    /**
     * Validate current password and update the authenticated user's password.
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $throttleKey = 'change-password:' . $user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('error', "Terlalu banyak percobaan salah. Silakan coba lagi dalam {$seconds} detik.");
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required'         => 'Password baru wajib diisi.',
            'password.min'              => 'Password baru minimal 6 karakter.',
            'password.confirmed'        => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withErrors(['current_password' => 'Password saat ini yang Anda masukkan tidak sesuai.'])
                ->with('error', 'Password saat ini tidak sesuai.');
        }

        if (Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['password' => 'Password baru harus berbeda dari password saat ini.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        AuditLog::log('CHANGE_PASSWORD', 'User', (string) $user->id, [
            'username'  => $user->username,
            'branch_id' => $user->branch_id,
        ]);

        return back()->with('success', 'Password akun Anda berhasil diperbarui! Gunakan password baru pada login berikutnya.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Enterprise;
use App\Models\User;

class AuthController extends Controller
{
    public const TRIAL_PERMISSIONS = [
        'devices.view',
        'devices.sync',
        'devices.command',
        'devices.edit',
        'devices.release',
        'enrollment.manage',
    ];

    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $trialConfig = AppSetting::trialConfig();

        return view('auth.login', compact('trialConfig'));
    }

    public function loginAction(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'login-attempt:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('error', "Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam {$seconds} detik.");
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt(['username' => $credentials['username'], 'password' => $credentials['password']], $remember)) {
            $user = Auth::user()->load('branch');

            if ($user->isBranchScoped() && $user->branch && !$user->branch->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only('username', 'remember'))
                    ->with('error', 'Akun cabang Anda saat ini sedang dinonaktifkan oleh Administrator. Silakan hubungi tim KitaPantau.');
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            AuditLog::log('USER_LOGIN', 'User', (string) Auth::id(), ['username' => $user->username]);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, <strong>' . e($user->name ?? $user->username) . '</strong>!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput($request->only('username', 'remember'))
            ->withErrors(['username' => 'Username atau password yang Anda masukkan salah.'])
            ->with('error', 'Username atau password yang Anda masukkan salah.');
    }

    public function register()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $trialConfig = AppSetting::trialConfig();

        return view('auth.register', compact('trialConfig'));
    }

    public function registerAction(Request $request)
    {
        $trialConfig = AppSetting::trialConfig();

        if (!$trialConfig['enabled']) {
            return back()->with('error', 'Pendaftaran Coba Gratis sedang ditutup sementara. Silakan hubungi tim KitaPantau melalui WhatsApp.');
        }

        // Honeypot anti-bot check
        if ($request->filled('website')) {
            return back()->with('error', 'Permintaan pendaftaran tidak valid.');
        }

        $throttleKey = 'register-attempt:' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->with('error', "Terlalu banyak pendaftaran dari perangkat Anda. Silakan coba lagi dalam {$minutes} menit.");
        }

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'business_name' => ['required', 'string', 'max:150'],
            'phone'         => ['required', 'string', 'min:9', 'max:30'],
            'email'         => ['required', 'email', 'max:150', 'unique:users,email'],
            'username'      => ['required', 'string', 'alpha_dash', 'min:4', 'max:40', 'unique:users,username'],
            'password'      => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required'          => 'Nama lengkap wajib diisi.',
            'business_name.required' => 'Nama toko / perusahaan wajib diisi.',
            'phone.required'         => 'Nomor WhatsApp wajib diisi.',
            'email.unique'           => 'Email ini sudah terdaftar. Silakan login atau gunakan email lain.',
            'username.unique'        => 'Username sudah digunakan. Pilih username lain.',
            'username.alpha_dash'    => 'Username hanya boleh berisi huruf, angka, garis bawah (_), atau tanda hubung (-).',
            'password.confirmed'     => 'Konfirmasi password tidak cocok.',
        ]);

        RateLimiter::hit($throttleKey, 3600);

        $activeEnterprise = Enterprise::getActiveEnterprise();
        $maxDevices = $trialConfig['max_devices'];
        $durationDays = $trialConfig['duration_days'];
        $trialEndsAt = now()->addDays($durationDays);

        [$branch, $user] = DB::transaction(function () use ($validated, $activeEnterprise, $maxDevices, $trialEndsAt) {
            $branch = Branch::create([
                'code'              => Branch::generateCode($validated['business_name']),
                'name'              => trim($validated['business_name']),
                'contact_phone'     => trim($validated['phone']),
                'address'           => 'Akun Coba Gratis (Self-Register)',
                'enterprise_id'     => $activeEnterprise?->id,
                'default_policy_id' => 'Mode_kiosk',
                'is_active'         => true,
                'is_trial'          => true,
                'max_devices'       => $maxDevices,
                'trial_ends_at'     => $trialEndsAt,
            ]);

            $user = User::create([
                'username'    => strtolower(trim($validated['username'])),
                'name'        => trim($validated['name']),
                'email'       => strtolower(trim($validated['email'])),
                'password'    => Hash::make($validated['password']),
                'role'        => 'operator',
                'branch_id'   => $branch->id,
                'permissions' => self::TRIAL_PERMISSIONS,
            ]);

            return [$branch, $user];
        });

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::log('TRIAL_REGISTER', 'Branch', (string) $branch->id, [
            'branch_code'   => $branch->code,
            'business_name' => $branch->name,
            'contact_phone' => $branch->contact_phone,
            'username'      => $user->username,
            'email'         => $user->email,
            'max_devices'   => $maxDevices,
            'trial_ends_at' => $trialEndsAt->toDateTimeString(),
        ]);

        return redirect()->route('dashboard')
            ->with('success', "Selamat datang di <strong>KitaPantau</strong>, <strong>" . e($user->name) . "</strong>! Akun Coba Gratis Anda aktif selama <strong>{$durationDays} hari</strong> dengan kuota <strong>{$maxDevices} perangkat</strong>.");
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLog::log('USER_LOGOUT', 'User', (string) Auth::id(), ['username' => Auth::user()->username]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}

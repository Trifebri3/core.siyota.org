<?php

namespace App\Http\Controllers\Sso;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\User;
use App\Models\UserApplicationAccess;
use App\Services\AuditLogService;
use App\Services\OutboxEventService;
use App\Services\YotaIdGenerator;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AccountAuthController extends Controller
{
    public function showLogin(Request $request, OidcBrokerController $broker): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->continueAfterAuth($request->user(), $request, $broker);
        }

        return view('account.auth.login', [
            'hasPendingSso' => $request->session()->has('sso_pending_auth'),
        ]);
    }

    public function login(Request $request, AuditLogService $audit, OidcBrokerController $broker): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user && empty($user->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun ini terdaftar menggunakan Google. Silakan masuk lewat tombol Google atau atur kata sandi melalui menu Lupa Kata Sandi.']);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $validated['password']], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $user = $request->user();
        if (in_array($user->account_status, ['suspended', 'deactivated'], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun YOTA Anda sedang dinonaktifkan. Hubungi admin ekosistem.']);
        }

        $request->session()->regenerate();
        $request->session()->put('sso_sid', (string) Str::uuid());

        $audit->record(
            action: 'sso.local.login',
            resourceType: 'user',
            resourceId: $user->id,
            metadata: ['yota_id' => $user->yota_id],
            request: $request,
            actorUserId: $user->id,
        );

        return $this->continueAfterAuth($user, $request, $broker);
    }

    public function showRegister(Request $request, OidcBrokerController $broker): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->continueAfterAuth($request->user(), $request, $broker);
        }

        return view('account.auth.register', [
            'hasPendingSso' => $request->session()->has('sso_pending_auth'),
        ]);
    }

    public function register(
        Request $request,
        YotaIdGenerator $yotaIdGenerator,
        OutboxEventService $outbox,
        AuditLogService $audit,
    ): RedirectResponse {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan menu Lupa Kata Sandi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));

        $user = DB::transaction(function () use ($validated, $email, $yotaIdGenerator, $outbox) {
            $user = User::create([
                'yota_id' => $yotaIdGenerator->next(),
                'keycloak_sub' => 'local:'.(string) Str::uuid(),
                'full_name' => trim($validated['full_name']),
                'email' => $email,
                'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
                'password' => $validated['password'],
                'account_status' => 'pending_verification',
                'email_verified_at' => null,
            ]);

            if ($hub = Application::where('code', 'hub')->first()) {
                UserApplicationAccess::firstOrCreate(
                    ['user_id' => $user->id, 'application_id' => $hub->id],
                    ['status' => 'granted', 'granted_at' => now()]
                );
            }

            $outbox->record(
                eventName: 'user.registered',
                aggregateId: $user->id,
                payload: [
                    'user_id' => $user->id,
                    'yota_id' => $user->yota_id,
                    'provider' => 'local',
                ],
                sourceApplication: 'core',
            );

            return $user;
        });

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->put('sso_sid', (string) Str::uuid());

        $audit->record(
            action: 'sso.local.registered',
            resourceType: 'user',
            resourceId: $user->id,
            metadata: ['yota_id' => $user->yota_id],
            request: $request,
            actorUserId: $user->id,
        );

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email verifikasi saat registrasi', ['email' => $user->email, 'error' => $e->getMessage()]);

            return redirect()->route('verification.notice')
                ->with('warning', 'Akun berhasil dibuat, tetapi pengiriman email verifikasi mengalami kendala. Silakan klik tombol Kirim Ulang Email Verifikasi.');
        }

        return redirect()->route('verification.notice')
            ->with('status', 'Akun Anda berhasil dibuat. Silakan cek kotak masuk email untuk memverifikasi alamat email Anda.');
    }

    public function showVerifyNotice(Request $request, OidcBrokerController $broker): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return $this->continueAfterAuth($user, $request, $broker);
        }

        return view('account.auth.verify-email', [
            'user' => $user,
        ]);
    }

    public function verifyEmail(
        EmailVerificationRequest $request,
        AuditLogService $audit,
        OidcBrokerController $broker,
    ): RedirectResponse {
        $request->fulfill();

        $user = $request->user();
        if ($user->account_status === 'pending_verification') {
            $user->update(['account_status' => 'active']);
        }

        $audit->record(
            action: 'account.email.verified',
            resourceType: 'user',
            resourceId: $user->id,
            metadata: ['yota_id' => $user->yota_id],
            request: $request,
            actorUserId: $user->id,
        );

        return $this->continueAfterAuth($user, $request, $broker);
    }

    public function resendVerification(Request $request, OidcBrokerController $broker): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return $this->continueAfterAuth($user, $request, $broker);
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim ulang email verifikasi', ['email' => $user->email, 'error' => $e->getMessage()]);

            return back()->with('warning', 'Pengiriman email verifikasi gagal diproses. Pastikan konfigurasi email server sudah aktif atau coba beberapa saat lagi.');
        }

        return back()->with('status', 'Tautan verifikasi baru telah dikirim ke email Anda.');
    }

    public function showForgotPassword(): View
    {
        return view('account.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        try {
            $status = Password::sendResetLink([
                'email' => strtolower(trim($validated['email'])),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email reset kata sandi', ['email' => $validated['email'], 'error' => $e->getMessage()]);

            return back()->withErrors(['email' => 'Gagal mengirim email atur ulang kata sandi. Periksa konfigurasi email server atau coba lagi nanti.']);
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Permintaan terlalu sering. Silakan tunggu sebentar sebelum mengirim ulang tautan reset.']);
        }

        return back()->with('status', 'Jika email terdaftar di Pusat Akun YOTA, tautan atur ulang kata sandi telah dikirim ke kotak masuk Anda.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('account.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $status = Password::reset(
            [
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'account_status' => $user->account_status === 'pending_verification' ? 'active' : $user->account_status,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Kata sandi Anda berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.']);
    }

    public function logoutLocal(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('sso_pending_auth');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (is_array($pending)) {
            $request->session()->put('sso_pending_auth', $pending);
        }

        return redirect()->route('login');
    }

    private function continueAfterAuth(User $user, Request $request, OidcBrokerController $broker): RedirectResponse
    {
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if (! $user->hasUploadedProfilePhoto()) {
            return redirect()->route('account.photo.show');
        }

        $pending = $request->session()->pull('sso_pending_auth');
        if (is_array($pending)) {
            return $broker->completePendingAuthorization($user, $pending, $request);
        }

        return redirect()->away(env('YOTA_HUB_URL', 'https://hub.siyota.or.id'));
    }
}

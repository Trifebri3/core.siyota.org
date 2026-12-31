<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Application;
use App\Models\User;
use App\Models\UserApplicationAccess;
use App\Services\AuditLogService;
use App\Services\OutboxEventService;
use App\Services\YotaIdGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('yota_id', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('account_status')) {
            $query->where('account_status', $status);
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return $this->paginated(
            $query->latest()->paginate($perPage),
            'Users retrieved successfully'
        );
    }

    public function sync(
        Request $request,
        YotaIdGenerator $yotaIdGenerator,
        OutboxEventService $outbox,
        AuditLogService $audit,
    ): JsonResponse {
        $validated = $request->validate([
            'keycloak_sub' => ['required', 'string', 'max:100'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar_url' => ['nullable', 'string', 'max:2000'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        $email = strtolower(trim($validated['email']));
        $emailVerified = (bool) ($validated['email_verified'] ?? false);

        [$user, $wasCreated] = DB::transaction(function () use ($validated, $email, $emailVerified, $yotaIdGenerator, $outbox) {
            $existing = User::where('keycloak_sub', $validated['keycloak_sub'])->first();

            if ($existing) {
                $existing->fill([
                    'full_name' => $validated['full_name'],
                    'email' => $email,
                    'phone' => $validated['phone'] ?? $existing->phone,
                    'avatar_url' => ! empty($validated['avatar_url']) ? $validated['avatar_url'] : $existing->avatar_url,
                    'email_verified_at' => $emailVerified ? ($existing->email_verified_at ?? now()) : $existing->email_verified_at,
                    'account_status' => $emailVerified && $existing->account_status === 'pending_verification'
                        ? 'active'
                        : $existing->account_status,
                ])->save();

                return [$existing, false];
            }

            $user = User::create([
                'yota_id' => $yotaIdGenerator->next(),
                'keycloak_sub' => $validated['keycloak_sub'],
                'full_name' => $validated['full_name'],
                'email' => $email,
                'phone' => $validated['phone'] ?? null,
                'avatar_url' => $validated['avatar_url'] ?? null,
                'account_status' => $emailVerified ? 'active' : 'pending_verification',
                'email_verified_at' => $emailVerified ? now() : null,
            ]);

            // Default access to YOTA Hub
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
                    'account_status' => $user->account_status,
                ],
                sourceApplication: 'core',
            );

            return [$user, true];
        });

        $audit->record(
            action: $wasCreated ? 'user.created' : 'user.synced',
            resourceType: 'user',
            resourceId: $user->id,
            metadata: ['yota_id' => $user->yota_id],
            request: $request,
        );

        return $this->success(
            $user,
            $wasCreated ? 'User created successfully' : 'User synchronized successfully',
            $wasCreated ? 201 : 200
        );
    }

    public function show(User $user): JsonResponse
    {
        return $this->success($user, 'User retrieved successfully');
    }

    public function update(Request $request, User $user, OutboxEventService $outbox, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['sometimes', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar_url' => ['nullable', 'url'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($user, $validated, $outbox) {
            $user->update($validated);

            $outbox->record(
                eventName: 'user.profile.updated',
                aggregateId: $user->id,
                payload: [
                    'user_id' => $user->id,
                    'yota_id' => $user->yota_id,
                    'updated_fields' => array_keys($validated),
                ],
            );
        });

        $audit->record('user.updated', 'user', $user->id, ['fields' => array_keys($validated)], $request);

        return $this->success($user->fresh(), 'User updated successfully');
    }

    public function memberships(User $user): JsonResponse
    {
        return $this->success(
            $user->memberships()->with('organization:id,name,slug,type')->get(),
            'User memberships retrieved successfully'
        );
    }

    public function applications(User $user): JsonResponse
    {
        $apps = $user->applicationAccess()
            ->where('status', 'granted')
            ->with('application')
            ->get()
            ->pluck('application')
            ->filter()
            ->values();

        return $this->success($apps, 'User application access retrieved successfully');
    }

    public function grantAccess(Request $request, User $user, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate([
            'application_code' => ['required', 'string', 'exists:applications,code'],
        ]);

        $application = Application::where('code', $validated['application_code'])->firstOrFail();

        $access = UserApplicationAccess::updateOrCreate(
            ['user_id' => $user->id, 'application_id' => $application->id],
            [
                'status' => 'granted',
                'granted_by' => $request->user()?->id,
                'granted_at' => now(),
                'revoked_at' => null,
            ]
        );

        $audit->record('user.access.granted', 'user_application_access', $access->id, [
            'user_id' => $user->id,
            'application_code' => $application->code,
        ], $request);

        return $this->success($access->load('application'), 'Application access granted', 201);
    }

    public function revokeAccess(Request $request, User $user, string $app, AuditLogService $audit): Response
    {
        $application = Application::where('code', $app)->firstOrFail();

        $access = UserApplicationAccess::where('user_id', $user->id)
            ->where('application_id', $application->id)
            ->first();

        if ($access) {
            $access->update(['status' => 'revoked', 'revoked_at' => now()]);
            $audit->record('user.access.revoked', 'user_application_access', $access->id, [
                'user_id' => $user->id,
                'application_code' => $application->code,
            ], $request);
        }

        return response()->noContent();
    }

    public function ssoRegister(
        Request $request,
        YotaIdGenerator $yotaIdGenerator,
        OutboxEventService $outbox,
        AuditLogService $audit,
    ): JsonResponse {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar di SIYOTA Core.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.mixed' => 'Kata sandi wajib mengandung huruf kapital dan huruf kecil.',
            'password.numbers' => 'Kata sandi wajib mengandung minimal 1 angka.',
            'password.symbols' => 'Kata sandi wajib mengandung minimal 1 simbol (contoh: @, #, !, $, _).',
        ]);

        $email = strtolower(trim($validated['email']));

        try {
            $user = DB::transaction(function () use ($validated, $email, $yotaIdGenerator, $outbox) {
                $user = User::create([
                    'yota_id' => $yotaIdGenerator->next(),
                    'keycloak_sub' => 'local:'.(string) \Illuminate\Support\Str::uuid(),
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

                try {
                    $outbox->record(
                        eventName: 'user.registered',
                        aggregateId: $user->id,
                        payload: [
                            'user_id' => $user->id,
                            'yota_id' => $user->yota_id,
                            'provider' => 'hub_sso',
                        ],
                        sourceApplication: 'hub',
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Outbox ssoRegister dilewati', ['error' => $e->getMessage()]);
                }

                return $user;
            });

            try {
                $audit->record('user.sso_registered', 'user', $user->id, [
                    'yota_id' => $user->yota_id,
                    'source' => 'yota-hub',
                ], $request);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Audit ssoRegister dilewati', ['error' => $e->getMessage()]);
            }

            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal mengirim email verifikasi ssoRegister', ['email' => $email, 'error' => $e->getMessage()]);
            }

            return $this->success([
                'id' => $user->id,
                'yota_id' => $user->yota_id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'account_status' => $user->account_status,
                'requires_verification' => true,
            ], 'Akun dibuat. Silakan cek email Anda untuk verifikasi sebelum masuk.', 201);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ssoRegister gagal', ['email' => $email, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Gagal menyimpan akun ke SIYOTA Core: '.$e->getMessage(),
            ], 422);
        }
    }

    public function ssoAuthenticate(Request $request): JsonResponse
    {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            return response()->json(['message' => 'Akun dengan email tersebut belum terdaftar di SIYOTA Core.'], 422);
        }

        if (empty($user->password)) {
            return response()->json(['message' => 'Akun ini terdaftar menggunakan Google. Silakan masuk melalui tombol Google.'], 422);
        }

        if (! \Illuminate\Support\Facades\Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi tidak sesuai.'], 422);
        }

        if ($user->account_status === 'suspended') {
            return response()->json(['message' => 'Akun SIYOTA Anda sedang dinonaktifkan. Hubungi administrator.'], 403);
        }

        if (! $user->hasVerifiedEmail() || $user->account_status === 'pending_verification') {
            return response()->json([
                'message' => 'Email Anda belum diverifikasi. Silakan cek kotak masuk email untuk klik tautan verifikasi dari SIYOTA Core.',
                'requires_verification' => true,
            ], 403);
        }

        $avatarUrl = $user->avatar_url;
        if ($avatarUrl && str_starts_with($avatarUrl, '/')) {
            $avatarUrl = rtrim((string) config('app.url'), '/').$avatarUrl;
        }

        return $this->success([
            'id' => $user->id,
            'yota_id' => $user->yota_id,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'avatar_url' => $avatarUrl,
            'account_status' => $user->account_status,
        ], 'Autentikasi SIYOTA Core berhasil');
    }

    public function ssoForgotPassword(Request $request): JsonResponse
    {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));

        try {
            $status = \Illuminate\Support\Facades\Password::sendResetLink(['email' => $email]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal mengirim email atur ulang kata sandi. Periksa konfigurasi email server.',
            ], 500);
        }

        if ($status === \Illuminate\Support\Facades\Password::RESET_THROTTLED) {
            return response()->json([
                'message' => 'Permintaan terlalu sering. Silakan tunggu sebentar sebelum mengirim ulang.',
            ], 429);
        }

        return $this->success([], 'Jika email terdaftar di SIYOTA Core, tautan atur ulang kata sandi telah dikirim.');
    }

    public function ssoResetPassword(Request $request): JsonResponse
    {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $status = \Illuminate\Support\Facades\Password::reset(
            [
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => \Illuminate\Support\Str::random(60),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'account_status' => $user->account_status === 'pending_verification' ? 'active' : $user->account_status,
                ])->save();

                event(new \Illuminate\Auth\Events\PasswordReset($user));
            }
        );

        if ($status === \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            return $this->success([], 'Kata sandi SIYOTA ID berhasil diperbarui.');
        }

        return response()->json([
            'message' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.',
        ], 422);
    }

    public function ssoChangePassword(Request $request): JsonResponse
    {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'current_password' => ['nullable', 'string'],
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();
        if (! $user) {
            return response()->json(['message' => 'Akun SIYOTA Core tidak ditemukan.'], 404);
        }

        if (! empty($user->password)) {
            $current = (string) ($validated['current_password'] ?? '');
            if ($current === '' || ! \Illuminate\Support\Facades\Hash::check($current, $user->password)) {
                return response()->json(['message' => 'Kata sandi saat ini tidak sesuai.'], 422);
            }
        }

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();

        return $this->success([], 'Kata sandi SIYOTA Core berhasil diperbarui.');
    }

    public function ssoResendVerification(Request $request): JsonResponse
    {
        $expectedKey = (string) env('ECOSYSTEM_SYNC_KEY', 'siyota-ecosystem-sync');
        $providedKey = (string) $request->header('X-Ecosystem-Key', '');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $providedKey), 401, 'Unauthorized ecosystem key.');

        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();
        if (! $user) {
            return response()->json(['message' => 'Email tidak terdaftar di SIYOTA Core.'], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->success([], 'Email Anda sudah terverifikasi. Silakan langsung masuk.');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim ulang verifikasi', ['email' => $user->email, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Gagal mengirim email verifikasi. Periksa konfigurasi SMTP server SIYOTA Core.'], 500);
        }

        return $this->success([], 'Tautan verifikasi baru telah dikirim ke email Anda.');
    }
}

<?php

namespace App\Http\Controllers\Sso;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountPhotoController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        return view('account.complete-photo', [
            'user' => $user,
            'hasPendingSso' => $request->session()->has('sso_pending_auth'),
        ]);
    }

    public function store(Request $request, AuditLogService $audit, OidcBrokerController $broker): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'photo.required' => 'Foto profil wajib diunggah untuk melanjutkan.',
            'photo.image' => 'File harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $file = $validated['photo'];
        $dir = public_path('uploads/avatars');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = $user->id.'_'.time().'.'.$file->getClientOriginalExtension();
        $file->move($dir, $filename);

        $avatarUrl = rtrim((string) config('app.url'), '/').'/uploads/avatars/'.$filename;

        $user->update([
            'avatar_url' => $avatarUrl,
            'photo_uploaded_at' => now(),
        ]);

        $audit->record(
            action: 'account.photo.uploaded',
            resourceType: 'user',
            resourceId: $user->id,
            metadata: ['yota_id' => $user->yota_id, 'avatar_url' => $avatarUrl],
            request: $request,
            actorUserId: $user->id,
        );

        $pending = $request->session()->pull('sso_pending_auth');
        if (is_array($pending)) {
            return $broker->completePendingAuthorization($user, $pending, $request);
        }

        return redirect()->away(env('YOTA_HUB_URL', 'https://hub.siyota.or.id'));
    }
}

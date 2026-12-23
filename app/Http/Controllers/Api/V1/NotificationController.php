<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->notifications()->latest();

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return $this->paginated($query->paginate($perPage), 'Notifications retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'channel' => ['required', 'in:in_app,email,whatsapp,push'],
            'title' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string'],
            'action_url' => ['nullable', 'url'],
            'metadata' => ['nullable', 'array'],
        ]);

        $notification = Notification::create($validated);

        return $this->success($notification, 'Notification created', 201);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->update(['read_at' => now()]);

        return $this->success($notification->fresh(), 'Notification marked as read');
    }

    public function bulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['uuid', 'exists:users,id'],
            'channel' => ['required', 'in:in_app,email,whatsapp,push'],
            'title' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string'],
            'action_url' => ['nullable', 'url'],
        ]);

        $count = 0;
        foreach ($validated['user_ids'] as $userId) {
            Notification::create([
                'user_id' => $userId,
                'channel' => $validated['channel'],
                'title' => $validated['title'],
                'message' => $validated['message'],
                'action_url' => $validated['action_url'] ?? null,
            ]);
            $count++;
        }

        return $this->success(['dispatched' => $count], 'Bulk notifications queued', 202);
    }
}

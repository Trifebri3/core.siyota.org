<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Membership;
use App\Services\AuditLogService;
use App\Services\OutboxEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MembershipController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Membership::query()->with(['user:id,yota_id,full_name', 'organization:id,name,slug']);

        foreach (['organization_id', 'membership_type', 'status'] as $filter) {
            if ($value = $request->query($filter)) {
                $query->where($filter, $value);
            }
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return $this->paginated($query->latest()->paginate($perPage), 'Memberships retrieved successfully');
    }

    public function store(Request $request, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'membership_type' => ['required', 'in:member,volunteer,board,partner,alumni'],
            'notes' => ['nullable', 'string'],
        ]);

        $membership = Membership::create($validated + ['status' => 'applicant']);

        $audit->record('membership.created', 'membership', $membership->id, $validated, $request);

        return $this->success($membership, 'Membership created successfully', 201);
    }

    public function show(Membership $membership): JsonResponse
    {
        return $this->success($membership->load(['user', 'organization']), 'Membership retrieved successfully');
    }

    public function update(Request $request, Membership $membership): JsonResponse
    {
        $validated = $request->validate([
            'expires_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $membership->update($validated);

        return $this->success($membership->fresh(), 'Membership updated successfully');
    }

    public function approve(Request $request, Membership $membership, OutboxEventService $outbox, AuditLogService $audit): JsonResponse
    {
        DB::transaction(function () use ($request, $membership, $outbox) {
            $membership->update([
                'status' => 'active',
                'joined_at' => $membership->joined_at ?? now(),
                'approved_by' => $request->user()?->id,
            ]);

            $outbox->record(
                eventName: 'membership.approved',
                aggregateId: $membership->id,
                payload: [
                    'membership_id' => $membership->id,
                    'user_id' => $membership->user_id,
                    'organization_id' => $membership->organization_id,
                    'membership_type' => $membership->membership_type,
                ],
            );
        });

        $audit->record('membership.approved', 'membership', $membership->id, [], $request);

        return $this->success($membership->fresh(), 'Membership approved successfully');
    }

    public function reject(Request $request, Membership $membership, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string']]);

        $membership->update([
            'status' => 'rejected',
            'notes' => $validated['reason'] ?? $membership->notes,
            'approved_by' => $request->user()?->id,
        ]);

        $audit->record('membership.rejected', 'membership', $membership->id, $validated, $request);

        return $this->success($membership->fresh(), 'Membership rejected');
    }

    public function suspend(Request $request, Membership $membership, OutboxEventService $outbox, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string']]);

        DB::transaction(function () use ($membership, $validated, $outbox) {
            $membership->update([
                'status' => 'revoked',
                'notes' => $validated['reason'] ?? $membership->notes,
            ]);

            $outbox->record(
                eventName: 'membership.revoked',
                aggregateId: $membership->id,
                payload: [
                    'membership_id' => $membership->id,
                    'user_id' => $membership->user_id,
                    'organization_id' => $membership->organization_id,
                    'membership_type' => $membership->membership_type,
                ],
            );
        });

        $audit->record('membership.revoked', 'membership', $membership->id, $validated, $request);

        return $this->success($membership->fresh(), 'Membership suspended/revoked');
    }
}

<?php

namespace App\Services;

use App\Exceptions\Domain\ValidationException;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UserApprovalService
{
    protected int $maxResubmit = 3;

    public function listPending(array $filters = [])
    {
        $query = User::with(['role', 'companyProfile'])
            ->where('approval_status', User::STATUS_APPROVAL_PENDING);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        if (!empty($filters['role_id'])) {
            $query->where('role_id', $filters['role_id']);
        }

        return $query->orderBy('created_at', 'asc')
            ->paginate($filters['per_page'] ?? 10);
    }

    public function detail(int $id): User
    {
        return User::with(['role', 'companyProfile'])->findOrFail($id);
    }

    public function approve(int $id, int $approverId): User
    {
        return DB::transaction(function () use ($id, $approverId) {
            $user = User::lockForUpdate()->findOrFail($id);

            if ($user->approval_status !== User::STATUS_APPROVAL_PENDING) {
                throw new ValidationException('User ini tidak dalam status menunggu persetujuan.');
            }

            $user->approval_status = User::STATUS_APPROVAL_APPROVED;
            $user->status = true;
            $user->approved_by = $approverId;
            $user->approved_at = now();
            $user->rejected_by = null;
            $user->rejected_at = null;
            $user->rejection_reason = null;
            $user->save();

            return $user;
        });
    }

    public function reject(int $id, int $rejectorId, string $reason): User
    {
        return DB::transaction(function () use ($id, $rejectorId, $reason) {
            $user = User::lockForUpdate()->findOrFail($id);

            if ($user->approval_status !== User::STATUS_APPROVAL_PENDING) {
                throw new ValidationException('User ini tidak dalam status menunggu persetujuan.');
            }

            $user->approval_status = User::STATUS_APPROVAL_REJECTED;
            $user->status = false;
            $user->rejection_reason = $reason;
            $user->rejected_by = $rejectorId;
            $user->rejected_at = now();
            $user->approved_by = null;
            $user->approved_at = null;
            $user->save();

            // if ($user->resubmit_count >= $this->maxResubmit) {
            //     $user->approval_status = User::STATUS_APPROVAL_BLOCKED;
            //     $user->save();
            // }

            return $user;
        });
    }
}
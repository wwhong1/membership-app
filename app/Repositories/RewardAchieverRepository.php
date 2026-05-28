<?php

namespace App\Repositories;

use App\Models\RewardAchiever;
use App\Repositories\Interfaces\RewardAchieverRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RewardAchieverRepository implements RewardAchieverRepositoryInterface
{
    public function search(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = RewardAchiever::with([
                'member' => function ($q) {
                    $q->withCount('referrals');
                },
                'promotion',
                'rewardTier',
            ])
            ->orderBy('recorded_date', 'desc');

        if (!empty($filters['date_from'])) {
            $query->whereDate('recorded_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('recorded_date', '<=', $filters['date_to']);
        }
        if (!empty($filters['member_id'])) {
            $query->where('member_id', $filters['member_id']);
        }
        if (!empty($filters['promotion_id'])) {
            $query->where('promotion_id', $filters['promotion_id']);
        }

        return $query->paginate($perPage);
    }

    public function existsForTier(int $memberId, int $promotionId, int $tierId, int $incrementIndex = 0): bool
    {
        return RewardAchiever::where('member_id', $memberId)
            ->where('promotion_id', $promotionId)
            ->where('reward_tier_id', $tierId)
            ->where('tier_increment_index', $incrementIndex)
            ->exists();
    }

    public function create(array $data): RewardAchiever
    {
        return RewardAchiever::create($data);
    }

    public function getCountForMemberPromotion(int $memberId, int $promotionId): int
    {
        return RewardAchiever::where('member_id', $memberId)
            ->where('promotion_id', $promotionId)
            ->count();
    }
}

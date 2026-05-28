<?php

namespace App\Repositories\Interfaces;

use App\Models\RewardAchiever;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface RewardAchieverRepositoryInterface
{
    public function search(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function existsForTier(int $memberId, int $promotionId, int $tierId, int $incrementIndex = 0): bool;

    public function create(array $data): RewardAchiever;

    public function getCountForMemberPromotion(int $memberId, int $promotionId): int;
}

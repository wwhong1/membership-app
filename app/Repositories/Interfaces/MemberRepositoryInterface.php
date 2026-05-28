<?php

namespace App\Repositories\Interfaces;

use App\Models\Member;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MemberRepositoryInterface
{
    public function search(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function findById(int $id): ?Member;

    public function findByReferralCode(string $code): ?Member;

    public function create(array $data): Member;

    public function update(int $id, array $data): Member;

    public function delete(int $id): void;

    public function changeStatus(int $id, string $status): Member;

    public function getReferralTree(int $memberId): array;

    public function countDirectReferrals(int $memberId): int;

    public function getAllApproved(): Collection;
}

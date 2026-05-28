<?php

namespace App\Repositories;

use App\Models\Member;
use App\Repositories\Interfaces\MemberRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MemberRepository implements MemberRepositoryInterface
{
    /**
     * Search members by name, email, referral_code, status, and date range.
     * Ordered by created_at desc, paginated at 25 per page.
     */
    public function search(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = Member::withCount('referrals');

        if (!empty($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (!empty($filters['email'])) {
            $query->where('email', 'like', '%' . $filters['email'] . '%');
        }

        if (!empty($filters['referral_code'])) {
            $query->where('referral_code', 'like', '%' . $filters['referral_code'] . '%');
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Find a member by primary key. Returns null if not found.
     */
    public function findById(int $id): ?Member
    {
        return Member::find($id);
    }

    /**
     * Find a member by their unique referral code. Returns null if not found.
     */
    public function findByReferralCode(string $code): ?Member
    {
        return Member::where('referral_code', $code)->first();
    }

    /**
     * Create a new member with the given data.
     */
    public function create(array $data): Member
    {
        return Member::create($data);
    }

    /**
     * Update an existing member by ID with the given data.
     */
    public function update(int $id, array $data): Member
    {
        $member = Member::findOrFail($id);
        $member->update($data);

        return $member->fresh();
    }

    /**
     * Soft-delete a member by ID.
     *
     * Cascades soft-delete to all associated addresses, documents,
     * and reward achiever records to preserve referential integrity.
     */
    public function delete(int $id): void
    {
        $member = Member::findOrFail($id);

        // Soft-delete associated addresses and their documents
        foreach ($member->addresses()->withoutTrashed()->get() as $address) {
            // Soft-delete documents attached to this address
            $address->documents()->delete();
            $address->delete();
        }

        // Soft-delete documents attached directly to the member (profile images)
        $member->documents()->delete();

        // Soft-delete reward achiever records
        $member->rewardAchievers()->delete();

        // Soft-delete the member itself
        $member->delete();
    }

    /**
     * Change the status of a member and return the updated model.
     */
    public function changeStatus(int $id, string $status): Member
    {
        $member = Member::findOrFail($id);
        $member->update(['status' => $status]);

        return $member->fresh();
    }

    /**
     * Return all members with status 'approved'.
     */
    public function getAllApproved(): Collection
    {
        return Member::where('status', 'approved')->get();
    }

    /**
     * Count the number of direct referrals (members who list this member as their referrer).
     */
    public function countDirectReferrals(int $memberId): int
    {
        return Member::where('referrer_id', $memberId)->count();
    }

    /**
     * Build and return the referral tree for a given member using a single-query BFS adjacency map.
     *
     * Loads all members in one query, builds a referrer_id → [children] map,
     * then recursively constructs the tree starting from the given member's direct referrals.
     *
     * @return array<int, array{id: int, name: string, referral_code: string, status: string, children: array}>
     */
    public function getReferralTree(int $memberId): array
    {
        // Single query: load all members with the fields needed for the tree
        $allMembers = Member::select('id', 'name', 'referral_code', 'referrer_id', 'status')
            ->get()
            ->keyBy('id');

        // Build adjacency map: referrer_id => [child_id, ...]
        $children = [];
        foreach ($allMembers as $member) {
            if ($member->referrer_id) {
                $children[$member->referrer_id][] = $member->id;
            }
        }

        // Recursive closure to build a node and its subtree
        $buildTree = function (int $id) use (&$buildTree, $allMembers, $children): array {
            $member = $allMembers[$id] ?? null;
            if (!$member) {
                return [];
            }

            $node = [
                'id'            => $member->id,
                'name'          => $member->name,
                'referral_code' => $member->referral_code,
                'status'        => $member->status,
                'children'      => [],
            ];

            foreach ($children[$id] ?? [] as $childId) {
                $node['children'][] = $buildTree($childId);
            }

            return $node;
        };

        // Return only the direct children of the given member (not the member itself)
        $result = [];
        foreach ($children[$memberId] ?? [] as $childId) {
            $result[] = $buildTree($childId);
        }

        return $result;
    }
}

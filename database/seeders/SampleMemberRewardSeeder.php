<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Promotion;
use App\Models\RewardAchiever;
use App\Models\RewardTier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SampleMemberRewardSeeder extends Seeder
{
    /**
     * Seed sample members with multi-level referral trees and reward records.
     *
     * Tree structure:
     *   Alice (L0) → 15 direct referrals (L1)
     *     └─ 3 of Alice's L1 referrals each have 5 sub-referrals (L2)
     *         └─ 2 of those L2 referrals each have 3 sub-referrals (L3)
     *
     *   Edward (L0) → 12 direct referrals (L1)
     *     └─ 4 of Edward's L1 referrals each have 8 sub-referrals (L2)
     *
     *   Bob (L0) → 10 direct referrals (L1)
     *     └─ 2 of Bob's L1 referrals each have 4 sub-referrals (L2)
     *
     *   Charlie (L0) → 6 direct referrals (L1)
     *   Diana (L0) → 3 direct referrals (L1)
     */
    public function run(): void
    {
        $promotion = Promotion::where('name', 'Launch Promotion')->first();

        if (!$promotion) {
            $this->command->warn('Launch Promotion not found. Run PromotionSeeder first.');
            return;
        }

        $tiers = $promotion->rewardTiers()->orderBy('referral_threshold')->get();
        $now = now();

        // Define the multi-level referral tree structure
        $tree = [
            [
                'name' => 'Alice Johnson', 'email' => 'alice@example.com',
                'directReferrals' => 15,
                'subTree' => [
                    // 3 of Alice's L1 referrals get 5 L2 referrals each
                    ['count' => 3, 'childReferrals' => 5, 'subTree' => [
                        // 2 of those L2 referrals get 3 L3 referrals each
                        ['count' => 2, 'childReferrals' => 3, 'subTree' => []],
                    ]],
                ],
            ],
            [
                // 150 direct referrals → qualifies for Tier 1 (10), Tier 2 (50), Tier 3 (100)
                // + 5 incremental rewards (at 110, 120, 130, 140, 150)
                'name' => 'Edward Chen', 'email' => 'edward@example.com',
                'directReferrals' => 150,
                'subTree' => [
                    ['count' => 5, 'childReferrals' => 4, 'subTree' => []],
                ],
            ],
            [
                // 200 direct referrals → qualifies for Tier 1, 2, 3
                // + 10 incremental rewards (at 110, 120, 130, 140, 150, 160, 170, 180, 190, 200)
                'name' => 'Frank Lee', 'email' => 'frank@example.com',
                'directReferrals' => 200,
                'subTree' => [
                    ['count' => 8, 'childReferrals' => 5, 'subTree' => []],
                ],
            ],
            [
                'name' => 'Bob Williams', 'email' => 'bob@example.com',
                'directReferrals' => 10,
                'subTree' => [
                    ['count' => 2, 'childReferrals' => 4, 'subTree' => []],
                ],
            ],
            [
                'name' => 'Charlie Brown', 'email' => 'charlie@example.com',
                'directReferrals' => 6,
                'subTree' => [],
            ],
            [
                'name' => 'Diana Martinez', 'email' => 'diana@example.com',
                'directReferrals' => 3,
                'subTree' => [],
            ],
        ];

        foreach ($tree as $root) {
            $referrer = Member::updateOrCreate(
                ['email' => $root['email']],
                [
                    'name'          => $root['name'],
                    'password'      => 'password123',
                    'referral_code' => strtoupper(Str::random(8)),
                    'status'        => 'approved',
                    'created_at'    => $now->copy()->subMonths(8),
                    'updated_at'    => $now->copy()->subMonths(8),
                ]
            );

            // Create direct referrals (Level 1)
            $l1Members = $this->createReferrals($referrer->id, $root['directReferrals'], $now, 6);

            // Build deeper levels from subTree config
            $this->buildSubTree($l1Members, $root['subTree'], $now, 4);

            // Award rewards based on DIRECT referral count only
            $directCount = Member::where('referrer_id', $referrer->id)->count();
            $this->awardRewards($referrer->id, $directCount, $promotion, $tiers, $now);
        }

        $this->command->info('Sample members with multi-level referral tree seeded successfully.');
    }

    /**
     * Recursively build sub-tree levels.
     */
    private function buildSubTree(array $parentMembers, array $subTreeConfig, $now, int $monthsAgo): void
    {
        foreach ($subTreeConfig as $level) {
            // Pick N parents from the list to give children
            $parents = array_slice($parentMembers, 0, $level['count']);

            $nextLevelMembers = [];
            foreach ($parents as $parentId) {
                $children = $this->createReferrals($parentId, $level['childReferrals'], $now, $monthsAgo);
                $nextLevelMembers = array_merge($nextLevelMembers, $children);
            }

            // Recurse into deeper levels
            if (!empty($level['subTree']) && !empty($nextLevelMembers)) {
                $this->buildSubTree($nextLevelMembers, $level['subTree'], $now, max(1, $monthsAgo - 2));
            }
        }
    }

    /**
     * Create N referral members for a given referrer. Returns array of created member IDs.
     */
    private function createReferrals(int $referrerId, int $count, $now, int $monthsAgo): array
    {
        $ids = [];
        $statuses = ['approved', 'approved', 'approved', 'pending'];

        for ($i = 0; $i < $count; $i++) {
            $member = Member::create([
                'name'          => fake()->firstName() . ' ' . fake()->lastName(),
                'email'         => 'ref_' . Str::random(8) . '@example.com',
                'password'      => 'password123',
                'referral_code' => strtoupper(Str::random(8)),
                'referrer_id'   => $referrerId,
                'status'        => $statuses[array_rand($statuses)],
                'created_at'    => $now->copy()->subMonths($monthsAgo)->addDays(rand(0, 60)),
                'updated_at'    => $now,
            ]);
            $ids[] = $member->id;
        }

        return $ids;
    }

    /**
     * Award reward records for a member based on their direct referral count.
     */
    private function awardRewards(int $memberId, int $referralCount, Promotion $promotion, $tiers, $now): void
    {
        foreach ($tiers as $tier) {
            if ($tier->is_incremental) {
                if ($referralCount > $tier->referral_threshold) {
                    $increments = (int) floor(($referralCount - $tier->referral_threshold) / 10);
                    for ($idx = 1; $idx <= $increments; $idx++) {
                        RewardAchiever::updateOrCreate(
                            [
                                'member_id'            => $memberId,
                                'promotion_id'         => $promotion->id,
                                'reward_tier_id'       => $tier->id,
                                'tier_increment_index' => $idx,
                            ],
                            [
                                'reward_amount' => $tier->reward_amount,
                                'recorded_date' => $now->copy()->subDays(rand(1, 30))->toDateString(),
                            ]
                        );
                    }
                }
            } else {
                if ($referralCount >= $tier->referral_threshold) {
                    RewardAchiever::updateOrCreate(
                        [
                            'member_id'            => $memberId,
                            'promotion_id'         => $promotion->id,
                            'reward_tier_id'       => $tier->id,
                            'tier_increment_index' => 0,
                        ],
                        [
                            'reward_amount' => $tier->reward_amount,
                            'recorded_date' => $now->copy()->subDays(rand(1, 60))->toDateString(),
                        ]
                    );
                }
            }
        }
    }
}

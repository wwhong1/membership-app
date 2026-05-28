<?php

namespace Tests\Unit;

use App\Console\Commands\CalculateDailyRewards;
use App\Models\Member;
use App\Models\Promotion;
use App\Models\RewardAchiever;
use App\Models\RewardTier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 4: Tier 1–3 Deduplication
 *
 * Running CalculateDailyRewards multiple times never creates more than one
 * RewardAchiever record per (member, promotion, non-incremental tier).
 *
 * Validates: Requirements 7.3, 7.4
 */
class TierDeduplicationPropertyTest extends TestCase
{
    use RefreshDatabase;

    public static function runCountProvider(): array
    {
        return [
            '1 run'  => [1],
            '2 runs' => [2],
            '3 runs' => [3],
        ];
    }

    #[DataProvider('runCountProvider')]
    public function test_non_incremental_tiers_never_duplicate(int $runs): void
    {
        // Create a promotion covering this year
        $promotion = Promotion::create([
            'name'       => 'Test Promotion',
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date'   => now()->endOfYear()->toDateString(),
            'status'     => 'active',
        ]);

        // Create non-incremental tiers
        $tier1 = RewardTier::create([
            'promotion_id'      => $promotion->id,
            'referral_threshold' => 10,
            'reward_amount'     => 100.00,
            'is_incremental'    => 0,
        ]);

        $tier2 = RewardTier::create([
            'promotion_id'      => $promotion->id,
            'referral_threshold' => 50,
            'reward_amount'     => 500.00,
            'is_incremental'    => 0,
        ]);

        // Create an approved member with enough referrals to qualify for both tiers
        $member = Member::create([
            'name'          => 'Test Member',
            'email'         => 'test@example.com',
            'password'      => 'password123',
            'referral_code' => 'TESTCODE',
            'status'        => 'approved',
        ]);

        // Create 55 referrals within the promotion date range
        for ($i = 0; $i < 55; $i++) {
            Member::create([
                'name'          => "Referral {$i}",
                'email'         => "referral{$i}@example.com",
                'password'      => 'password123',
                'referral_code' => 'REF' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'referrer_id'   => $member->id,
                'status'        => 'pending',
            ]);
        }

        // Run the command multiple times
        for ($r = 0; $r < $runs; $r++) {
            $this->artisan('rewards:calculate')->assertExitCode(0);
        }

        // Assert: at most 1 record per (member, promotion, non-incremental tier)
        $tier1Count = RewardAchiever::where('member_id', $member->id)
            ->where('promotion_id', $promotion->id)
            ->where('reward_tier_id', $tier1->id)
            ->count();

        $tier2Count = RewardAchiever::where('member_id', $member->id)
            ->where('promotion_id', $promotion->id)
            ->where('reward_tier_id', $tier2->id)
            ->count();

        $this->assertLessThanOrEqual(1, $tier1Count, 'Tier 1 should have at most 1 record');
        $this->assertLessThanOrEqual(1, $tier2Count, 'Tier 2 should have at most 1 record');
        $this->assertEquals(1, $tier1Count, 'Tier 1 should have exactly 1 record (55 >= 10)');
        $this->assertEquals(1, $tier2Count, 'Tier 2 should have exactly 1 record (55 >= 50)');
    }
}

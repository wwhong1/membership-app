<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Models\Promotion;
use App\Models\RewardAchiever;
use App\Models\RewardTier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 5: Tier 4 Increment Correctness
 *
 * For referral counts 101–200, the number of Tier 4 RewardAchiever records
 * equals floor((count - 100) / 10).
 *
 * Validates: Requirements 7.5
 */
class Tier4IncrementCorrectnessPropertyTest extends TestCase
{
    use RefreshDatabase;

    public static function referralCountProvider(): array
    {
        return [
            '101 referrals → 0 increments' => [101, 0],
            '110 referrals → 1 increment'  => [110, 1],
            '111 referrals → 1 increment'  => [111, 1],
            '150 referrals → 5 increments' => [150, 5],
            '200 referrals → 10 increments' => [200, 10],
        ];
    }

    #[DataProvider('referralCountProvider')]
    public function test_tier4_increment_count_matches_formula(int $referralCount, int $expectedIncrements): void
    {
        // Create a promotion covering this year
        $promotion = Promotion::create([
            'name'       => 'Tier4 Test Promotion',
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date'   => now()->endOfYear()->toDateString(),
            'status'     => 'active',
        ]);

        // Create the incremental tier (Tier 4): threshold=100, is_incremental=1
        $tier4 = RewardTier::create([
            'promotion_id'      => $promotion->id,
            'referral_threshold' => 100,
            'reward_amount'     => 150.00,
            'is_incremental'    => 1,
        ]);

        // Also create non-incremental tiers so the command processes them
        RewardTier::create([
            'promotion_id'      => $promotion->id,
            'referral_threshold' => 10,
            'reward_amount'     => 100.00,
            'is_incremental'    => 0,
        ]);

        // Create an approved member
        $member = Member::create([
            'name'          => 'Tier4 Member',
            'email'         => 'tier4@example.com',
            'password'      => 'password123',
            'referral_code' => 'TIER4MBR',
            'status'        => 'approved',
        ]);

        // Create the specified number of referrals
        for ($i = 0; $i < $referralCount; $i++) {
            Member::create([
                'name'          => "Ref {$i}",
                'email'         => "ref{$i}@example.com",
                'password'      => 'password123',
                'referral_code' => 'T4R' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'referrer_id'   => $member->id,
                'status'        => 'pending',
            ]);
        }

        // Run the reward calculation
        $this->artisan('rewards:calculate')->assertExitCode(0);

        // Count Tier 4 records for this member
        $tier4Records = RewardAchiever::where('member_id', $member->id)
            ->where('promotion_id', $promotion->id)
            ->where('reward_tier_id', $tier4->id)
            ->count();

        $this->assertEquals(
            $expectedIncrements,
            $tier4Records,
            "For {$referralCount} referrals, expected {$expectedIncrements} Tier 4 records but got {$tier4Records}"
        );
    }
}

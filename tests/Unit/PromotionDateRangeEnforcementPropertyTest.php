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
 * Property 10: Promotion Date Range Enforcement
 *
 * Referrals registered before start_date or after end_date do not produce
 * RewardAchiever records for that promotion.
 *
 * Validates: Requirements 7.2
 */
class PromotionDateRangeEnforcementPropertyTest extends TestCase
{
    use RefreshDatabase;

    public static function outsideDateProvider(): array
    {
        return [
            'referrals before start_date' => ['before'],
            'referrals after end_date'    => ['after'],
            'referrals both outside'      => ['both'],
        ];
    }

    #[DataProvider('outsideDateProvider')]
    public function test_referrals_outside_promotion_window_produce_no_rewards(string $scenario): void
    {
        // Promotion: 2025-06-01 to 2025-06-30
        $promotion = Promotion::create([
            'name'       => 'June Promotion',
            'start_date' => '2025-06-01',
            'end_date'   => '2025-06-30',
            'status'     => 'active',
        ]);

        RewardTier::create([
            'promotion_id'      => $promotion->id,
            'referral_threshold' => 5,
            'reward_amount'     => 50.00,
            'is_incremental'    => 0,
        ]);

        // Create an approved member
        $member = Member::create([
            'name'          => 'Date Test Member',
            'email'         => 'datetest@example.com',
            'password'      => 'password123',
            'referral_code' => 'DATETEST',
            'status'        => 'approved',
        ]);

        // Create referrals OUTSIDE the promotion window
        $dates = match ($scenario) {
            'before' => array_fill(0, 10, '2025-05-15 12:00:00'),
            'after'  => array_fill(0, 10, '2025-07-15 12:00:00'),
            'both'   => array_merge(
                array_fill(0, 5, '2025-05-15 12:00:00'),
                array_fill(0, 5, '2025-07-15 12:00:00')
            ),
        };

        foreach ($dates as $i => $date) {
            Member::create([
                'name'          => "Outside Ref {$i}",
                'email'         => "outside{$i}_{$scenario}@example.com",
                'password'      => 'password123',
                'referral_code' => 'OUT' . strtoupper(substr($scenario, 0, 1)) . str_pad($i, 4, '0', STR_PAD_LEFT),
                'referrer_id'   => $member->id,
                'status'        => 'pending',
                'created_at'    => $date,
                'updated_at'    => $date,
            ]);
        }

        // Run the reward calculation
        $this->artisan('rewards:calculate')->assertExitCode(0);

        // Assert: no reward records should be created
        $rewardCount = RewardAchiever::where('member_id', $member->id)
            ->where('promotion_id', $promotion->id)
            ->count();

        $this->assertEquals(
            0,
            $rewardCount,
            "Referrals outside the promotion window ({$scenario}) should not produce rewards"
        );
    }
}

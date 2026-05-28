<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Models\Promotion;
use App\Models\RewardAchiever;
use App\Models\RewardTier;
use App\Repositories\RewardAchieverRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 8: Reward Report Filter Boundary Inclusivity
 *
 * Records on exactly `date_from` and `date_to` are included in search results;
 * records one day outside either boundary are excluded.
 *
 * Validates: Requirements 8.2
 */
class RewardReportFilterBoundaryPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provides varied date ranges including month boundaries, single-day ranges,
     * and year-crossing boundaries.
     *
     * @return array<string, array{dateFrom: string, dateTo: string}>
     */
    public static function boundaryDateProvider(): array
    {
        return [
            'January range'  => ['2024-01-01', '2024-01-31'],
            'Single day'     => ['2024-06-15', '2024-06-15'],
            'Year boundary'  => ['2024-12-31', '2025-01-01'],
            'February range' => ['2024-02-01', '2024-02-29'], // 2024 is a leap year
            'Quarter range'  => ['2024-04-01', '2024-06-30'],
        ];
    }

    /**
     * Property 8: The search() method includes records whose recorded_date falls
     * exactly on date_from or date_to, and excludes records one day outside either
     * boundary.
     *
     * Validates: Requirements 8.2
     */
    #[DataProvider('boundaryDateProvider')]
    public function test_boundary_dates_are_inclusive_and_outside_dates_are_excluded(
        string $dateFrom,
        string $dateTo
    ): void {
        // --- Arrange: create supporting records ---

        $member = Member::create([
            'name'          => 'Test Member',
            'email'         => 'test@example.com',
            'password'      => bcrypt('password'),
            'referral_code' => 'TESTCODE',
            'status'        => 'approved',
        ]);

        $promotion = Promotion::create([
            'name'       => 'Test Promotion',
            'start_date' => '2020-01-01',
            'end_date'   => '2030-12-31',
            'status'     => 'active',
        ]);

        $tier = RewardTier::create([
            'promotion_id'       => $promotion->id,
            'referral_threshold' => 10,
            'reward_amount'      => 100.00,
            'is_incremental'     => 0,
        ]);

        // Compute the off-by-one dates
        $dayBefore = date('Y-m-d', strtotime($dateFrom . ' -1 day'));
        $dayAfter  = date('Y-m-d', strtotime($dateTo . ' +1 day'));

        // Create four records: one day before, on date_from, on date_to, one day after.
        // Each uses a unique tier_increment_index to satisfy the composite unique constraint
        // (member_id, promotion_id, reward_tier_id, tier_increment_index).
        RewardAchiever::create([
            'member_id'            => $member->id,
            'promotion_id'         => $promotion->id,
            'reward_tier_id'       => $tier->id,
            'tier_increment_index' => 1,
            'reward_amount'        => 100.00,
            'recorded_date'        => $dayBefore,
        ]);

        RewardAchiever::create([
            'member_id'            => $member->id,
            'promotion_id'         => $promotion->id,
            'reward_tier_id'       => $tier->id,
            'tier_increment_index' => 2,
            'reward_amount'        => 100.00,
            'recorded_date'        => $dateFrom,
        ]);

        RewardAchiever::create([
            'member_id'            => $member->id,
            'promotion_id'         => $promotion->id,
            'reward_tier_id'       => $tier->id,
            'tier_increment_index' => 3,
            'reward_amount'        => 100.00,
            'recorded_date'        => $dateTo,
        ]);

        RewardAchiever::create([
            'member_id'            => $member->id,
            'promotion_id'         => $promotion->id,
            'reward_tier_id'       => $tier->id,
            'tier_increment_index' => 4,
            'reward_amount'        => 100.00,
            'recorded_date'        => $dayAfter,
        ]);

        // --- Act ---

        $repository = new RewardAchieverRepository();
        $results    = $repository->search(['date_from' => $dateFrom, 'date_to' => $dateTo], 100);

        // Extract recorded_date strings from the paginated result items.
        // The 'recorded_date' column is cast to a Carbon date, so we call toDateString()
        // to get a comparable 'Y-m-d' string.
        $dates = array_map(
            fn (RewardAchiever $r) => $r->recorded_date->toDateString(),
            $results->items()
        );

        // --- Assert ---

        $this->assertContains(
            $dateFrom,
            $dates,
            "Record on date_from ({$dateFrom}) should be included in results."
        );

        $this->assertContains(
            $dateTo,
            $dates,
            "Record on date_to ({$dateTo}) should be included in results."
        );

        $this->assertNotContains(
            $dayBefore,
            $dates,
            "Record one day before date_from ({$dayBefore}) should be excluded from results."
        );

        $this->assertNotContains(
            $dayAfter,
            $dates,
            "Record one day after date_to ({$dayAfter}) should be excluded from results."
        );
    }
}

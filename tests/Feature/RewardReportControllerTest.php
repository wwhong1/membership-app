<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Promotion;
use App\Models\RewardAchiever;
use App\Models\RewardTier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for RewardReportController.
 *
 * Validates: Requirements 8.1, 8.2, 8.3, 8.4, 8.5, 8.6
 */
class RewardReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;
    private Promotion $promotion;
    private RewardTier $tier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::create([
            'name'          => 'Reward Member',
            'email'         => 'reward@example.com',
            'password'      => 'password123',
            'referral_code' => 'REWARD01',
            'status'        => 'approved',
        ]);

        $this->promotion = Promotion::create([
            'name'       => 'Test Promotion',
            'start_date' => '2025-01-01',
            'end_date'   => '2025-12-31',
            'status'     => 'active',
        ]);

        $this->tier = RewardTier::create([
            'promotion_id'      => $this->promotion->id,
            'referral_threshold' => 10,
            'reward_amount'     => 100.00,
            'is_incremental'    => 0,
        ]);
    }

    public function test_reward_report_index_returns_paginated_results(): void
    {
        // Create 30 reward records
        for ($i = 0; $i < 30; $i++) {
            RewardAchiever::create([
                'member_id'            => $this->member->id,
                'promotion_id'         => $this->promotion->id,
                'reward_tier_id'       => $this->tier->id,
                'tier_increment_index' => $i,
                'reward_amount'        => 100.00,
                'recorded_date'        => '2025-06-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $response = $this->get(route('rewards.index'));
        $response->assertStatus(200);
        $response->assertViewHas('rewards', function ($paginator) {
            return $paginator->total() === 30 && $paginator->perPage() === 25;
        });
    }

    public function test_date_range_filter_includes_boundary_dates(): void
    {
        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-06-01', // boundary start
        ]);

        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 1,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-06-30', // boundary end
        ]);

        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 2,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-07-01', // outside range
        ]);

        $response = $this->get(route('rewards.index', [
            'date_from' => '2025-06-01',
            'date_to'   => '2025-06-30',
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('rewards', function ($paginator) {
            return $paginator->total() === 2;
        });
    }

    public function test_member_filter_returns_correct_subset(): void
    {
        $otherMember = Member::create([
            'name'          => 'Other Member',
            'email'         => 'other@example.com',
            'password'      => 'password123',
            'referral_code' => 'OTHER001',
            'status'        => 'approved',
        ]);

        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-06-15',
        ]);

        RewardAchiever::create([
            'member_id'            => $otherMember->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-06-15',
        ]);

        $response = $this->get(route('rewards.index', [
            'member_id' => $this->member->id,
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('rewards', function ($paginator) {
            return $paginator->total() === 1;
        });
    }

    public function test_promotion_filter_returns_correct_subset(): void
    {
        $otherPromotion = Promotion::create([
            'name'       => 'Other Promotion',
            'start_date' => '2025-01-01',
            'end_date'   => '2025-12-31',
            'status'     => 'active',
        ]);

        $otherTier = RewardTier::create([
            'promotion_id'      => $otherPromotion->id,
            'referral_threshold' => 5,
            'reward_amount'     => 50.00,
            'is_incremental'    => 0,
        ]);

        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-06-15',
        ]);

        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $otherPromotion->id,
            'reward_tier_id'       => $otherTier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 50.00,
            'recorded_date'        => '2025-06-15',
        ]);

        $response = $this->get(route('rewards.index', [
            'promotion_id' => $this->promotion->id,
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('rewards', function ($paginator) {
            return $paginator->total() === 1;
        });
    }

    public function test_empty_filter_state_shows_all_records(): void
    {
        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-06-15',
        ]);

        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 1,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-07-15',
        ]);

        $response = $this->get(route('rewards.index'));
        $response->assertStatus(200);
        $response->assertViewHas('rewards', function ($paginator) {
            return $paginator->total() === 2;
        });
    }

    public function test_empty_results_shows_no_records_message(): void
    {
        $response = $this->get(route('rewards.index'));
        $response->assertStatus(200);
        $response->assertSee('No reward records found');
    }

    public function test_export_returns_downloadable_file(): void
    {
        RewardAchiever::create([
            'member_id'            => $this->member->id,
            'promotion_id'         => $this->promotion->id,
            'reward_tier_id'       => $this->tier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 100.00,
            'recorded_date'        => '2025-06-15',
        ]);

        $response = $this->get(route('rewards.export', ['format' => 'csv']));
        $response->assertStatus(200);
        $response->assertDownload('rewards.csv');
    }
}

<?php

namespace Database\Seeders;

use App\Models\Promotion;
use App\Models\RewardTier;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    /**
     * Seed a default promotion with reward tiers.
     *
     * Uses updateOrCreate keyed on promotion name and tier threshold+is_incremental
     * to be idempotent — safe to run multiple times.
     */
    public function run(): void
    {
        $promotion = Promotion::updateOrCreate(
            ['name' => 'Launch Promotion'],
            [
                'start_date' => now()->startOfYear()->toDateString(),
                'end_date'   => now()->endOfYear()->toDateString(),
                'status'     => 'active',
            ]
        );

        $tiers = [
            ['referral_threshold' => 10,  'reward_amount' => 100.00, 'is_incremental' => 0, 'increment_step' => 10],
            ['referral_threshold' => 50,  'reward_amount' => 500.00, 'is_incremental' => 0, 'increment_step' => 10],
            ['referral_threshold' => 100, 'reward_amount' => 1000.00, 'is_incremental' => 0, 'increment_step' => 10],
            ['referral_threshold' => 100, 'reward_amount' => 150.00, 'is_incremental' => 1, 'increment_step' => 10],
        ];

        foreach ($tiers as $tier) {
            RewardTier::updateOrCreate(
                [
                    'promotion_id'      => $promotion->id,
                    'referral_threshold' => $tier['referral_threshold'],
                    'is_incremental'    => $tier['is_incremental'],
                ],
                [
                    'reward_amount'  => $tier['reward_amount'],
                    'increment_step' => $tier['increment_step'],
                ]
            );
        }
    }
}

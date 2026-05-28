<?php

namespace App\Repositories;

use App\Models\Promotion;
use App\Models\RewardTier;
use App\Repositories\Interfaces\PromotionRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

class PromotionRepository implements PromotionRepositoryInterface
{
    public function all(): Collection
    {
        return Promotion::all();
    }

    public function findById(int $id): ?Promotion
    {
        return Promotion::find($id);
    }

    public function getActive(): Collection
    {
        $today = Date::today()->toDateString();
        return Promotion::where('status', 'active')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->get();
    }

    public function create(array $data): Promotion
    {
        $tiers = $data['tiers'] ?? [];
        unset($data['tiers']);

        $promotion = Promotion::create($data);

        $this->syncTiers($promotion, $tiers);

        return $promotion;
    }

    public function update(int $id, array $data): Promotion
    {
        $tiers = $data['tiers'] ?? [];
        unset($data['tiers']);

        $promotion = Promotion::findOrFail($id);
        $promotion->update($data);

        $this->syncTiers($promotion, $tiers);

        return $promotion->fresh();
    }

    /**
     * Sync reward tiers for a promotion.
     *
     * Deletes existing tiers and re-creates them from the submitted data.
     * This is a simple replace strategy that handles add/edit/remove in one pass.
     */
    private function syncTiers(Promotion $promotion, array $tiers): void
    {
        // Remove existing tiers
        $promotion->rewardTiers()->delete();

        // Re-create from submitted data
        foreach ($tiers as $tier) {
            if (empty($tier['referral_threshold']) || empty($tier['reward_amount'])) {
                continue;
            }

            RewardTier::create([
                'promotion_id'       => $promotion->id,
                'referral_threshold' => (int) $tier['referral_threshold'],
                'reward_amount'      => (float) $tier['reward_amount'],
                'is_incremental'     => !empty($tier['is_incremental']) ? 1 : 0,
                'increment_step'     => !empty($tier['increment_step']) ? (int) $tier['increment_step'] : 10,
            ]);
        }
    }
}

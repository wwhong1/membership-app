<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Repositories\Interfaces\PromotionRepositoryInterface;
use App\Repositories\Interfaces\RewardAchieverRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CalculateDailyRewards extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'rewards:calculate';

    /**
     * The console command description.
     */
    protected $description = 'Calculate and record daily referral rewards for all active promotions';

    public function __construct(
        private RewardAchieverRepositoryInterface $rewardAchievers,
        private PromotionRepositoryInterface      $promotions,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * For each active promotion, iterate all approved members and count their
     * referrals within the promotion date range. Award tiers as appropriate.
     */
    public function handle(): int
    {
        $activePromotions = $this->promotions->getActive();

        if ($activePromotions->isEmpty()) {
            $this->info('No active promotions found.');
            return Command::SUCCESS;
        }

        $approvedMembers = Member::where('status', 'approved')->get();

        foreach ($activePromotions as $promotion) {
            $tiers = $promotion->rewardTiers()->orderBy('referral_threshold')->get();

            foreach ($approvedMembers as $member) {
                try {
                    // Count ALL referrals made by this member (regardless of when they registered)
                    // The promotion date range determines if the promotion is active,
                    // not which referrals are eligible.
                    $referralCount = Member::where('referrer_id', $member->id)->count();

                    foreach ($tiers as $tier) {
                        if ($tier->is_incremental) {
                            // Incremental tier: every N referrals beyond threshold
                            if ($referralCount > $tier->referral_threshold) {
                                $step = $tier->increment_step ?: 10;
                                $earnedIncrements = (int) floor(($referralCount - $tier->referral_threshold) / $step);

                                for ($i = 1; $i <= $earnedIncrements; $i++) {
                                    if (!$this->rewardAchievers->existsForTier($member->id, $promotion->id, $tier->id, $i)) {
                                        $this->rewardAchievers->create([
                                            'member_id'            => $member->id,
                                            'promotion_id'         => $promotion->id,
                                            'reward_tier_id'       => $tier->id,
                                            'tier_increment_index' => $i,
                                            'reward_amount'        => $tier->reward_amount,
                                            'recorded_date'        => now()->toDateString(),
                                        ]);
                                    }
                                }
                            }
                        } else {
                            // Tiers 1–3: one-time award when threshold is met
                            if ($referralCount >= $tier->referral_threshold) {
                                if (!$this->rewardAchievers->existsForTier($member->id, $promotion->id, $tier->id, 0)) {
                                    $this->rewardAchievers->create([
                                        'member_id'            => $member->id,
                                        'promotion_id'         => $promotion->id,
                                        'reward_tier_id'       => $tier->id,
                                        'tier_increment_index' => 0,
                                        'reward_amount'        => $tier->reward_amount,
                                        'recorded_date'        => now()->toDateString(),
                                    ]);
                                }
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    Log::error('Reward calculation failed', [
                        'member_id'    => $member->id,
                        'promotion_id' => $promotion->id,
                        'error'        => $e->getMessage(),
                        'timestamp'    => now()->toIso8601String(),
                    ]);
                    // Continue to next member
                    continue;
                }
            }
        }

        $this->info('Daily reward calculation completed.');
        return Command::SUCCESS;
    }
}

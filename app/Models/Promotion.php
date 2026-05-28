<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
        ];
    }

    /**
     * The reward tiers belonging to this promotion, ordered by referral threshold ascending.
     */
    public function rewardTiers(): HasMany
    {
        return $this->hasMany(RewardTier::class)->orderBy('referral_threshold');
    }

    /**
     * The reward achiever records belonging to this promotion.
     */
    public function rewardAchievers(): HasMany
    {
        return $this->hasMany(RewardAchiever::class);
    }
}

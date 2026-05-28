<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RewardTier extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'promotion_id',
        'referral_threshold',
        'reward_amount',
        'is_incremental',
        'increment_step',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * The promotion this reward tier belongs to.
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    /**
     * Reward achiever records associated with this tier.
     */
    public function rewardAchievers(): HasMany
    {
        return $this->hasMany(RewardAchiever::class);
    }
}

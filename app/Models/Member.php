<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'referral_code',
        'referrer_id',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = ['password'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password'   => 'hashed',
            'deleted_at' => 'datetime',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * The member who referred this member (self-referential).
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'referrer_id');
    }

    /**
     * All members directly referred by this member.
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(Member::class, 'referrer_id');
    }

    /**
     * Addresses belonging to this member, including soft-deleted ones.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->withTrashed();
    }

    /**
     * Polymorphic documents (e.g. profile images) attached to this member.
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Reward achiever records earned by this member.
     */
    public function rewardAchievers(): HasMany
    {
        return $this->hasMany(RewardAchiever::class);
    }
}

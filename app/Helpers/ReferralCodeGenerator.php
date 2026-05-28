<?php

namespace App\Helpers;

use App\Models\Member;
use Illuminate\Support\Str;

class ReferralCodeGenerator
{
    /**
     * Generate a unique 8-character uppercase alphanumeric referral code.
     *
     * Retries until a code is found that does not already exist in the
     * members table's referral_code column.
     */
    public static function generate(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (Member::where('referral_code', $code)->exists());

        return $code;
    }
}

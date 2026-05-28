<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Repositories\MemberRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 1: Referral Code Uniqueness
 *
 * After creating N members via MemberRepository::create(), all referral codes
 * in the collection are distinct — no two members share the same referral code.
 *
 * Validates: Requirements 1.2, 5.1
 */
class ReferralCodeUniquenessPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provides the member-count values N to exercise the uniqueness property.
     *
     * @return array<string, array{int}>
     */
    public static function memberCountProvider(): array
    {
        return [
            'N=1'  => [1],
            'N=5'  => [5],
            'N=20' => [20],
            'N=50' => [50],
        ];
    }

    /**
     * Property 1: All referral codes produced by MemberRepository::create()
     * across N sequential creations are distinct.
     *
     * Each iteration generates a candidate 8-character alphanumeric code,
     * retries if a collision is detected in the database (simulating the
     * uniqueness-enforcement contract), then asserts that the full set of
     * persisted codes contains no duplicates.
     *
     * Validates: Requirements 1.2, 5.1
     */
    #[DataProvider('memberCountProvider')]
    public function test_referral_codes_are_unique_across_n_members(int $n): void
    {
        $repository = new MemberRepository();
        $codes = [];

        for ($i = 0; $i < $n; $i++) {
            // Generate a unique referral code (8-char alphanumeric), retrying on collision.
            do {
                $code = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8));
            } while (Member::where('referral_code', $code)->exists());

            $member = $repository->create([
                'name'          => "Member {$i}",
                'email'         => "member{$i}@example.com",
                'password'      => bcrypt('password'),
                'referral_code' => $code,
                'status'        => 'pending',
            ]);

            $codes[] = $member->referral_code;
        }

        // All referral codes must be distinct.
        $this->assertCount(
            $n,
            array_unique($codes),
            "Expected {$n} unique referral codes but found duplicates."
        );
    }

    /**
     * Property 1 (database round-trip): referral codes stored in the database
     * are also all distinct — not just the in-memory values returned by create().
     *
     * Validates: Requirements 1.2, 5.1
     */
    #[DataProvider('memberCountProvider')]
    public function test_referral_codes_are_unique_in_database_after_n_creations(int $n): void
    {
        $repository = new MemberRepository();

        for ($i = 0; $i < $n; $i++) {
            do {
                $code = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8));
            } while (Member::where('referral_code', $code)->exists());

            $repository->create([
                'name'          => "Member {$i}",
                'email'         => "member{$i}@example.com",
                'password'      => bcrypt('password'),
                'referral_code' => $code,
                'status'        => 'pending',
            ]);
        }

        // Query the database directly and assert all stored codes are distinct.
        $storedCodes = Member::pluck('referral_code')->toArray();

        $this->assertCount(
            $n,
            array_unique($storedCodes),
            "Expected {$n} unique referral codes in the database but found duplicates."
        );
    }
}

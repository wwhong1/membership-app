<?php

namespace Tests\Unit;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 2: New Member Status
 *
 * For any valid registration payload, Member::create() always produces
 * status 'pending'.
 *
 * Validates: Requirements 1.1
 */
class MemberNewStatusPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provides varied valid name/email/password combinations.
     *
     * @return array<string, array{name: string, email: string, password: string, referral_code: string}>
     */
    public static function validRegistrationPayloads(): array
    {
        return [
            'typical name and email' => [
                'name'          => 'Alice Johnson',
                'email'         => 'alice@example.com',
                'password'      => 'password123',
                'referral_code' => 'ALICE001',
            ],
            'short single-word name' => [
                'name'          => 'Bob',
                'email'         => 'bob@example.org',
                'password'      => 'securePass!',
                'referral_code' => 'BOB00002',
            ],
            'long name with special characters' => [
                'name'          => 'María José García-López',
                'email'         => 'maria.jose@domain.co.uk',
                'password'      => 'MyP@ssw0rd',
                'referral_code' => 'MARIA003',
            ],
            'numeric-heavy email local part' => [
                'name'          => 'Charlie 123',
                'email'         => 'charlie123@test.net',
                'password'      => 'abcdefgh',
                'referral_code' => 'CHAR0004',
            ],
            'minimum password length (8 chars)' => [
                'name'          => 'Diana Prince',
                'email'         => 'diana@heroes.io',
                'password'      => '12345678',
                'referral_code' => 'DIAN0005',
            ],
            'long password' => [
                'name'          => 'Edward Longname',
                'email'         => 'edward@longpassword.com',
                'password'      => str_repeat('x', 64),
                'referral_code' => 'EDWA0006',
            ],
            'email with subdomain' => [
                'name'          => 'Fiona Green',
                'email'         => 'fiona@mail.subdomain.example.com',
                'password'      => 'hunter2!!',
                'referral_code' => 'FION0007',
            ],
            'name with numbers' => [
                'name'          => 'G3orge W4shington',
                'email'         => 'george@founding.us',
                'password'      => 'founding1776',
                'referral_code' => 'GEOR0008',
            ],
        ];
    }

    /**
     * Property 2: Member::create() always sets status to 'pending' regardless
     * of the name/email/password combination supplied.
     *
     * After create(), the record is refreshed from the database to confirm the
     * persisted status value. Eloquent does not automatically back-fill database
     * column defaults onto the in-memory model, so refresh() is required to
     * observe the DB-applied default.
     *
     * Validates: Requirements 1.1
     */
    #[DataProvider('validRegistrationPayloads')]
    public function test_new_member_status_is_always_pending(
        string $name,
        string $email,
        string $password,
        string $referral_code,
    ): void {
        $member = Member::create([
            'name'          => $name,
            'email'         => $email,
            'password'      => $password,
            'referral_code' => $referral_code,
        ]);

        // Refresh to pick up the database-applied default for the status ENUM column.
        $member->refresh();

        $this->assertSame(
            'pending',
            $member->status,
            "Expected status 'pending' for member '{$name}' <{$email}>, got '{$member->status}'."
        );
    }

    /**
     * Property 2 (database round-trip): status persisted to the database is
     * also 'pending' — not just the in-memory model attribute.
     *
     * Validates: Requirements 1.1
     */
    #[DataProvider('validRegistrationPayloads')]
    public function test_new_member_status_is_pending_after_database_round_trip(
        string $name,
        string $email,
        string $password,
        string $referral_code,
    ): void {
        $created = Member::create([
            'name'          => $name,
            'email'         => $email,
            'password'      => $password,
            'referral_code' => $referral_code,
        ]);

        $fresh = Member::find($created->id);

        $this->assertNotNull($fresh, "Member with id {$created->id} should exist in the database.");
        $this->assertSame(
            'pending',
            $fresh->status,
            "Persisted status should be 'pending' for member '{$name}' <{$email}>, got '{$fresh->status}'."
        );
    }
}

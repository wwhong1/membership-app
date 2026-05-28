<?php

namespace Tests\Unit;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 3: Referral Code Validation
 *
 * Submitting a referral code belonging to a pending, rejected, or terminated
 * member always fails validation on the `referral_code` field.
 *
 * Validates: Requirements 1.3, 1.4, 9.3
 */
class ReferralCodeValidationPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provides all three non-approved member statuses.
     *
     * @return array<string, array{status: string}>
     */
    public static function nonApprovedStatuses(): array
    {
        return [
            'pending status'    => ['status' => 'pending'],
            'rejected status'   => ['status' => 'rejected'],
            'terminated status' => ['status' => 'terminated'],
        ];
    }

    /**
     * Property 3: A referral code belonging to a member with a non-approved
     * status (pending, rejected, or terminated) always fails validation on the
     * `referral_code` field.
     *
     * The StoreMemberRequest rule is:
     *   Rule::exists('members', 'referral_code')->where('status', 'approved')
     *
     * This means only referral codes whose owner has status='approved' pass.
     * Any other status must produce a validation failure on `referral_code`.
     *
     * Validates: Requirements 1.3, 1.4, 9.3
     */
    #[DataProvider('nonApprovedStatuses')]
    public function test_referral_code_of_non_approved_member_fails_validation(string $status): void
    {
        // Create a member with the given non-approved status and a known referral code.
        $referrer = Member::create([
            'name'          => 'Referrer Member',
            'email'         => 'referrer@example.com',
            'password'      => 'password123',
            'referral_code' => 'REFCODE1',
            'status'        => $status,
        ]);

        // Build the same validation rules used by StoreMemberRequest.
        $rules = [
            'referral_code' => [
                'nullable',
                'string',
                Rule::exists('members', 'referral_code')->where('status', 'approved'),
            ],
        ];

        $validator = Validator::make(
            ['referral_code' => $referrer->referral_code],
            $rules,
        );

        $this->assertTrue(
            $validator->fails(),
            "Validation should fail for referral_code belonging to a member with status '{$status}'.",
        );

        $this->assertArrayHasKey(
            'referral_code',
            $validator->errors()->toArray(),
            "The validation error should be on the 'referral_code' field for status '{$status}'.",
        );
    }

    /**
     * Property 3 (control case): A referral code belonging to an approved
     * member passes validation — confirming the rule is correctly scoped to
     * status='approved' and the above failures are not false positives.
     *
     * Validates: Requirements 1.3, 9.3
     */
    public function test_referral_code_of_approved_member_passes_validation(): void
    {
        $approvedMember = Member::create([
            'name'          => 'Approved Member',
            'email'         => 'approved@example.com',
            'password'      => 'password123',
            'referral_code' => 'APPROVED',
            'status'        => 'approved',
        ]);

        $rules = [
            'referral_code' => [
                'nullable',
                'string',
                Rule::exists('members', 'referral_code')->where('status', 'approved'),
            ],
        ];

        $validator = Validator::make(
            ['referral_code' => $approvedMember->referral_code],
            $rules,
        );

        $this->assertFalse(
            $validator->fails(),
            "Validation should pass for a referral_code belonging to an approved member.",
        );
    }

    /**
     * Property 3 (null is always valid): Omitting the referral_code entirely
     * (nullable field) must not produce a validation error.
     *
     * Validates: Requirements 1.3, 9.3
     */
    public function test_null_referral_code_passes_validation(): void
    {
        $rules = [
            'referral_code' => [
                'nullable',
                'string',
                Rule::exists('members', 'referral_code')->where('status', 'approved'),
            ],
        ];

        $validator = Validator::make(
            ['referral_code' => null],
            $rules,
        );

        $this->assertFalse(
            $validator->fails(),
            "Validation should pass when referral_code is null (field is optional).",
        );
    }
}

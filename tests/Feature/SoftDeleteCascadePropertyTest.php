<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AddressType;
use App\Models\Document;
use App\Models\Member;
use App\Models\Promotion;
use App\Models\RewardAchiever;
use App\Models\RewardTier;
use App\Repositories\Interfaces\MemberRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 6: Soft Delete Cascade
 *
 * After soft-deleting a Member, all associated Addresses, Documents, and
 * RewardAchiever records have non-null deleted_at.
 *
 * Validates: Requirements 2.5
 */
class SoftDeleteCascadePropertyTest extends TestCase
{
    use RefreshDatabase;

    public function test_soft_deleting_member_cascades_to_related_records(): void
    {
        // Create address type
        $addressType = AddressType::create(['name' => 'Residential Address']);

        // Create member
        $member = Member::create([
            'name'          => 'Cascade Test',
            'email'         => 'cascade@example.com',
            'password'      => 'password123',
            'referral_code' => 'CASCADE1',
            'status'        => 'approved',
        ]);

        // Create addresses
        $address1 = Address::create([
            'member_id'       => $member->id,
            'address_type_id' => $addressType->id,
            'address_line_1'  => '123 Main St',
            'city'            => 'Test City',
            'country'         => 'Test Country',
        ]);

        $address2 = Address::create([
            'member_id'       => $member->id,
            'address_type_id' => $addressType->id,
            'address_line_1'  => '456 Oak Ave',
            'city'            => 'Other City',
            'country'         => 'Other Country',
        ]);

        // Create documents (member profile image)
        $memberDoc = Document::create([
            'documentable_type' => Member::class,
            'documentable_id'   => $member->id,
            'original_filename' => 'profile.jpg',
            'mime_type'         => 'image/jpeg',
            'file_size'         => 1024,
            'storage_path'      => 'members/profile-images/1/test.jpg',
        ]);

        // Create document for address (proof of address)
        $addressDoc = Document::create([
            'documentable_type' => Address::class,
            'documentable_id'   => $address1->id,
            'original_filename' => 'proof.pdf',
            'mime_type'         => 'application/pdf',
            'file_size'         => 2048,
            'storage_path'      => 'addresses/proof-of-address/1/test.pdf',
        ]);

        // Create promotion and reward achiever
        $promotion = Promotion::create([
            'name'       => 'Test Promo',
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date'   => now()->endOfYear()->toDateString(),
            'status'     => 'active',
        ]);

        $tier = RewardTier::create([
            'promotion_id'      => $promotion->id,
            'referral_threshold' => 10,
            'reward_amount'     => 100.00,
            'is_incremental'    => 0,
        ]);

        $rewardAchiever = RewardAchiever::create([
            'member_id'            => $member->id,
            'promotion_id'         => $promotion->id,
            'reward_tier_id'       => $tier->id,
            'tier_increment_index' => 0,
            'reward_amount'        => 100.00,
            'recorded_date'        => now()->toDateString(),
        ]);

        // Soft-delete the member via the repository
        $memberRepo = app(MemberRepositoryInterface::class);
        $memberRepo->delete($member->id);

        // Assert: member is soft-deleted
        $this->assertSoftDeleted('members', ['id' => $member->id]);

        // Assert: addresses are soft-deleted
        $this->assertSoftDeleted('addresses', ['id' => $address1->id]);
        $this->assertSoftDeleted('addresses', ['id' => $address2->id]);

        // Assert: member documents are soft-deleted
        $this->assertSoftDeleted('documents', ['id' => $memberDoc->id]);

        // Assert: address documents are soft-deleted
        $this->assertSoftDeleted('documents', ['id' => $addressDoc->id]);

        // Assert: reward achievers are soft-deleted
        $this->assertSoftDeleted('reward_achievers', ['id' => $rewardAchiever->id]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AddressType;
use App\Models\Document;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for AddressController.
 *
 * Validates: Requirements 3.3, 3.4, 3.5, 3.7
 */
class AddressControllerTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;
    private AddressType $addressType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->addressType = AddressType::create(['name' => 'Residential Address']);

        $this->member = Member::create([
            'name'          => 'Address Test Member',
            'email'         => 'address@example.com',
            'password'      => 'password123',
            'referral_code' => 'ADDRTEST',
            'status'        => 'approved',
        ]);
    }

    public function test_creating_address_with_valid_data_links_to_member_and_type(): void
    {
        $response = $this->post(route('addresses.store', $this->member), [
            'address_line_1'  => '123 Main Street',
            'address_line_2'  => 'Apt 4B',
            'city'            => 'New York',
            'state'           => 'NY',
            'postcode'        => '10001',
            'country'         => 'United States',
            'address_type_id' => $this->addressType->id,
        ]);

        $response->assertRedirect(route('members.show', $this->member));
        $response->assertSessionHas('success');

        $address = Address::where('member_id', $this->member->id)->first();
        $this->assertNotNull($address);
        $this->assertEquals('123 Main Street', $address->address_line_1);
        $this->assertEquals($this->addressType->id, $address->address_type_id);
        $this->assertEquals($this->member->id, $address->member_id);
    }

    public function test_proof_of_address_upload_stores_file_and_creates_document(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('proof.pdf', 1024, 'application/pdf');

        $response = $this->post(route('addresses.store', $this->member), [
            'address_line_1'  => '456 Oak Avenue',
            'city'            => 'London',
            'country'         => 'United Kingdom',
            'address_type_id' => $this->addressType->id,
            'proof_of_address' => $file,
        ]);

        $response->assertRedirect(route('members.show', $this->member));

        $address = Address::where('member_id', $this->member->id)->first();
        $this->assertNotNull($address);

        // Document should be created
        $doc = Document::where('documentable_type', Address::class)
            ->where('documentable_id', $address->id)
            ->first();
        $this->assertNotNull($doc);
        $this->assertEquals('proof.pdf', $doc->original_filename);

        // File should exist in storage
        Storage::disk('public')->assertExists($doc->storage_path);
    }

    public function test_invalid_address_type_id_returns_validation_error(): void
    {
        $response = $this->post(route('addresses.store', $this->member), [
            'address_line_1'  => '789 Elm Street',
            'city'            => 'Paris',
            'country'         => 'France',
            'address_type_id' => 9999, // non-existent
        ]);

        $response->assertSessionHasErrors('address_type_id');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for MemberController.
 *
 * Validates: Requirements 1.1, 1.3, 1.4, 1.5, 2.1, 2.2, 2.7, 8.8
 */
class MemberControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_happy_path_creates_pending_member_with_referral_code(): void
    {
        Storage::fake('public');

        $profileImage = UploadedFile::fake()->image('avatar.jpg', 200, 200)->size(500);

        $response = $this->post(route('members.store'), [
            'name'                  => 'John Doe',
            'email'                 => 'john@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'profile_image'         => $profileImage,
        ]);

        // Member should be created
        $member = Member::where('email', 'john@example.com')->first();
        $this->assertNotNull($member);
        $this->assertEquals('pending', $member->status);
        $this->assertNotEmpty($member->referral_code);
        $this->assertEquals(8, strlen($member->referral_code));

        // Profile image document should be created
        $doc = Document::where('documentable_type', Member::class)
            ->where('documentable_id', $member->id)
            ->first();
        $this->assertNotNull($doc);
        $this->assertEquals('avatar.jpg', $doc->original_filename);

        // Should redirect to member show page
        $response->assertRedirect(route('members.show', $member));
        $response->assertSessionHas('success');
    }

    public function test_duplicate_email_returns_validation_error(): void
    {
        Member::create([
            'name'          => 'Existing',
            'email'         => 'taken@example.com',
            'password'      => 'password123',
            'referral_code' => 'EXISTING',
            'status'        => 'approved',
        ]);

        $response = $this->post(route('members.store'), [
            'name'                  => 'New User',
            'email'                 => 'taken@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_invalid_referral_code_non_approved_member_returns_validation_error(): void
    {
        Member::create([
            'name'          => 'Pending Member',
            'email'         => 'pending@example.com',
            'password'      => 'password123',
            'referral_code' => 'PENDCODE',
            'status'        => 'pending',
        ]);

        $response = $this->post(route('members.store'), [
            'name'                  => 'New User',
            'email'                 => 'new@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'referral_code'         => 'PENDCODE',
        ]);

        $response->assertSessionHasErrors('referral_code');
    }

    public function test_member_list_pagination_returns_25_per_page(): void
    {
        // Create 30 members
        for ($i = 0; $i < 30; $i++) {
            Member::create([
                'name'          => "Member {$i}",
                'email'         => "member{$i}@example.com",
                'password'      => 'password123',
                'referral_code' => 'PG' . str_pad($i, 6, '0', STR_PAD_LEFT),
                'status'        => 'approved',
            ]);
        }

        $response = $this->get(route('members.index'));
        $response->assertStatus(200);

        // The paginator should show 25 per page
        $response->assertViewHas('members', function ($paginator) {
            return $paginator->perPage() === 25 && $paginator->total() === 30;
        });
    }

    public function test_member_search_filters_by_name(): void
    {
        Member::create([
            'name'          => 'Alice Smith',
            'email'         => 'alice@example.com',
            'password'      => 'password123',
            'referral_code' => 'ALICE001',
            'status'        => 'approved',
        ]);

        Member::create([
            'name'          => 'Bob Jones',
            'email'         => 'bob@example.com',
            'password'      => 'password123',
            'referral_code' => 'BOB00001',
            'status'        => 'approved',
        ]);

        $response = $this->get(route('members.index', ['name' => 'Alice']));
        $response->assertStatus(200);
        $response->assertSee('Alice Smith');
        $response->assertDontSee('Bob Jones');
    }

    public function test_member_search_filters_by_email(): void
    {
        Member::create([
            'name'          => 'Alice',
            'email'         => 'alice@example.com',
            'password'      => 'password123',
            'referral_code' => 'ALICE002',
            'status'        => 'approved',
        ]);

        Member::create([
            'name'          => 'Bob',
            'email'         => 'bob@example.com',
            'password'      => 'password123',
            'referral_code' => 'BOB00002',
            'status'        => 'approved',
        ]);

        $response = $this->get(route('members.index', ['email' => 'bob']));
        $response->assertStatus(200);
        $response->assertSee('bob@example.com');
        $response->assertDontSee('alice@example.com');
    }

    public function test_member_search_filters_by_referral_code(): void
    {
        Member::create([
            'name'          => 'Alice',
            'email'         => 'alice3@example.com',
            'password'      => 'password123',
            'referral_code' => 'XYZCODE1',
            'status'        => 'approved',
        ]);

        Member::create([
            'name'          => 'Bob',
            'email'         => 'bob3@example.com',
            'password'      => 'password123',
            'referral_code' => 'ABCCODE1',
            'status'        => 'approved',
        ]);

        $response = $this->get(route('members.index', ['referral_code' => 'XYZ']));
        $response->assertStatus(200);
        $response->assertSee('XYZCODE1');
        $response->assertDontSee('ABCCODE1');
    }

    public function test_status_update_persists_new_status(): void
    {
        $member = Member::create([
            'name'          => 'Status Test',
            'email'         => 'status@example.com',
            'password'      => 'password123',
            'referral_code' => 'STATUST1',
            'status'        => 'pending',
        ]);

        $response = $this->patch(route('members.updateStatus', $member), [
            'status' => 'approved',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals('approved', $member->fresh()->status);
    }

    public function test_csv_export_returns_download_response(): void
    {
        Member::create([
            'name'          => 'Export Test',
            'email'         => 'export@example.com',
            'password'      => 'password123',
            'referral_code' => 'EXPORT01',
            'status'        => 'approved',
        ]);

        $response = $this->get(route('members.export.csv'));
        $response->assertStatus(200);
        $response->assertDownload('members.csv');
    }
}

<?php

namespace Tests\Unit;

use App\Models\Address;
use App\Models\AddressType;
use App\Models\Document;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 9: Document Polymorphic Isolation
 *
 * A Document attached to a Member never appears in an Address's documents()
 * collection, and vice versa. The polymorphic morph type column ensures
 * complete isolation between the two documentable entity types.
 *
 * Validates: Requirements 4.1, 4.2, 4.3
 */
class DocumentPolymorphicIsolationPropertyTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Create a Member with a unique referral code.
     */
    private function createMember(string $suffix = '1'): Member
    {
        return Member::create([
            'name'          => "Test Member {$suffix}",
            'email'         => "member{$suffix}@example.com",
            'password'      => 'password123',
            'referral_code' => "MEMB{$suffix}",
        ]);
    }

    /**
     * Create an Address belonging to the given Member.
     * An AddressType is created on-the-fly (or reused if it already exists).
     */
    private function createAddress(Member $member, string $suffix = '1'): Address
    {
        $addressType = AddressType::firstOrCreate(['name' => 'Residential Address']);

        return Address::create([
            'member_id'       => $member->id,
            'address_type_id' => $addressType->id,
            'address_line_1'  => "{$suffix} Test Street",
            'city'            => 'Test City',
            'country'         => 'Malaysia',
        ]);
    }

    /**
     * Attach a Document to any morphable model (Member or Address).
     *
     * @param  Member|Address  $owner
     */
    private function attachDocument(object $owner, string $filename = 'file.pdf'): Document
    {
        return $owner->documents()->create([
            'original_filename' => $filename,
            'mime_type'         => 'application/pdf',
            'file_size'         => 1024,
            'storage_path'      => "uploads/{$filename}",
        ]);
    }

    // -------------------------------------------------------------------------
    // Data Providers
    // -------------------------------------------------------------------------

    /**
     * Provides varied counts of Member-attached and Address-attached documents
     * to exercise the isolation property across different cardinalities.
     *
     * @return array<string, array{memberDocCount: int, addressDocCount: int}>
     */
    public static function documentCountCombinations(): array
    {
        return [
            'one member doc, one address doc'       => ['memberDocCount' => 1, 'addressDocCount' => 1],
            'multiple member docs, one address doc' => ['memberDocCount' => 3, 'addressDocCount' => 1],
            'one member doc, multiple address docs' => ['memberDocCount' => 1, 'addressDocCount' => 3],
            'multiple docs on both sides'           => ['memberDocCount' => 5, 'addressDocCount' => 5],
            'many member docs, few address docs'    => ['memberDocCount' => 10, 'addressDocCount' => 2],
            'few member docs, many address docs'    => ['memberDocCount' => 2, 'addressDocCount' => 10],
        ];
    }

    // -------------------------------------------------------------------------
    // Property 9 — Member docs do not appear in Address collection
    // -------------------------------------------------------------------------

    /**
     * Property 9a: Documents attached to a Member are never returned by an
     * Address's documents() relationship, regardless of how many documents
     * exist on each side.
     *
     * Validates: Requirements 4.1, 4.2
     */
    #[DataProvider('documentCountCombinations')]
    public function test_member_documents_do_not_appear_in_address_collection(
        int $memberDocCount,
        int $addressDocCount,
    ): void {
        $member  = $this->createMember('a');
        $address = $this->createAddress($member, 'a');

        // Attach documents to the Member
        $memberDocIds = [];
        for ($i = 1; $i <= $memberDocCount; $i++) {
            $doc            = $this->attachDocument($member, "member_file_{$i}.pdf");
            $memberDocIds[] = $doc->id;
        }

        // Attach documents to the Address
        for ($i = 1; $i <= $addressDocCount; $i++) {
            $this->attachDocument($address, "address_file_{$i}.pdf");
        }

        // Retrieve documents via the Address relationship
        $addressDocuments = $address->documents()->get();

        // None of the Member-attached document IDs should appear in the Address collection
        $addressDocumentIds = $addressDocuments->pluck('id')->all();

        foreach ($memberDocIds as $memberDocId) {
            $this->assertNotContains(
                $memberDocId,
                $addressDocumentIds,
                "Member document ID {$memberDocId} must not appear in Address documents() collection."
            );
        }

        // The Address collection should contain exactly $addressDocCount records
        $this->assertCount(
            $addressDocCount,
            $addressDocuments,
            "Address documents() should return exactly {$addressDocCount} record(s)."
        );
    }

    // -------------------------------------------------------------------------
    // Property 9 — Address docs do not appear in Member collection
    // -------------------------------------------------------------------------

    /**
     * Property 9b: Documents attached to an Address are never returned by a
     * Member's documents() relationship, regardless of how many documents
     * exist on each side.
     *
     * Validates: Requirements 4.1, 4.3
     */
    #[DataProvider('documentCountCombinations')]
    public function test_address_documents_do_not_appear_in_member_collection(
        int $memberDocCount,
        int $addressDocCount,
    ): void {
        $member  = $this->createMember('b');
        $address = $this->createAddress($member, 'b');

        // Attach documents to the Member
        for ($i = 1; $i <= $memberDocCount; $i++) {
            $this->attachDocument($member, "member_file_{$i}.pdf");
        }

        // Attach documents to the Address
        $addressDocIds = [];
        for ($i = 1; $i <= $addressDocCount; $i++) {
            $doc             = $this->attachDocument($address, "address_file_{$i}.pdf");
            $addressDocIds[] = $doc->id;
        }

        // Retrieve documents via the Member relationship
        $memberDocuments = $member->documents()->get();

        // None of the Address-attached document IDs should appear in the Member collection
        $memberDocumentIds = $memberDocuments->pluck('id')->all();

        foreach ($addressDocIds as $addressDocId) {
            $this->assertNotContains(
                $addressDocId,
                $memberDocumentIds,
                "Address document ID {$addressDocId} must not appear in Member documents() collection."
            );
        }

        // The Member collection should contain exactly $memberDocCount records
        $this->assertCount(
            $memberDocCount,
            $memberDocuments,
            "Member documents() should return exactly {$memberDocCount} record(s)."
        );
    }

    // -------------------------------------------------------------------------
    // Property 9 — Cross-entity isolation with multiple members and addresses
    // -------------------------------------------------------------------------

    /**
     * Property 9c: When multiple Members and Addresses each have documents,
     * each entity's documents() collection returns only its own documents —
     * no cross-contamination between any pair of entities.
     *
     * Validates: Requirements 4.1, 4.2, 4.3
     */
    public function test_isolation_holds_across_multiple_members_and_addresses(): void
    {
        $memberA  = $this->createMember('c1');
        $memberB  = $this->createMember('c2');
        $addressA = $this->createAddress($memberA, 'c1');
        $addressB = $this->createAddress($memberB, 'c2');

        // Attach one document to each entity
        $docMemberA  = $this->attachDocument($memberA,  'member_a.pdf');
        $docMemberB  = $this->attachDocument($memberB,  'member_b.pdf');
        $docAddressA = $this->attachDocument($addressA, 'address_a.pdf');
        $docAddressB = $this->attachDocument($addressB, 'address_b.pdf');

        // Each entity's collection must contain exactly its own document
        $memberADocs  = $memberA->documents()->pluck('id')->all();
        $memberBDocs  = $memberB->documents()->pluck('id')->all();
        $addressADocs = $addressA->documents()->pluck('id')->all();
        $addressBDocs = $addressB->documents()->pluck('id')->all();

        $this->assertSame([$docMemberA->id],  $memberADocs,  'Member A should only have its own document.');
        $this->assertSame([$docMemberB->id],  $memberBDocs,  'Member B should only have its own document.');
        $this->assertSame([$docAddressA->id], $addressADocs, 'Address A should only have its own document.');
        $this->assertSame([$docAddressB->id], $addressBDocs, 'Address B should only have its own document.');
    }

    // -------------------------------------------------------------------------
    // Property 9 — documentable_type column enforces isolation
    // -------------------------------------------------------------------------

    /**
     * Property 9d: The documentable_type stored in the database for a
     * Member-attached document is the Member model class name, and for an
     * Address-attached document it is the Address model class name.
     * This confirms the morph type column is the mechanism of isolation.
     *
     * Validates: Requirements 4.2, 4.3
     */
    public function test_documentable_type_column_reflects_correct_owner_class(): void
    {
        $member  = $this->createMember('d');
        $address = $this->createAddress($member, 'd');

        $memberDoc  = $this->attachDocument($member,  'member_doc.pdf');
        $addressDoc = $this->attachDocument($address, 'address_doc.pdf');

        // Reload from DB to confirm persisted values
        $memberDoc->refresh();
        $addressDoc->refresh();

        $this->assertSame(
            Member::class,
            $memberDoc->documentable_type,
            'A Member-attached document must have documentable_type = ' . Member::class
        );

        $this->assertSame(
            Address::class,
            $addressDoc->documentable_type,
            'An Address-attached document must have documentable_type = ' . Address::class
        );
    }
}

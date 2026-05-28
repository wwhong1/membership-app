<?php

namespace App\Http\Controllers;

// Run: php artisan storage:link
// This creates the public/storage symlink pointing to storage/app/public,
// making uploaded files accessible via the web at /storage/{path}.

use App\Http\Requests\StoreAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Models\Address;
use App\Models\Member;
use App\Repositories\Interfaces\AddressRepositoryInterface;
use App\Repositories\Interfaces\DocumentRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function __construct(
        private AddressRepositoryInterface  $addresses,
        private DocumentRepositoryInterface $documents,
    ) {}

    /**
     * Show the form to add a new address for a member.
     */
    public function create(Member $member): View
    {
        $addressTypes = \App\Models\AddressType::all();

        return view('addresses.create', compact('member', 'addressTypes'));
    }

    /**
     * Store a new address for a member.
     *
     * Proof-of-address upload path: addresses/proof-of-address/{address_id}/{uuid}.{ext}
     * Uses Storage::disk('public')->putFileAs() with a UUID filename to prevent collisions.
     */
    public function store(StoreAddressRequest $request, Member $member): RedirectResponse
    {
        $validated = $request->validated();

        $address = $this->addresses->create([
            'member_id'       => $member->id,
            'address_type_id' => $validated['address_type_id'],
            'address_line_1'  => $validated['address_line_1'],
            'address_line_2'  => $validated['address_line_2'] ?? null,
            'city'            => $validated['city'],
            'state'           => $validated['state'] ?? null,
            'postcode'        => $validated['postcode'] ?? null,
            'country'         => $validated['country'],
        ]);

        // Handle optional proof-of-address file upload
        if ($request->hasFile('proof_of_address')) {
            $file      = $request->file('proof_of_address');
            $uuid      = (string) Str::uuid();
            $ext       = $file->getClientOriginalExtension();
            $directory = "addresses/proof-of-address/{$address->id}";
            $filename  = "{$uuid}.{$ext}";

            // Store file at: storage/app/public/addresses/proof-of-address/{address_id}/{uuid}.{ext}
            $storagePath = Storage::disk('public')->putFileAs($directory, $file, $filename);

            $this->documents->createForMorphable(Address::class, $address->id, [
                'original_filename' => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType(),
                'file_size'         => $file->getSize(),
                'storage_path'      => $storagePath,
            ]);
        }

        return redirect()
            ->route('members.show', $member)
            ->with('success', 'Address added successfully.');
    }

    /**
     * Show the form to edit an existing address.
     */
    public function edit(Member $member, Address $address): View
    {
        $addressTypes = \App\Models\AddressType::all();

        return view('addresses.edit', compact('member', 'address', 'addressTypes'));
    }

    /**
     * Update an existing address.
     *
     * Proof-of-address upload path: addresses/proof-of-address/{address_id}/{uuid}.{ext}
     * Uses Storage::disk('public')->putFileAs() with a UUID filename to prevent collisions.
     */
    public function update(UpdateAddressRequest $request, Member $member, Address $address): RedirectResponse
    {
        $validated = $request->validated();

        $this->addresses->update($address->id, [
            'address_type_id' => $validated['address_type_id'],
            'address_line_1'  => $validated['address_line_1'],
            'address_line_2'  => $validated['address_line_2'] ?? null,
            'city'            => $validated['city'],
            'state'           => $validated['state'] ?? null,
            'postcode'        => $validated['postcode'] ?? null,
            'country'         => $validated['country'],
        ]);

        // Handle optional proof-of-address file upload on update
        if ($request->hasFile('proof_of_address')) {
            $file      = $request->file('proof_of_address');
            $uuid      = (string) Str::uuid();
            $ext       = $file->getClientOriginalExtension();
            $directory = "addresses/proof-of-address/{$address->id}";
            $filename  = "{$uuid}.{$ext}";

            // Store file at: storage/app/public/addresses/proof-of-address/{address_id}/{uuid}.{ext}
            $storagePath = Storage::disk('public')->putFileAs($directory, $file, $filename);

            $this->documents->createForMorphable(Address::class, $address->id, [
                'original_filename' => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType(),
                'file_size'         => $file->getSize(),
                'storage_path'      => $storagePath,
            ]);
        }

        return redirect()
            ->route('members.show', $member)
            ->with('success', 'Address updated successfully.');
    }

    /**
     * Soft-delete an address.
     */
    public function destroy(Member $member, Address $address): RedirectResponse
    {
        $this->addresses->delete($address->id);

        return redirect()
            ->route('members.show', $member)
            ->with('success', 'Address deleted successfully.');
    }
}

<?php

namespace App\Repositories;

use App\Models\Address;
use App\Repositories\Interfaces\AddressRepositoryInterface;
use Illuminate\Support\Collection;

class AddressRepository implements AddressRepositoryInterface
{
    public function findByMember(int $memberId): Collection
    {
        return Address::where('member_id', $memberId)->get();
    }

    public function findById(int $id): ?Address
    {
        return Address::find($id);
    }

    public function create(array $data): Address
    {
        return Address::create($data);
    }

    public function update(int $id, array $data): Address
    {
        $address = Address::findOrFail($id);
        $address->update($data);
        return $address->fresh();
    }

    public function delete(int $id): void
    {
        Address::findOrFail($id)->delete();
    }
}

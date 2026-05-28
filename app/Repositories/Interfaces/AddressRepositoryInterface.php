<?php

namespace App\Repositories\Interfaces;

use App\Models\Address;
use Illuminate\Support\Collection;

interface AddressRepositoryInterface
{
    public function findByMember(int $memberId): Collection;

    public function findById(int $id): ?Address;

    public function create(array $data): Address;

    public function update(int $id, array $data): Address;

    public function delete(int $id): void;
}

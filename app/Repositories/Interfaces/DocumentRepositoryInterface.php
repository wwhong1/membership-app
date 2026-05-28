<?php

namespace App\Repositories\Interfaces;

use App\Models\Document;
use Illuminate\Support\Collection;

interface DocumentRepositoryInterface
{
    public function createForMorphable(string $type, int $id, array $data): Document;

    public function findByMorphable(string $type, int $id): Collection;

    public function delete(int $id): void;
}

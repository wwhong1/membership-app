<?php

namespace App\Repositories\Interfaces;

use App\Models\Promotion;
use Illuminate\Support\Collection;

interface PromotionRepositoryInterface
{
    public function all(): Collection;

    public function findById(int $id): ?Promotion;

    public function getActive(): Collection;

    public function create(array $data): Promotion;

    public function update(int $id, array $data): Promotion;
}

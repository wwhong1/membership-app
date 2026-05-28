<?php

namespace App\Repositories;

use App\Models\Document;
use App\Repositories\Interfaces\DocumentRepositoryInterface;
use Illuminate\Support\Collection;

class DocumentRepository implements DocumentRepositoryInterface
{
    public function createForMorphable(string $type, int $id, array $data): Document
    {
        return Document::create(array_merge($data, [
            'documentable_type' => $type,
            'documentable_id'   => $id,
        ]));
    }

    public function findByMorphable(string $type, int $id): Collection
    {
        return Document::where('documentable_type', $type)
            ->where('documentable_id', $id)
            ->get();
    }

    public function delete(int $id): void
    {
        Document::findOrFail($id)->delete();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'original_filename',
        'mime_type',
        'file_size',
        'storage_path',
    ];

    /**
     * Get the parent documentable model (Member or Address).
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}

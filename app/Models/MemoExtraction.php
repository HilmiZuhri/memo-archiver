<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemoExtraction extends Model
{
    protected $fillable = [
        'memo_id',
        'raw_text',
        'extracted_data',
        'parser_template',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_data' => 'array',
            'extracted_at' => 'datetime',
        ];
    }

    public function memo(): BelongsTo
    {
        return $this->belongsTo(Memo::class);
    }
}
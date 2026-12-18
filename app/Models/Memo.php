<?php

namespace App\Models;

use App\Enums\MemoStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Memo extends Model
{
    use HasFactory;

    protected $fillable = [
        'uploaded_by',
        'memo_number',
        'subject',
        'sender',
        'recipient',
        'memo_date',
        'notes',
        'original_filename',
        'file_path',
        'file_size',
        'file_hash',
        'status',
        'error_message',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'memo_date' => 'date',
            'approved_at' => 'datetime',
            'file_size' => 'integer',
            'status' => MemoStatus::class,
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function extraction(): HasOne
    {
        return $this->hasOne(MemoExtraction::class)->latestOfMany();
    }

    public function extractions(): HasMany
    {
        return $this->hasMany(MemoExtraction::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('created_at');
    }

    public function hasPdfFile(): bool
    {
        return ! empty($this->file_path);
    }
}
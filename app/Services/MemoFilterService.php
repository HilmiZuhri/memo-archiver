<?php

namespace App\Services;

use App\Enums\MemoStatus;
use App\Models\Memo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class MemoFilterService
{
    /**
     * @return array<string, string|null>
     */
    public function extractFilters(Request $request): array
    {
        $fields = [
            'q',
            'memo_number',
            'subject',
            'sender',
            'recipient',
            'memo_date',
            'date_from',
            'date_to',
            'status',
            'sort',
        ];

        $filters = [];
        foreach ($fields as $field) {
            $value = $request->input($field);
            $filters[$field] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        // Pastikan status hanya menerima enum yang valid
        if ($filters['status'] !== null && ! in_array($filters['status'], MemoStatus::values(), true)) {
            $filters['status'] = null;
        }

        return $filters;
    }

    /**
     * @param  array<string, string|null>  $filters
     */
    public function hasActiveFilters(array $filters): bool
    {
        foreach (['q', 'memo_number', 'subject', 'sender', 'recipient', 'memo_date', 'date_from', 'date_to', 'status'] as $key) {
            if (! empty($filters[$key])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, string|null>  $filters
     * @return Builder<Memo>
     */
    public function buildQuery(array $filters): Builder
    {
        $query = Memo::query()->with(['uploader:id,name', 'approver:id,name']);

        if (! empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(function (Builder $sub) use ($term) {
                $sub->where('memo_number', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('sender', 'like', $term)
                    ->orWhere('recipient', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhere('original_filename', 'like', $term);
            });
        }

        foreach (['memo_number', 'subject', 'sender', 'recipient'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, 'like', '%' . $filters[$field] . '%');
            }
        }

        if (! empty($filters['memo_date']) && $this->isValidDate($filters['memo_date'])) {
            $query->whereDate('memo_date', $filters['memo_date']);
        }

        if (! empty($filters['date_from']) && $this->isValidDate($filters['date_from'])) {
            $query->whereDate('memo_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to']) && $this->isValidDate($filters['date_to'])) {
            $query->whereDate('memo_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        match ($filters['sort'] ?? 'latest') {
            'oldest' => $query->oldest('created_at'),
            'memo_date_desc' => $query->orderByDesc('memo_date')->orderByDesc('created_at'),
            'memo_date_asc' => $query->orderBy('memo_date')->orderBy('created_at'),
            'memo_number_asc' => $query->orderBy('memo_number'),
            default => $query->latest('created_at'),
        };

        return $query;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
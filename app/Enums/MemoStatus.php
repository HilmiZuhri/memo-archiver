<?php

namespace App\Enums;

enum MemoStatus: string
{
    case UPLOADED = 'uploaded';
    case PROCESSING = 'processing';
    case NEEDS_REVIEW = 'needs_review';
    case APPROVED = 'approved';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::UPLOADED => 'Baru Diunggah',
            self::PROCESSING => 'Sedang Diproses',
            self::NEEDS_REVIEW => 'Perlu Review',
            self::APPROVED => 'Diarsipkan',
            self::FAILED => 'Gagal Diproses',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::UPLOADED => 'info',
            self::PROCESSING => 'neutral',
            self::NEEDS_REVIEW => 'warning',
            self::APPROVED => 'success',
            self::FAILED => 'danger',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
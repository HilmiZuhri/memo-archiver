<?php

namespace App\Enums;

enum ActivityAction: string
{
    case AUTH_LOGIN = 'auth.login';
    case AUTH_LOGOUT = 'auth.logout';
    case MEMO_CREATED = 'memo.created';
    case MEMO_UPLOADED = 'memo.uploaded';
    case MEMO_EXTRACTED = 'memo.extracted';
    case MEMO_EXTRACTION_FAILED = 'memo.extraction_failed';
    case MEMO_UPDATED = 'memo.updated';
    case MEMO_APPROVED = 'memo.approved';
    case MEMO_DELETED = 'memo.deleted';
    case MEMO_DOWNLOADED = 'memo.downloaded';
    case MEMO_EXPORTED = 'memo.exported';

    public function label(): string
    {
        return match ($this) {
            self::AUTH_LOGIN => 'Login Sistem',
            self::AUTH_LOGOUT => 'Logout Sistem',
            self::MEMO_CREATED => 'Memo Dibuat',
            self::MEMO_UPLOADED => 'PDF Diunggah',
            self::MEMO_EXTRACTED => 'Ekstraksi Selesai',
            self::MEMO_EXTRACTION_FAILED => 'Ekstraksi Gagal',
            self::MEMO_UPDATED => 'Metadata Diperbarui',
            self::MEMO_APPROVED => 'Arsip Disetujui',
            self::MEMO_DELETED => 'Arsip Dihapus',
            self::MEMO_DOWNLOADED => 'PDF Diunduh',
            self::MEMO_EXPORTED => 'Data Diekspor',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::MEMO_APPROVED, self::MEMO_EXTRACTED => 'success',
            self::MEMO_EXTRACTION_FAILED, self::MEMO_DELETED => 'danger',
            self::MEMO_UPDATED => 'warning',
            self::MEMO_CREATED, self::MEMO_UPLOADED, self::MEMO_EXPORTED, self::MEMO_DOWNLOADED => 'info',
            default => 'neutral',
        };
    }
}
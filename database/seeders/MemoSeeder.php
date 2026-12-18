<?php

namespace Database\Seeders;

use App\Enums\MemoStatus;
use App\Models\Memo;
use App\Models\User;
use Illuminate\Database\Seeder;

class MemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@memo-archive.local')->first();

        $samples = [
            [
                'memo_number' => '001/MEMO/GA/I/2026',
                'subject' => 'Jadwal Pemeliharaan Jaringan Internal Kantor Pusat',
                'sender' => 'Divisi General Affairs & IT',
                'recipient' => 'Seluruh Kepala Departemen',
                'memo_date' => '2026-01-12',
                'notes' => 'Dummy data untuk pengujian tampilan arsip.',
                'status' => MemoStatus::APPROVED,
                'approved_by' => $admin?->id,
                'approved_at' => now()->subDays(20),
            ],
            [
                'memo_number' => '014/MEMO/HR/II/2026',
                'subject' => 'Pembaruan Prosedur Pengajuan Cuti Tahunan',
                'sender' => 'Human Resources Department',
                'recipient' => 'Seluruh Karyawan',
                'memo_date' => '2026-02-05',
                'notes' => 'Berlaku mulai awal bulan berikutnya.',
                'status' => MemoStatus::APPROVED,
                'approved_by' => $admin?->id,
                'approved_at' => now()->subDays(10),
            ],
            [
                'memo_number' => '027/MEMO/FIN/III/2026',
                'subject' => 'Batas Akhir Pengajuan Reimbursement Kuartal I',
                'sender' => 'Finance & Accounting',
                'recipient' => 'Seluruh Unit Operasional',
                'memo_date' => '2026-03-18',
                'notes' => 'Menunggu pemeriksaan ulang kelengkapan lampiran.',
                'status' => MemoStatus::NEEDS_REVIEW,
                'approved_by' => null,
                'approved_at' => null,
            ],
            [
                'memo_number' => null,
                'subject' => 'Dokumen Memo Baru Belum Diekstrak',
                'sender' => null,
                'recipient' => null,
                'memo_date' => null,
                'notes' => null,
                'status' => MemoStatus::UPLOADED,
                'approved_by' => null,
                'approved_at' => null,
            ],
        ];

        foreach ($samples as $sample) {
            if ($sample['memo_number'] !== null) {
                Memo::updateOrCreate(
                    ['memo_number' => $sample['memo_number']],
                    array_merge($sample, ['uploaded_by' => $admin?->id])
                );
            } else {
                Memo::firstOrCreate(
                    ['subject' => $sample['subject'], 'status' => MemoStatus::UPLOADED],
                    array_merge($sample, ['uploaded_by' => $admin?->id])
                );
            }
        }
    }
}
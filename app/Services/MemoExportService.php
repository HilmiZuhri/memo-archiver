<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\Memo;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MemoExportService
{
    public function __construct(
        private readonly MemoFilterService $filterService,
        private readonly ExportSettingsService $exportSettings,
        private readonly ActivityLoggerService $activityLogger,
    ) {}

    /**
     * @param  array<string, string|null>  $filters
     */
    public function export(array $filters, string $format): BinaryFileResponse
    {
        $isCsv = strtolower($format) === 'csv';
        $extension = $isCsv ? 'csv' : 'xlsx';
        $contentType = $isCsv
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        $columns = $this->exportSettings->getEnabledColumns();
        if (empty($columns)) {
            $columns = array_values(array_filter(
                $this->exportSettings->defaultColumns(),
                fn (array $col) => $col['enabled']
            ));
        }

        $headers = array_column($columns, 'label');
        $columnKeys = array_column($columns, 'key');

        $baseTemp = tempnam(sys_get_temp_dir(), 'memo_export_');
        $tempPath = $baseTemp . '.' . $extension;
        @rename($baseTemp, $tempPath);

        $writer = $isCsv ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tempPath);

        if ($isCsv) {
            $writer->addRow(Row::fromValues($headers));
        } else {
            $headerStyle = (new Style())->setFontBold();
            $writer->addRow(Row::fromValues($headers, $headerStyle));
        }

        $exportedCount = 0;

        $this->filterService->buildQuery($filters)->chunk(200, function ($memos) use ($writer, $columnKeys, $isCsv, &$exportedCount) {
            foreach ($memos as $memo) {
                $rowValues = array_map(
                    function (string $key) use ($memo, $isCsv) {
                        $val = $this->resolveColumnValue($memo, $key);
                        return $isCsv ? $this->neutralizeCsvFormula($val) : $val;
                    },
                    $columnKeys
                );

                $writer->addRow(Row::fromValues($rowValues));
                $exportedCount++;
            }
        });

        $writer->close();

        $downloadName = 'memo-archives-' . now()->format('Ymd-His') . '.' . $extension;

        $this->activityLogger->log(
            ActivityAction::MEMO_EXPORTED,
            "Mengekspor {$exportedCount} data arsip memo ke format " . strtoupper($extension),
            null,
            [
                'format' => $extension,
                'count' => $exportedCount,
                'filters' => array_filter($filters),
                'columns' => $columnKeys,
            ]
        );

        return response()
            ->download($tempPath, $downloadName, [
                'Content-Type' => $contentType,
                'X-Content-Type-Options' => 'nosniff',
            ])
            ->deleteFileAfterSend(true);
    }

    private function resolveColumnValue(Memo $memo, string $key): string
    {
        return match ($key) {
            'memo_number' => $memo->memo_number ?? '',
            'subject' => $memo->subject ?? '',
            'sender' => $memo->sender ?? '',
            'recipient' => $memo->recipient ?? '',
            'memo_date' => $memo->memo_date?->format('Y-m-d') ?? '',
            'notes' => $memo->notes ?? '',
            'status' => $memo->status->label(),
            'approved_at' => ($memo->approved_at ?? $memo->created_at)?->format('Y-m-d H:i') ?? '',
            'original_filename' => $memo->original_filename ?? '',
            'uploader' => $memo->uploader?->name ?? '',
            'approver' => $memo->approver?->name ?? '',
            default => '',
        };
    }

    /**
     * Mencegah CSV Formula Injection (CWE-1236) saat file dibuka di Excel / Google Sheets.
     */
    private function neutralizeCsvFormula(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
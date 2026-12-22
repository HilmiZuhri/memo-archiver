<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Auth;

class ExportSettingsService
{
    public const KEY_EXPORT_COLUMNS = 'export_columns';

    /**
     * @return array<int, array{key: string, label: string, default_label: string, enabled: bool, order: int}>
     */
    public function defaultColumns(): array
    {
        $defs = [
            ['key' => 'memo_number', 'label' => 'Nomor Memo', 'enabled' => true],
            ['key' => 'subject', 'label' => 'Perihal', 'enabled' => true],
            ['key' => 'sender', 'label' => 'Pengirim', 'enabled' => true],
            ['key' => 'recipient', 'label' => 'Penerima', 'enabled' => true],
            ['key' => 'memo_date', 'label' => 'Tanggal Memo', 'enabled' => true],
            ['key' => 'notes', 'label' => 'Keterangan', 'enabled' => true],
            ['key' => 'status', 'label' => 'Status Arsip', 'enabled' => true],
            ['key' => 'approved_at', 'label' => 'Tanggal Pengarsipan', 'enabled' => true],
            ['key' => 'original_filename', 'label' => 'Nama File PDF', 'enabled' => false],
            ['key' => 'uploader', 'label' => 'Diunggah Oleh', 'enabled' => false],
            ['key' => 'approver', 'label' => 'Disetujui Oleh', 'enabled' => false],
        ];

        return array_map(
            fn (array $item, int $idx) => [
                'key' => $item['key'],
                'label' => $item['label'],
                'default_label' => $item['label'],
                'enabled' => $item['enabled'],
                'order' => $idx + 1,
            ],
            $defs,
            array_keys($defs)
        );
    }

    /**
     * @return array<int, array{key: string, label: string, default_label: string, enabled: bool, order: int}>
     */
    public function getColumns(): array
    {
        $defaults = $this->defaultColumns();
        $saved = Setting::where('key', self::KEY_EXPORT_COLUMNS)->value('value');

        if (! is_array($saved) || empty($saved)) {
            return $defaults;
        }

        $savedMap = collect($saved)->keyBy('key');
        $merged = [];

        foreach ($defaults as $default) {
            $item = $savedMap->get($default['key']);

            if (is_array($item)) {
                $label = trim((string) ($item['label'] ?? ''));
                $merged[] = [
                    'key' => $default['key'],
                    'label' => $label !== '' ? mb_substr($label, 0, 100) : $default['default_label'],
                    'default_label' => $default['default_label'],
                    'enabled' => (bool) ($item['enabled'] ?? $default['enabled']),
                    'order' => max(1, (int) ($item['order'] ?? $default['order'])),
                ];
            } else {
                $merged[] = $default;
            }
        }

        usort($merged, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return array_values(array_map(
            function (array $col, int $index) {
                $col['order'] = $index + 1;
                return $col;
            },
            $merged,
            array_keys($merged)
        ));
    }

    /**
     * @return array<int, array{key: string, label: string, default_label: string, enabled: bool, order: int}>
     */
    public function getEnabledColumns(): array
    {
        return array_values(array_filter(
            $this->getColumns(),
            fn (array $col) => $col['enabled']
        ));
    }

    /**
     * @param  array<string, array{label?: string, enabled?: bool|string, order?: int|string}>  $submitted
     */
    public function saveColumns(array $submitted): void
    {
        $defaults = collect($this->defaultColumns())->keyBy('key');
        $payload = [];

        foreach ($defaults as $key => $default) {
            $input = $submitted[$key] ?? [];
            $label = trim((string) ($input['label'] ?? ''));

            $payload[] = [
                'key' => $key,
                'label' => $label !== '' ? mb_substr($label, 0, 100) : $default['default_label'],
                'enabled' => ! empty($input['enabled']),
                'order' => max(1, (int) ($input['order'] ?? $default['order'])),
            ];
        }

        usort($payload, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        foreach ($payload as $i => &$row) {
            $row['order'] = $i + 1;
        }

        Setting::updateOrCreate(
            ['key' => self::KEY_EXPORT_COLUMNS],
            [
                'value' => $payload,
                'updated_by' => Auth::id(),
            ]
        );
    }

    public function resetToDefaults(): void
    {
        Setting::where('key', self::KEY_EXPORT_COLUMNS)->delete();
    }
}
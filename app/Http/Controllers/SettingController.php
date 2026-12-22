<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateExportSettingsRequest;
use App\Services\ExportSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly ExportSettingsService $exportSettings,
    ) {}

    public function index(): View
    {
        return view('settings.index', [
            'columns' => $this->exportSettings->getColumns(),
        ]);
    }

    public function update(UpdateExportSettingsRequest $request): RedirectResponse
    {
        $this->exportSettings->saveColumns($request->validated('columns'));

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan urutan dan nama kolom ekspor berhasil disimpan.');
    }

    public function reset(): RedirectResponse
    {
        $this->exportSettings->resetToDefaults();

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan kolom ekspor dikembalikan ke konfigurasi default.');
    }
}
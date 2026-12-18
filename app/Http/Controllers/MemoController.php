<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemoRequest;
use App\Http\Requests\UpdateMemoRequest;
use App\Models\Memo;
use App\Services\MemoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MemoController extends Controller
{
    public function __construct(
        private readonly MemoService $memoService,
    ) {}

    public function index(): View
    {
        $memos = Memo::query()
            ->with(['uploader:id,name', 'approver:id,name'])
            ->latest('created_at')
            ->paginate(15);

        return view('memos.index', compact('memos'));
    }

    public function create(): View
    {
        return view('memos.create');
    }

    public function store(StoreMemoRequest $request): RedirectResponse
    {
        $memo = $this->memoService->createManualMemo($request->validated());

        return redirect()
            ->route('memos.show', $memo)
            ->with('success', "Arsip memo {$memo->memo_number} berhasil disimpan.");
    }

    public function show(Memo $memo): View
    {
        $memo->load([
            'uploader:id,name',
            'approver:id,name',
            'extraction',
            'activityLogs.user:id,name',
        ]);

        return view('memos.show', compact('memo'));
    }

    public function edit(Memo $memo): View
    {
        return view('memos.edit', compact('memo'));
    }

    public function update(UpdateMemoRequest $request, Memo $memo): RedirectResponse
    {
        $this->memoService->updateMemo($memo, $request->validated());

        return redirect()
            ->route('memos.show', $memo)
            ->with('success', 'Metadata memo berhasil diperbarui.');
    }

    public function destroy(Memo $memo): RedirectResponse
    {
        $this->memoService->deleteMemo($memo);

        return redirect()
            ->route('memos.index')
            ->with('success', 'Arsip memo berhasil dihapus.');
    }
}
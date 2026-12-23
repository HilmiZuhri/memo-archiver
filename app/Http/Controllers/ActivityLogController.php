<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $actionFilter = $request->string('action')->trim()->toString();
        $keyword = $request->string('q')->trim()->toString();
        $allowedActions = array_column(ActivityAction::cases(), 'value');

        if (! in_array($actionFilter, $allowedActions, true)) {
            $actionFilter = '';
        }

        $logs = ActivityLog::query()
            ->with(['user:id,name', 'memo:id,memo_number,subject'])
            ->when($actionFilter !== '', fn ($q) => $q->where('action', $actionFilter))
            ->when($keyword !== '', function ($q) use ($keyword) {
                $term = '%' . $keyword . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('description', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('activity-logs.index', [
            'logs' => $logs,
            'actionFilter' => $actionFilter,
            'keyword' => $keyword,
        ]);
    }
}
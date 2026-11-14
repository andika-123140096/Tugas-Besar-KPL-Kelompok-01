<?php

namespace App\Http\Controllers\Owner;

use App\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ListAuditLogsRequest;
use App\Models\AuditLog;
use App\Services\AuditHistory;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function index(ListAuditLogsRequest $request, AuditHistory $history): Response
    {
        $filters = $request->validated();

        return response()->view('owner.audit.index', [
            'events' => $history->listing($filters), 'filters' => $filters, 'actions' => AuditAction::cases(),
            'hasFilters' => collect($filters)->except('page')->contains(fn (mixed $value): bool => $value !== null && $value !== ''),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function show(AuditLog $auditLog, AuditHistory $history): Response
    {
        Gate::authorize('view', $auditLog);

        return response()->view('owner.audit.show', ['event' => $history->present($auditLog)])
            ->header('Cache-Control', 'no-store, private');
    }
}

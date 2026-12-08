<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only by design: there are no routes that change the audit log (NFR-04). */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'actor' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:80'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return view('audit.index', [
            'logs' => AuditLog::with('actor')
                ->when($filters['actor'] ?? null, fn ($query, $id) => $query->where('actor_id', $id))
                ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
                ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('occurred_at', '>=', $date))
                ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('occurred_at', '<=', $date))
                ->latest('occurred_at')->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'actors' => User::orderBy('full_name')->pluck('full_name', 'id')->all(),
            'actions' => AuditLog::distinct()->orderBy('action')->pluck('action', 'action')->all(),
        ]);
    }
}

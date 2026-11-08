<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display who changed which record and when.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(AuditLog::MODEL_LABELS))],
            'event' => ['nullable', Rule::in(array_keys(AuditLog::EVENTS))],
        ]);

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->when($validated['type'] ?? null, fn ($query, string $type) => $query->where('auditable_type', $type))
            ->when($validated['event'] ?? null, fn ($query, string $event) => $query->where('event', $event))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('pages.settings.audit', [
            'logs' => $logs,
            'type' => $validated['type'] ?? null,
            'event' => $validated['event'] ?? null,
        ]);
    }
}

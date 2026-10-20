<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $entries = AuditLog::query()
            ->with('user')
            ->when($request->filled('event'), fn ($query) => $query->where('event', $request->query('event')))
            ->when($request->filled('user_id'), fn ($query) => $request->query('user_id') === 'system'
                ? $query->whereNull('user_id')
                : $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('until'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('until')))
            ->latest('created_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('settings.audit.index', [
            'entries' => $entries,
            'events' => AuditLog::query()->distinct()->orderBy('event')->pluck('event'),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['event', 'user_id', 'from', 'until']),
        ]);
    }
}

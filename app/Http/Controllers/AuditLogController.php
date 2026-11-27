<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __invoke(Request $request)
    {
        $search = $request->string('q')->limit(60)->toString();
        $records = AuditLog::query()->with('actor:id,name')
            ->when($search !== '', fn ($query) => $query->where('activity', 'like', "%{$search}%"))
            ->orderByDesc('occurred_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('office.audit', compact('records', 'search'));
    }
}

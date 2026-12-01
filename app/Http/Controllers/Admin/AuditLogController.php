<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        return view('admin.audit-logs.index', [
            'logs' => AuditLog::query()->with('user:id,name')->latest('created_at')->latest('id')->paginate(30),
        ]);
    }
}

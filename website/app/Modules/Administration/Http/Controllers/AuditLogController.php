<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\AuditLog;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/audit-logs', [
            'logs' => AuditLog::with('actor')->latest('id')->paginate(30)
                ->through(fn (AuditLog $log) => self::row($log)),
        ]);
    }

    /** @return array<string, mixed> */
    public static function row(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'action' => $log->action,
            'actor' => $log->actor?->name,
            'subject' => $log->subject_type === null ? null : $log->subject_type.' #'.$log->subject_id,
            'before' => $log->before,
            'after' => $log->after,
            'ip' => $log->ip,
            'created_at' => $log->created_at->toIso8601String(),
        ];
    }
}

<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Panggil di dalam transaksi yang sama dengan perubahan datanya. */
class AuditLogger
{
    private const SECRET = ['password', 'token', 'secret', 'key', 'recovery'];

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, ?Model $subject = null, array $before = [], array $after = [], ?User $actor = null): AuditLog
    {
        $actor ??= Auth::user();

        return AuditLog::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject === null ? null : Str::snake(class_basename($subject)),
            'subject_id' => $subject?->getKey(),
            'before' => $before === [] ? null : $this->mask($before),
            'after' => $after === [] ? null : $this->mask($after),
            'ip' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 509),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function mask(array $values): array
    {
        foreach ($values as $key => $value) {
            if (Str::contains(Str::lower((string) $key), self::SECRET)) {
                $values[$key] = '[hidden]';
            } elseif (is_array($value)) {
                $values[$key] = $this->mask($value);
            }
        }

        return $values;
    }
}

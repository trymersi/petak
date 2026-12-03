<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Catatan audit, hanya insert (docs/04: setiap perubahan status tercatat). */
class Audit
{
    public static function log(string $action, ?object $subject = null, array $changes = []): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject->id ?? null,
            'changes' => $changes ? json_encode($changes) : null,
            'ip' => request()?->ip(),
        ]);
    }
}

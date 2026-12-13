<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Audit
{
    public static function log(string $module, string $action, string $description, ?Model $subject = null): void
    {
        try {
            DB::table('audit_logs')->insert([
                'user_id' => auth()->id(),
                'module' => $module,
                'action' => $action,
                'description' => mb_substr($description, 0, 255),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'ip_address' => request()->ip(),
                'user_agent' => (string) request()->userAgent(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
            // Log audit tidak boleh menggagalkan aksi utama.
        }
    }
}

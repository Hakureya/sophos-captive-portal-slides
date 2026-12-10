<?php
namespace App\Support;

use App\Models\AuditLog;

class Audit
{
    public static function log(string $action, ?string $subject = null, ?string $detail = null): void
    {
        try {
            $u = auth()->user();
            AuditLog::create([
                'user_id'   => $u?->id,
                'user_name' => $u?->name,
                'action'    => $action,
                'subject'   => $subject ? mb_substr($subject, 0, 190) : null,
                'detail'    => $detail,
                'ip'        => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            // pencatatan tidak boleh menggagalkan aksi utama
        }
    }
}

<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    public static function record(
        string $event,
        Model $model,
        array $old = [],
        array $new = [],
        ?string $label = null,
    ): void {
        AuditLog::create([
            'user_id' => auth()->id(), // null si es consola (seeders, tinker)
            'event' => $event,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'label' => $label ?? (method_exists($model, 'auditLabel') ? $model->auditLabel() : null),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
        ]);
    }
}
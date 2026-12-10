<?php

namespace App\Models\Concerns;

use App\Support\Audit;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            Audit::record('created', $model, [], $model->auditValues($model->getAttributes()));
        });

        static::updated(function ($model) {
            $new = $model->auditValues($model->getChanges());

            if (! $new) {
                return; // solo cambió updated_at u otro campo ignorado
            }

            $old = $model->auditValues(array_intersect_key($model->getOriginal(), $new));
            Audit::record('updated', $model, $old, $new);
        });

        static::deleted(function ($model) {
            Audit::record('deleted', $model, $model->auditValues($model->getAttributes()));
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(fn ($model) => Audit::record('restored', $model));
        }
    }

    /** Campos que nunca se registran */
    public function auditIgnored(): array
    {
        return ['id', 'created_at', 'updated_at', 'deleted_at', 'remember_token'];
    }

    /** Quita los ignorados y oculta el valor de los campos "hidden" (por ejemplo, password) */
    public function auditValues(array $attributes): array
    {
        $values = Arr::except($attributes, $this->auditIgnored());

        foreach ($this->getHidden() as $hidden) {
            if (array_key_exists($hidden, $values)) {
                $values[$hidden] = '[oculto]';
            }
        }

        return $values;
    }

    /** Texto que identifica al registro en la pantalla de auditoría */
    public function auditLabel(): string
    {
        foreach (['sku', 'name', 'email'] as $attribute) {
            if (! empty($this->{$attribute})) {
                return (string) $this->{$attribute};
            }
        }

        return '#'.$this->getKey();
    }
}
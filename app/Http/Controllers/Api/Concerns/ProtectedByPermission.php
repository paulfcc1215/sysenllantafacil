<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Routing\Controllers\Middleware;

trait ProtectedByPermission
{
    abstract protected static function permissionPrefix(): string;

    public static function middleware(): array
    {
        $p = static::permissionPrefix();

        return [
            new Middleware("permission:$p.view", only: ['index', 'show']),
            new Middleware("permission:$p.create", only: ['store']),
            new Middleware("permission:$p.update", only: ['update']),
            new Middleware("permission:$p.delete", only: ['destroy']),
        ];
    }
}
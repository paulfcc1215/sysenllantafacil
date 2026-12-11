<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\City;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Profile;
use App\Models\Province;
use App\Models\Tire;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class AuditLogController extends Controller
{
    /** Nombre corto de la entidad => clase del modelo */
    private const ENTITIES = [
        'Tire' => Tire::class,
        'Brand' => Brand::class,
        'Customer' => Customer::class,
        'Location' => Location::class,
        'Country' => Country::class,
        'Province' => Province::class,
        'City' => City::class,
        'User' => User::class,
        'Profile' => Profile::class,
        'Role' => Role::class,
    ];

    public function index(Request $request)
    {
        $request->validate([
            'user_id' => ['nullable', 'integer'],
            'entity_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return AuditLog::query()->with('user:id,name,email')
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->event, fn ($q, $v) => $q->where('event', $v))
            ->when($request->entity, fn ($q, $v) => $q->where('auditable_type', self::ENTITIES[$v] ?? '__ninguna__'))
            ->when($request->entity_id, fn ($q, $v) => $q->where('auditable_id', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->q, fn ($q, $v) => $q->where('label', 'ilike', "%$v%"))
            ->latest('id')
            ->paginate(min($request->integer('per_page', 15), 100))
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'created_at' => $log->created_at,
                'user' => $log->user?->only(['id', 'name', 'email']),
                'event' => $log->event,
                'entity' => class_basename($log->auditable_type),
                'entity_id' => $log->auditable_id,
                'label' => $log->label,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip_address' => $log->ip_address,
            ]);
    }
}

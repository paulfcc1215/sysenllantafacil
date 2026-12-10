<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocalRequest;
use App\Http\Resources\LocalResource;
use App\Models\Local;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocalController extends Controller
{
    private const RELACIONES = [
        'contactos',
        'direcciones.pais',
        'direcciones.provincia',
        'direcciones.ciudad',
        'horarios',
        'productos',
    ];

    /**
     * GET /api/locales
     * Filtros: q, activo, es_principal, propio, propietario_tipo, propietario_id,
     *          pais_id, provincia_id, ciudad_id, per_page
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'activo' => ['nullable', 'boolean'],
            'es_principal' => ['nullable', 'boolean'],
            'propio' => ['nullable', 'boolean'],
            'propietario_tipo' => ['nullable', 'string', 'max:50'],
            'propietario_id' => ['nullable', 'integer'],
            'pais_id' => ['nullable', 'integer'],
            'provincia_id' => ['nullable', 'integer'],
            'ciudad_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $locales = Local::query()
            ->with(self::RELACIONES)
            ->when($request->filled('q'), fn ($q) => $q->where('nombre', 'ilike', '%'.$request->q.'%'))
            ->when($request->has('activo'), fn ($q) => $q->where('activo', $request->boolean('activo')))
            ->when($request->has('es_principal'), fn ($q) => $q->where('es_principal', $request->boolean('es_principal')))
            ->when($request->boolean('propio'), fn ($q) => $q->whereNull('propietario_type'))
            ->when($request->filled('propietario_tipo'), fn ($q) => $q->where('propietario_type', $request->propietario_tipo))
            ->when($request->filled('propietario_id'), fn ($q) => $q->where('propietario_id', $request->propietario_id))
            ->when(
                $request->filled('pais_id') || $request->filled('provincia_id') || $request->filled('ciudad_id'),
                fn ($q) => $q->whereHas('direcciones', function ($d) use ($request) {
                    foreach (['pais_id', 'provincia_id', 'ciudad_id'] as $campo) {
                        if ($request->filled($campo)) {
                            $d->where($campo, $request->input($campo));
                        }
                    }
                })
            )
            ->orderBy('nombre')
            ->paginate($request->integer('per_page', 15));

        return LocalResource::collection($locales);
    }

    /** POST /api/locales */
    public function store(LocalRequest $request): JsonResponse
    {
        $data = $request->validated();
        $tipo = $data['propietario_tipo'] ?? null;
        $id = isset($data['propietario_id']) ? (int) $data['propietario_id'] : null;

        $local = DB::transaction(function () use ($data, $tipo, $id) {
            // El primer local de un propietario es principal automáticamente.
            $esPrincipal = $this->aBool($data['es_principal'] ?? false)
                || ! Local::delPropietario($tipo, $id)->exists();

            if ($esPrincipal) {
                $this->quitarPrincipal($tipo, $id);
            }

            $local = Local::create([
                'nombre' => $data['nombre'],
                'activo' => $data['activo'] ?? true,
                'propietario_type' => $tipo,
                'propietario_id' => $tipo === null ? null : $id,
                'es_principal' => $esPrincipal,
            ]);

            $this->sincronizarHijos($local, $data);

            return $local;
        });

        return (new LocalResource($local->load(self::RELACIONES)))
            ->response()
            ->setStatusCode(201);
    }

    /** GET /api/locales/{local} */
    public function show(Local $local): LocalResource
    {
        return new LocalResource($local->load(self::RELACIONES));
    }

    /**
     * PUT|PATCH /api/locales/{local}
     * El propietario no se puede cambiar. Cada colección enviada (contactos,
     * direcciones, horarios, productos) reemplaza por completo a la anterior;
     * si no se envía, se conserva.
     */
    public function update(LocalRequest $request, Local $local): LocalResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($local, $data) {
            $atributos = array_intersect_key($data, array_flip(['nombre', 'activo']));

            if (array_key_exists('es_principal', $data)) {
                $quiereSerPrincipal = $this->aBool($data['es_principal']);

                if (! $quiereSerPrincipal && $local->es_principal) {
                    throw ValidationException::withMessages([
                        'es_principal' => 'Para quitar el local principal, marque otro local como principal.',
                    ]);
                }

                if ($quiereSerPrincipal && ! $local->es_principal) {
                    $this->quitarPrincipal($local->propietario_type, $local->propietario_id);
                    $atributos['es_principal'] = true;
                }
            }

            $local->update($atributos);
            $this->sincronizarHijos($local, $data);
        });

        return new LocalResource($local->refresh()->load(self::RELACIONES));
    }

    /** DELETE /api/locales/{local} (borrado lógico) */
    public function destroy(Local $local): JsonResponse
    {
        $hayOtros = Local::delPropietario($local->propietario_type, $local->propietario_id)
            ->whereKeyNot($local->id)
            ->exists();

        if ($local->es_principal && $hayOtros) {
            throw ValidationException::withMessages([
                'local' => 'No se puede eliminar el local principal; marque otro local como principal primero.',
            ]);
        }

        DB::transaction(function () use ($local) {
            $local->forceFill(['es_principal' => false])->save();
            $local->delete();
        });

        return response()->json(null, 204);
    }

    private function quitarPrincipal(?string $tipo, ?int $id): void
    {
        Local::delPropietario($tipo, $id)
            ->where('es_principal', true)
            ->update(['es_principal' => false]);
    }

    private function sincronizarHijos(Local $local, array $data): void
    {
        foreach (['contactos', 'direcciones', 'horarios'] as $relacion) {
            if (array_key_exists($relacion, $data)) {
                $local->$relacion()->delete();
                $local->$relacion()->createMany($data[$relacion]);
            }
        }

        if (array_key_exists('productos', $data)) {
            $local->productos()->sync($data['productos']);
        }
    }

    private function aBool(mixed $valor): bool
    {
        return filter_var($valor, FILTER_VALIDATE_BOOLEAN);
    }
}

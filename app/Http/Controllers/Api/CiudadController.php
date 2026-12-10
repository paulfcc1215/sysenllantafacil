<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ciudad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CiudadController extends Controller
{
    /** GET /api/ciudades?provincia_id=1 */
    public function index(Request $request): Collection
    {
        return Ciudad::query()
            ->when($request->filled('provincia_id'), fn ($q) => $q->where('provincia_id', $request->integer('provincia_id')))
            ->orderBy('nombre')
            ->get();
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'provincia_id' => ['required', 'integer', 'exists:provincias,id'],
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('ciudades')->where('provincia_id', $request->input('provincia_id')),
            ],
        ]);

        return response()->json(Ciudad::create($data), 201);
    }

    public function show(Ciudad $ciudad): Ciudad
    {
        return $ciudad;
    }

    public function update(Request $request, Ciudad $ciudad): Ciudad
    {
        $data = $request->validate([
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('ciudades')->where('provincia_id', $ciudad->provincia_id)->ignore($ciudad->id),
            ],
        ]);

        $ciudad->update($data);

        return $ciudad;
    }

    public function destroy(Ciudad $ciudad): JsonResponse
    {
        if ($ciudad->direcciones()->exists()) {
            throw ValidationException::withMessages([
                'ciudad' => 'No se puede eliminar: tiene direcciones asociadas.',
            ]);
        }

        $ciudad->delete();

        return response()->json(null, 204);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Provincia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProvinciaController extends Controller
{
    /** GET /api/provincias?pais_id=1 */
    public function index(Request $request): Collection
    {
        return Provincia::query()
            ->when($request->filled('pais_id'), fn ($q) => $q->where('pais_id', $request->integer('pais_id')))
            ->orderBy('nombre')
            ->get();
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pais_id' => ['required', 'integer', 'exists:paises,id'],
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('provincias')->where('pais_id', $request->input('pais_id')),
            ],
            'region' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json(Provincia::create($data), 201);
    }

    public function show(Provincia $provincia): Provincia
    {
        return $provincia;
    }

    public function update(Request $request, Provincia $provincia): Provincia
    {
        $data = $request->validate([
            'nombre' => [
                'sometimes', 'string', 'max:100',
                Rule::unique('provincias')->where('pais_id', $provincia->pais_id)->ignore($provincia->id),
            ],
            'region' => ['nullable', 'string', 'max:30'],
        ]);

        $provincia->update($data);

        return $provincia;
    }

    public function destroy(Provincia $provincia): JsonResponse
    {
        if ($provincia->ciudades()->exists() || $provincia->direcciones()->exists()) {
            throw ValidationException::withMessages([
                'provincia' => 'No se puede eliminar: tiene ciudades o direcciones asociadas.',
            ]);
        }

        $provincia->delete();

        return response()->json(null, 204);
    }
}

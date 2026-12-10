<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pais;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaisController extends Controller
{
    public function index(): Collection
    {
        return Pais::orderBy('nombre')->get();
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:paises,nombre'],
            'codigo_iso' => ['required', 'string', 'size:2', 'unique:paises,codigo_iso'],
        ]);
        $data['codigo_iso'] = strtoupper($data['codigo_iso']);

        return response()->json(Pais::create($data), 201);
    }

    public function show(Pais $pais): Pais
    {
        return $pais;
    }

    public function update(Request $request, Pais $pais): Pais
    {
        $data = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:100', Rule::unique('paises', 'nombre')->ignore($pais->id)],
            'codigo_iso' => ['sometimes', 'string', 'size:2', Rule::unique('paises', 'codigo_iso')->ignore($pais->id)],
        ]);
        if (isset($data['codigo_iso'])) {
            $data['codigo_iso'] = strtoupper($data['codigo_iso']);
        }

        $pais->update($data);

        return $pais;
    }

    public function destroy(Pais $pais): JsonResponse
    {
        if ($pais->provincias()->exists() || $pais->direcciones()->exists()) {
            throw ValidationException::withMessages([
                'pais' => 'No se puede eliminar: tiene provincias o direcciones asociadas.',
            ]);
        }

        $pais->delete();

        return response()->json(null, 204);
    }
}

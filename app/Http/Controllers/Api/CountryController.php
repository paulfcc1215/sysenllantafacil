<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\Rule;

class CountryController extends Controller implements HasMiddleware
{
    use ProtectedByPermission;

    protected static function permissionPrefix(): string
    {
        return 'countries';
    }

    public function index(Request $request)
    {
        return Country::query()
            ->when($request->q, fn ($q, $v) => $q->where('name', 'ilike', "%$v%"))
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 15), 100));
    }

    public function store(Request $request)
    {
        return response()->json(Country::create($this->validated($request)), 201);
    }

    public function show(Country $country)
    {
        return $country;
    }

    public function update(Request $request, Country $country)
    {
        $country->update($this->validated($request, $country));

        return $country;
    }

    public function destroy(Country $country)
    {
        if ($country->provinces()->exists() || $country->addresses()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: el país tiene provincias o direcciones asociadas.'], 409);
        }

        $country->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?Country $country = null): array
    {
        $req = $country ? 'sometimes' : 'required';

        if ($request->filled('iso_code')) {
            $request->merge(['iso_code' => strtoupper($request->iso_code)]);
        }

        return $request->validate([
            'name' => [$req, 'string', 'max:100', Rule::unique('countries', 'name')->ignore($country)],
            'iso_code' => [$req, 'string', 'size:2', Rule::unique('countries', 'iso_code')->ignore($country)],
        ]);
    }
}

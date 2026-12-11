<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\Rule;

class ProvinceController extends Controller implements HasMiddleware
{
    use ProtectedByPermission;

    protected static function permissionPrefix(): string
    {
        return 'provinces';
    }

    public function index(Request $request)
    {
        return Province::query()
            ->when($request->country_id, fn ($q, $v) => $q->where('country_id', $v))
            ->when($request->q, fn ($q, $v) => $q->where('name', 'ilike', "%$v%"))
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 15), 100));
    }

    public function store(Request $request)
    {
        return response()->json(Province::create($this->validated($request)), 201);
    }

    public function show(Province $province)
    {
        return $province->load('country:id,name');
    }

    public function update(Request $request, Province $province)
    {
        $province->update($this->validated($request, $province));

        return $province;
    }

    public function destroy(Province $province)
    {
        if ($province->cities()->exists() || $province->addresses()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: la provincia tiene ciudades o direcciones asociadas.'], 409);
        }

        $province->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?Province $province = null): array
    {
        $req = $province ? 'sometimes' : 'required';
        $countryId = $province?->country_id ?? $request->country_id;

        $rules = [
            'name' => [
                $req, 'string', 'max:100',
                Rule::unique('provinces', 'name')->where('country_id', $countryId)->ignore($province),
            ],
            'region' => ['nullable', 'string', 'max:30'],
        ];

        // El país solo se define al crear
        if (! $province) {
            $rules['country_id'] = ['required', 'integer', 'exists:countries,id'];
        }

        return $request->validate($rules);
    }
}

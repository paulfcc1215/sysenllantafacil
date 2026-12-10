<?php

    namespace App\Http\Controllers\Api;

    use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
    use App\Http\Controllers\Controller;
    use App\Models\Brand;
    use Illuminate\Http\Request;
    use Illuminate\Routing\Controllers\HasMiddleware;
    use Illuminate\Validation\Rule;

    class BrandController extends Controller implements HasMiddleware
    {
        use ProtectedByPermission;

        protected static function permissionPrefix(): string
        {
            return 'brands';
        }

        public function index(Request $request)
        {
            return Brand::query()
                ->when($request->q, fn ($q, $v) => $q->where('name', 'ilike', "%$v%"))
                ->orderBy('name')
                ->paginate(min($request->integer('per_page', 15), 100));
        }

        public function store(Request $request)
        {
            return response()->json(Brand::create($this->validated($request)), 201);
        }

        public function upFromFile(Request $request)
        {
            $request->validate([
                'file' => ['required', 'file', 'mimes:csv,txt'],
            ]);
            $path = $request->file('file')->getRealPath();
            $data = array_map('str_getcsv', file($path));
            $header = array_shift($data);
            $brands = array_map(fn ($row) => array_combine($header, $row), $data);
            foreach ($brands as $brand) {
                Brand::updateOrCreate(
                    ['name' => $brand['name']],
                    ['country' => $brand['country'] ?? null, 'is_active' => true]
                );
            }
            return response()->json(['message' => 'Marcas importadas correctamente.'], 200);
        }

        public function show(Brand $brand)
        {
            return $brand;
        }

        public function update(Request $request, Brand $brand)
        {
            $brand->update($this->validated($request, $brand));
            return $brand;
        }

        public function destroy(Brand $brand)
        {
            if ($brand->tires()->exists()) {
                return response()->json(['message' => 'No se puede eliminar: la marca tiene neumáticos asociados.'], 409);
            }
            $brand->delete();
            return response()->noContent();
        }

        private function validated(Request $request, ?Brand $brand = null): array
        {
            $req = $brand ? 'sometimes' : 'required';
            return $request->validate([
                'name' => [$req, 'string', 'max:100', Rule::unique('brands', 'name')->ignore($brand)],
                'country' => ['nullable', 'string', 'max:100'],
                'is_active' => ['boolean'],
            ]);
        }
    }
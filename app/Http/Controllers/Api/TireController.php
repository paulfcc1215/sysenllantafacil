<?php

    namespace App\Http\Controllers\Api;

    use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
    use App\Http\Controllers\Controller;
    use App\Models\Tire;
    use Illuminate\Http\Request;
    use Illuminate\Routing\Controllers\HasMiddleware;
    use Illuminate\Validation\Rule;

    class TireController extends Controller implements HasMiddleware
    {
        use ProtectedByPermission;

        protected static function permissionPrefix(): string
        {
            return 'tires';
        }

        public function index(Request $request)
        {
            return Tire::query()->with('brand:id,name')
                ->when($request->width, fn ($q, $v) => $q->where('width', $v))
                ->when($request->aspect_ratio, fn ($q, $v) => $q->where('aspect_ratio', $v))
                ->when($request->rim_diameter, fn ($q, $v) => $q->where('rim_diameter', $v))
                ->when($request->brand_id, fn ($q, $v) => $q->where('brand_id', $v))
                ->when($request->type, fn ($q, $v) => $q->where('type', $v))
                ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
                ->when($request->boolean('low_stock'), fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
                ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                    ->where('sku', 'ilike', "%$v%")
                    ->orWhere('model', 'ilike', "%$v%")))
                ->orderBy('width')->orderBy('aspect_ratio')->orderBy('rim_diameter')
                ->paginate(min($request->integer('per_page', 15), 100));
        }

        public function store(Request $request)
        {
            $tire = Tire::create($this->validated($request));

            return response()->json($tire->load('brand:id,name'), 201);
        }

        public function show(Tire $tire)
        {
            return $tire->load('brand:id,name');
        }

        public function update(Request $request, Tire $tire)
        {
            $tire->update($this->validated($request, $tire));

            return $tire->load('brand:id,name');
        }

        public function destroy(Tire $tire)
        {
            $tire->delete(); // borrado lógico

            return response()->noContent();
        }

        private function validated(Request $request, ?Tire $tire = null): array
        {
            $req = $tire ? 'sometimes' : 'required';

            return $request->validate([
                'brand_id' => [$req, 'integer', 'exists:brands,id'],
                'sku' => [$req, 'string', 'max:40', Rule::unique('tires', 'sku')->ignore($tire)],
                'model' => [$req, 'string', 'max:255'],
                'width' => [$req, 'integer', 'between:100,500'],
                'aspect_ratio' => [$req, 'integer', 'between:20,100'],
                'rim_diameter' => [$req, 'integer', 'between:10,30'],
                'construction' => ['sometimes', 'string', 'max:2'],
                'load_index' => ['nullable', 'string', 'max:5'],
                'speed_rating' => ['nullable', 'string', 'max:3'],
                'type' => ['sometimes', Rule::in(['car', 'suv', 'light_truck', 'truck', 'motorcycle'])],
                'tubeless' => ['boolean'],
                'price' => [$req, 'numeric', 'min:0', 'max:99999999.99'],
                'stock' => ['sometimes', 'integer', 'min:0'],
                'min_stock' => ['sometimes', 'integer', 'min:0'],
                'description' => ['nullable', 'string'],
                'is_active' => ['boolean'],
            ]);
        }
    }
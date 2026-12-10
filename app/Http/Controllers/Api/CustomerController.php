<?php

    namespace App\Http\Controllers\Api;

    use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
    use App\Http\Controllers\Controller;
    use App\Models\Customer;
    use Illuminate\Http\Request;
    use Illuminate\Routing\Controllers\HasMiddleware;
    use Illuminate\Validation\Rule;

    use App\Rules\EcuadorDocument;

    class CustomerController extends Controller implements HasMiddleware
    {
        use ProtectedByPermission;

        protected static function permissionPrefix(): string
        {
            return 'customers';
        }

        public function index(Request $request)
        {
            return Customer::query()
                ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                    ->where('name', 'ilike', "%$v%")
                    ->orWhere('trade_name', 'ilike', "%$v%")
                    ->orWhere('document_number', 'like', "%$v%")
                    ->orWhere('email', 'ilike', "%$v%")))
                ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
                ->orderBy('name')
                ->paginate(min($request->integer('per_page', 15), 100));
        }

        public function store(Request $request)
        {
            return response()->json(Customer::create($this->validated($request)), 201);
        }

        public function show(Customer $customer)
        {
            return $customer;
        }

        public function update(Request $request, Customer $customer)
        {
            $customer->update($this->validated($request, $customer));

            return $customer;
        }

        public function destroy(Customer $customer)
        {
            $customer->delete(); // borrado lógico

            return response()->noContent();
        }

        private function validated(Request $request, ?Customer $customer = null): array
        {
            $req = $customer ? 'sometimes' : 'required';

            return $request->validate([
                'type' => ['sometimes', Rule::in(['person', 'company'])],
                'document_type' => ['sometimes', Rule::in(['cedula', 'ruc', 'passport'])],
                // 'document_number' => [$req, 'string', 'max:20', Rule::unique('customers', 'document_number')->ignore($customer), new EcuadorDocument($customer?->document_type)],
                'document_number' => [$req, 'string', 'max:20', new EcuadorDocument($customer?->document_type), Rule::unique('customers', 'document_number')->ignore($customer)],
                'name' => [$req, 'string', 'max:255'],
                'trade_name' => ['nullable', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
                'address' => ['nullable', 'string', 'max:255'],
                'city' => ['nullable', 'string', 'max:100'],
                'is_active' => ['boolean'],
            ]);
        }
    }
<?php

    namespace App\Http\Controllers\Api;

    use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
    use App\Http\Controllers\Controller;
    use App\Models\User;
    use App\Support\Audit;
    use Illuminate\Http\Request;
    use Illuminate\Routing\Controllers\HasMiddleware;
    use Illuminate\Support\Arr;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Validation\Rule;
    use Illuminate\Validation\Rules\Password;

    class UserController extends Controller implements HasMiddleware
    {
        use ProtectedByPermission;

        protected static function permissionPrefix(): string
        {
            return 'users';
        }

        public function index(Request $request)
        {
            return User::query()->with(['profile', 'roles:id,name'])
                ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                    ->where('name', 'ilike', "%$v%")
                    ->orWhere('email', 'ilike', "%$v%")))
                ->when($request->role, fn ($q, $v) => $q->role($v))
                ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
                ->orderBy('name')
                ->paginate(min($request->integer('per_page', 15), 100))
                ->through(fn (User $u) => [
                    ...$u->only(['id', 'name', 'email', 'is_active']),
                    'profile' => $u->profile,
                    'roles' => $u->roles->pluck('name'),
                ]);
        }

        public function store(Request $request)
        {
            $data = $this->validated($request);
            $this->authorizeRoleAssignment($request, $data);

            $user = DB::transaction(function () use ($data) {
                $user = User::create(Arr::only($data, ['name', 'email', 'password', 'is_active']));

                if (! empty($data['profile'])) {
                    $user->profile()->create($data['profile']);
                }

                $roles = $data['roles'] ?? [];
                $user->syncRoles($roles);
                if ($roles) {
                    Audit::record('roles_changed', $user, ['roles' => []], [
                        'roles' => collect($roles)->sort()->values()->all(),
                    ]);
                }

                return $user;
            });

            return response()->json($this->present($user->fresh()), 201);
        }

        public function show(User $user)
        {
            return $this->present($user);
        }

        public function update(Request $request, User $user)
        {
            $this->guardAdminTarget($request, $user);
            $data = $this->validated($request, $user);
            $this->authorizeRoleAssignment($request, $data);

            // Un administrador no puede quitarse el rol admin a sí mismo (evita quedarse sin acceso)
            if ($request->user()->is($user) && $user->hasRole('admin')
                && array_key_exists('roles', $data) && ! in_array('admin', $data['roles'], true)) {
                return response()->json(['message' => 'No puedes quitarte el rol admin a ti mismo.'], 409);
            }

            if (array_key_exists('is_active', $data) && ! $data['is_active'] && $request->user()->is($user)) {
                return response()->json(['message' => 'No puedes desactivar tu propia cuenta.'], 409);
            }

            DB::transaction(function () use ($data, $user) {
                $user->update(Arr::only($data, ['name', 'email', 'password', 'is_active']));
                if (! empty($data['profile'])) {
                    $user->profile()->updateOrCreate([], $data['profile']);
                }
                if (array_key_exists('roles', $data)) {
                    $before = $user->getRoleNames()->sort()->values()->all();
                    $user->syncRoles($data['roles']);
                    $after = collect($data['roles'])->sort()->values()->all();
                    if ($before !== $after) {
                        Audit::record('roles_changed', $user, ['roles' => $before], ['roles' => $after]);
                    }
                }
            });

            // Si se desactiva o cambia la clave, se cierran todas sus sesiones
            if (isset($data['password']) || (array_key_exists('is_active', $data) && ! $data['is_active'])) {
                $this->revokeTokens($user);
            }

            return $this->present($user->fresh());
        }

        public function destroy(Request $request, User $user)
        {
            $this->guardAdminTarget($request, $user);

            if ($request->user()->is($user)) {
                return response()->json(['message' => 'No puedes desactivar tu propia cuenta.'], 409);
            }

            $user->update(['is_active' => false]);
            $this->revokeTokens($user);

            return response()->noContent();
        }

        private function guardAdminTarget(Request $request, User $user): void
        {
            if ($user->hasRole('admin') && ! $request->user()->hasRole('admin')) {
                abort(403, 'Solo un administrador puede modificar a otro administrador.');
            }
        }

        private function validated(Request $request, ?User $user = null): array
        {
            $req = $user ? 'sometimes' : 'required';

            return $request->validate([
                'name' => [$req, 'string', 'max:255'],
                'email' => [$req, 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
                'password' => [$req, Password::min(8)->letters()->numbers()],
                'is_active' => ['boolean'],
                'roles' => ['array'],
                'roles.*' => [Rule::exists('roles', 'name')->where('guard_name', 'api')],
                'profile' => ['nullable', 'array'],
                'profile.document_number' => ['nullable', 'string', 'max:20'],
                'profile.phone' => ['nullable', 'string', 'max:20'],
                'profile.address' => ['nullable', 'string', 'max:255'],
                'profile.position' => ['nullable', 'string', 'max:100'],
            ]);
        }

        private function authorizeRoleAssignment(Request $request, array $data): void
        {
            if (in_array('admin', $data['roles'] ?? [], true) && ! $request->user()->hasRole('admin')) {
                abort(403, 'Solo un administrador puede asignar el rol admin.');
            }
        }

        private function revokeTokens(User $user): void
        {
            $user->tokens()->get()->each->revoke();
        }

        private function present(User $user): array
        {
            $user->loadMissing('profile');

            return [
                ...$user->only(['id', 'name', 'email', 'is_active']),
                'profile' => $user->profile,
                'roles' => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
            ];
        }
    }
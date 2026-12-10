<?php

    namespace App\Http\Controllers\Api;

    use App\Http\Controllers\Api\Concerns\ProtectedByPermission;
    use App\Http\Controllers\Controller;
    use App\Support\Audit;
    use Illuminate\Http\Request;
    use Illuminate\Routing\Controllers\HasMiddleware;
    use Illuminate\Validation\Rule;
    use Spatie\Permission\Models\Role;

    class RoleController extends Controller implements HasMiddleware
    {
        use ProtectedByPermission;

        protected static function permissionPrefix(): string
        {
            return 'roles';
        }

        public function index()
        {
            return Role::where('guard_name', 'api')
                ->withCount('users')->with('permissions:id,name')
                ->orderBy('name')->get()
                ->map(fn (Role $r) => $this->present($r));
        }

        public function store(Request $request)
        {
            $data = $this->validated($request);

            $role = Role::create(['name' => $data['name'], 'guard_name' => 'api']);
            $role->syncPermissions($data['permissions'] ?? []);

            Audit::record('created', $role, [], [
                'name' => $role->name,
                'permissions' => $this->permissionNames($role),
            ], $role->name);

            return response()->json($this->present($role->loadCount('users')), 201);
        }

        public function show(Role $role)
        {
            return $this->present($role->loadCount('users'));
        }

        public function update(Request $request, Role $role)
        {
            if ($role->name === 'admin') {
                return response()->json(['message' => 'El rol admin no se puede modificar.'], 403);
            }

            $data = $this->validated($request, $role);

            $oldName = $role->name;
            $before = $this->permissionNames($role);

            if (isset($data['name'])) {
                $role->update(['name' => $data['name']]);
            }

            if (array_key_exists('permissions', $data)) {
                $role->syncPermissions($data['permissions']);
            }

            $after = $this->permissionNames($role);
            $old = $new = [];

            if ($oldName !== $role->name) {
                $old['name'] = $oldName;
                $new['name'] = $role->name;
            }

            // En vez de dos listas largas, se guardan solo los permisos quitados y agregados
            $added = array_values(array_diff($after, $before));
            $removed = array_values(array_diff($before, $after));

            if ($removed) {
                $old['permissions_removed'] = $removed;
            }

            if ($added) {
                $new['permissions_added'] = $added;
            }

            if ($old || $new) {
                Audit::record('updated', $role, $old, $new, $role->name);
            }

            return $this->present($role->loadCount('users'));
        }

        public function destroy(Role $role)
        {
            if ($role->name === 'admin') {
                return response()->json(['message' => 'El rol admin no se puede eliminar.'], 403);
            }

            if ($role->users()->exists()) {
                return response()->json(['message' => 'No se puede eliminar: el rol tiene usuarios asignados.'], 409);
            }

            $snapshot = ['name' => $role->name, 'permissions' => $this->permissionNames($role)];
            $label = $role->name;

            $role->delete();

            Audit::record('deleted', $role, $snapshot, [], $label);

            return response()->noContent();
        }

        private function validated(Request $request, ?Role $role = null): array
        {
            return $request->validate([
                'name' => [
                    $role ? 'sometimes' : 'required', 'string', 'max:50',
                    Rule::unique('roles', 'name')->where('guard_name', 'api')->ignore($role),
                ],
                'permissions' => ['array'],
                'permissions.*' => [Rule::exists('permissions', 'name')->where('guard_name', 'api')],
            ]);
        }

        private function present(Role $role): array
        {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'users_count' => $role->users_count ?? null,
                'permissions' => $role->permissions->pluck('name'),
            ];
        }

        private function permissionNames(Role $role): array
        {
            return $role->permissions()->pluck('name')->sort()->values()->all();
        }
        
    }
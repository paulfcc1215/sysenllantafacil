<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['users', 'roles', 'customers', 'brands', 'tires', 'locations', 'countries', 'provinces', 'cities'] as $resource) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                Permission::findOrCreate("$resource.$action", 'api');
                Permission::findOrCreate('audit.view', 'api');
            }
        }

        Role::findOrCreate('admin', 'api')
            ->syncPermissions(Permission::where('guard_name', 'api')->get());

        Role::findOrCreate('seller', 'api')->syncPermissions([
            'customers.view',
            'customers.create',
            'customers.update',
            'tires.view',
            'brands.view',
            'locations.view',
            'locations.create',
            'locations.update',
            'countries.view',
            'provinces.view',
            'cities.view',
        ]);

        Role::findOrCreate('inventory', 'api')->syncPermissions([
            'tires.view',
            'tires.create',
            'tires.update',
            'brands.view',
            'brands.create',
            'brands.update',
        ]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@enllantafacil.com'],
            ['name' => 'Administrador', 'password' => 'Maldini1985.$', 'is_active' => true]
        );
        $admin->syncRoles('admin');
    }
}

<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\Province;
use Illuminate\Database\Seeder;

/**
 * Ecuador con sus 24 provincias (y región) y la capital de cada una.
 * Es idempotente: se puede ejecutar varias veces.
 */
class GeographySeeder extends Seeder
{
    public function run(): void
    {
        // Sin eventos: el catálogo inicial no debe llenar el registro de auditoría
        Country::withoutEvents(fn () => Province::withoutEvents(fn () => City::withoutEvents(function () {
            $ecuador = Country::updateOrCreate(['iso_code' => 'EC'], ['name' => 'Ecuador']);

            // [provincia, región, capital]
            $provinces = [
                ['Azuay', 'Sierra', 'Cuenca'],
                ['Bolívar', 'Sierra', 'Guaranda'],
                ['Cañar', 'Sierra', 'Azogues'],
                ['Carchi', 'Sierra', 'Tulcán'],
                ['Chimborazo', 'Sierra', 'Riobamba'],
                ['Cotopaxi', 'Sierra', 'Latacunga'],
                ['Imbabura', 'Sierra', 'Ibarra'],
                ['Loja', 'Sierra', 'Loja'],
                ['Pichincha', 'Sierra', 'Quito'],
                ['Tungurahua', 'Sierra', 'Ambato'],
                ['El Oro', 'Costa', 'Machala'],
                ['Esmeraldas', 'Costa', 'Esmeraldas'],
                ['Guayas', 'Costa', 'Guayaquil'],
                ['Los Ríos', 'Costa', 'Babahoyo'],
                ['Manabí', 'Costa', 'Portoviejo'],
                ['Santa Elena', 'Costa', 'Santa Elena'],
                ['Santo Domingo de los Tsáchilas', 'Costa', 'Santo Domingo'],
                ['Morona Santiago', 'Oriente', 'Macas'],
                ['Napo', 'Oriente', 'Tena'],
                ['Orellana', 'Oriente', 'Francisco de Orellana'],
                ['Pastaza', 'Oriente', 'Puyo'],
                ['Sucumbíos', 'Oriente', 'Nueva Loja'],
                ['Zamora Chinchipe', 'Oriente', 'Zamora'],
                ['Galápagos', 'Insular', 'Puerto Baquerizo Moreno'],
            ];

            foreach ($provinces as [$name, $region, $capital]) {
                $province = Province::updateOrCreate(
                    ['country_id' => $ecuador->id, 'name' => $name],
                    ['region' => $region]
                );

                City::firstOrCreate(['province_id' => $province->id, 'name' => $capital]);
            }
        })));
    }
}

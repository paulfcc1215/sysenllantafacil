<?php

namespace Database\Seeders;

use App\Models\Ciudad;
use App\Models\Pais;
use App\Models\Provincia;
use Illuminate\Database\Seeder;

/**
 * Ecuador con sus 24 provincias (y región) y la capital de cada una.
 * El resto de ciudades/cantones se agregan desde el API de ciudades.
 * Es idempotente: se puede ejecutar varias veces.
 */
class UbicacionesSeeder extends Seeder
{
    public function run(): void
    {
        $ecuador = Pais::updateOrCreate(['codigo_iso' => 'EC'], ['nombre' => 'Ecuador']);

        // [provincia, región, capital]
        $provincias = [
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

        foreach ($provincias as [$nombre, $region, $capital]) {
            $provincia = Provincia::updateOrCreate(
                ['pais_id' => $ecuador->id, 'nombre' => $nombre],
                ['region' => $region]
            );

            Ciudad::firstOrCreate(['provincia_id' => $provincia->id, 'nombre' => $capital]);
        }
    }
}

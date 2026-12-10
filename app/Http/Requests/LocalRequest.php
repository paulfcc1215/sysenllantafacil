<?php

namespace App\Http\Requests;

use App\Enums\DiaSemana;
use App\Enums\TipoContacto;
use App\Models\Ciudad;
use App\Models\Provincia;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // La autorización se resuelve con el middleware auth:api / privilegios.
    }

    public function rules(): array
    {
        $crear = $this->isMethod('POST');
        $req = $crear ? 'required' : 'sometimes';

        $reglas = [
            'nombre' => [$req, 'string', 'max:150'],
            'activo' => ['sometimes', 'boolean'],
            'es_principal' => ['sometimes', 'boolean'],

            'contactos' => ['sometimes', 'array'],
            'contactos.*.tipo' => ['required', Rule::enum(TipoContacto::class)],
            'contactos.*.valor' => ['required', 'string', 'max:150'],
            'contactos.*.responsable' => ['nullable', 'string', 'max:150'],

            'direcciones' => ['sometimes', 'array'],
            'direcciones.*.pais_id' => ['required', 'integer', 'exists:paises,id'],
            'direcciones.*.provincia_id' => ['required', 'integer', 'exists:provincias,id'],
            'direcciones.*.ciudad_id' => ['required', 'integer', 'exists:ciudades,id'],
            'direcciones.*.sector' => ['nullable', 'string', 'max:150'],
            'direcciones.*.calle_principal' => ['required', 'string', 'max:150'],
            'direcciones.*.numero' => ['nullable', 'string', 'max:20'],
            'direcciones.*.calle_secundaria' => ['nullable', 'string', 'max:150'],

            'horarios' => ['sometimes', 'array'],
            'horarios.*.dia' => ['required', Rule::enum(DiaSemana::class)],
            'horarios.*.hora_apertura' => ['required', 'date_format:H:i'],
            'horarios.*.hora_cierre' => ['required', 'date_format:H:i'],

            // Catálogo opcional: ids de los productos que provee el local.
            'productos' => ['sometimes', 'array'],
            'productos.*' => ['integer', 'distinct', 'exists:'.config('locales.producto_tabla').',id'],
        ];

        // El propietario solo se define al crear; en la actualización se ignora.
        if ($crear) {
            // Ambos NULL (o ausentes) = local de la empresa propia.
            $reglas['propietario_tipo'] = ['nullable', 'required_with:propietario_id', Rule::in(array_keys(Relation::morphMap()))];
            $reglas['propietario_id'] = ['nullable', 'required_with:propietario_tipo', 'integer', 'min:1'];
        }

        return $reglas;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            if ($this->isMethod('POST')) {
                $this->validarPropietario($v);
            }
            $this->validarUbicaciones($v);
            $this->validarContactos($v);
            $this->validarHorarios($v);
        });
    }

    private function validarPropietario(Validator $v): void
    {
        $tipo = $this->input('propietario_tipo');
        $id = $this->input('propietario_id');

        if ($tipo === null || $id === null) {
            return;
        }

        $modelo = Relation::getMorphedModel($tipo);

        if (! $modelo || ! $modelo::query()->whereKey($id)->exists()) {
            $v->errors()->add('propietario_id', 'El propietario indicado no existe.');
        }
    }

    /** La provincia debe pertenecer al país y la ciudad a la provincia. */
    private function validarUbicaciones(Validator $v): void
    {
        foreach ($this->input('direcciones', []) as $i => $d) {
            $provinciaOk = Provincia::query()
                ->whereKey($d['provincia_id'])
                ->where('pais_id', $d['pais_id'])
                ->exists();

            if (! $provinciaOk) {
                $v->errors()->add("direcciones.$i.provincia_id", 'La provincia no pertenece al país indicado.');
                continue;
            }

            $ciudadOk = Ciudad::query()
                ->whereKey($d['ciudad_id'])
                ->where('provincia_id', $d['provincia_id'])
                ->exists();

            if (! $ciudadOk) {
                $v->errors()->add("direcciones.$i.ciudad_id", 'La ciudad no pertenece a la provincia indicada.');
            }
        }
    }

    private function validarContactos(Validator $v): void
    {
        foreach ($this->input('contactos', []) as $i => $contacto) {
            $tipo = TipoContacto::tryFrom($contacto['tipo'] ?? '');
            $valor = trim((string) ($contacto['valor'] ?? ''));

            if ($tipo === TipoContacto::Correo && ! filter_var($valor, FILTER_VALIDATE_EMAIL)) {
                $v->errors()->add("contactos.$i.valor", 'El correo electrónico no es válido.');
            }

            if (in_array($tipo, [TipoContacto::Telefono, TipoContacto::Whatsapp], true)
                && ! preg_match('/^\+?[0-9\s\-()]{7,20}$/', $valor)) {
                $v->errors()->add("contactos.$i.valor", 'El número de teléfono no es válido.');
            }
        }
    }

    private function validarHorarios(Validator $v): void
    {
        $porDia = [];

        foreach ($this->input('horarios', []) as $i => $h) {
            if ($h['hora_cierre'] <= $h['hora_apertura']) {
                $v->errors()->add("horarios.$i.hora_cierre", 'La hora de cierre debe ser posterior a la de apertura.');
                continue;
            }

            // Se permiten varios tramos por día (ej. cierre al almuerzo), pero sin traslapes.
            foreach ($porDia[$h['dia']] ?? [] as [$ini, $fin]) {
                if ($h['hora_apertura'] < $fin && $h['hora_cierre'] > $ini) {
                    $v->errors()->add("horarios.$i.hora_apertura", 'El tramo se traslapa con otro del mismo día.');
                    break;
                }
            }

            $porDia[$h['dia']][] = [$h['hora_apertura'], $h['hora_cierre']];
        }
    }
}

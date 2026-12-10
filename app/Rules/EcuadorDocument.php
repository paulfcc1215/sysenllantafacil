<?php

    namespace App\Rules;

    use Closure;
    use Illuminate\Contracts\Validation\DataAwareRule;
    use Illuminate\Contracts\Validation\ValidationRule;

    class EcuadorDocument implements ValidationRule, DataAwareRule
    {
        private array $data = [];

        // $currentType: tipo guardado del cliente, para cuando un PATCH no envía document_type
        public function __construct(private ?string $currentType = null) {}

        public function setData(array $data): static
        {
            $this->data = $data;

            return $this;
        }

        public function validate(string $attribute, mixed $value, Closure $fail): void
        {
            $type = $this->data['document_type'] ?? $this->currentType ?? 'cedula';
            $value = (string) $value;

            $ok = match ($type) {
                'cedula' => self::cedula($value),
                'ruc' => self::ruc($value),
                default => (bool) preg_match('/^[A-Za-z0-9]{5,20}$/', $value),
            };

            if (! $ok) {
                $fail(match ($type) {
                    'cedula' => 'La cédula no es válida.',
                    'ruc' => 'El RUC no es válido.',
                    default => 'El número de pasaporte no es válido.',
                });
            }
        }

        public static function cedula(string $v): bool
        {
            if (! preg_match('/^\d{10}$/', $v) || ! self::validProvince($v) || (int) $v[2] > 5) {
                return false;
            }

            $sum = 0;
            for ($i = 0; $i < 9; $i++) {
                $n = (int) $v[$i] * ($i % 2 === 0 ? 2 : 1);
                $sum += $n > 9 ? $n - 9 : $n;
            }

            return (10 - $sum % 10) % 10 === (int) $v[9];
        }

        public static function ruc(string $v): bool
        {
            if (! preg_match('/^\d{13}$/', $v) || ! self::validProvince($v)) {
                return false;
            }

            $third = (int) $v[2];

            if ($third <= 5) { // persona natural: cédula + establecimiento
                return self::cedula(substr($v, 0, 10)) && (int) substr($v, 10, 3) >= 1;
            }

            if ($third === 9) { // sociedad privada
                return self::mod11($v, [4, 3, 2, 7, 6, 5, 4, 3, 2], 9) && (int) substr($v, 10, 3) >= 1;
            }

            if ($third === 6) { // entidad pública
                return self::mod11($v, [3, 2, 7, 6, 5, 4, 3, 2], 8) && (int) substr($v, 9, 4) >= 1;
            }

            return false;
        }

        private static function validProvince(string $v): bool
        {
            $p = (int) substr($v, 0, 2);

            return ($p >= 1 && $p <= 24) || $p === 30;
        }

        private static function mod11(string $v, array $coef, int $checkPos): bool
        {
            $sum = 0;
            foreach ($coef as $i => $c) {
                $sum += (int) $v[$i] * $c;
            }

            $r = $sum % 11;
            $check = $r === 0 ? 0 : 11 - $r;

            return $check === (int) $v[$checkPos];
        }
    }
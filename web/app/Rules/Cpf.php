<?php

namespace App\Rules;

use App\Support\Texto;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * CPF válido: 11 dígitos, não todos iguais e com os dois dígitos verificadores corretos.
 * Aceita com ou sem máscara (123.456.789-09 ou 12345678909).
 */
class Cpf implements ValidationRule
{
    public static function valido(?string $valor): bool
    {
        $cpf = Texto::digitos($valor);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        // Cada dígito verificador é a soma dos dígitos anteriores multiplicados por pesos decrescentes.
        foreach ([9, 10] as $posicao) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $cpf[$i] * ($posicao + 1 - $i);
            }

            $digito = ($soma * 10) % 11 % 10;

            if ((int) $cpf[$posicao] !== $digito) {
                return false;
            }
        }

        return true;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::valido((string) $value)) {
            $fail('Informe um CPF válido.');
        }
    }
}

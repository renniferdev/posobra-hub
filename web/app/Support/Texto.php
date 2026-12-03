<?php

namespace App\Support;

/** Pequenos formatadores de texto usados nos cadastros (CPF e telefone ficam no banco só com dígitos). */
class Texto
{
    public static function digitos(?string $valor): string
    {
        return preg_replace('/\D/', '', (string) $valor);
    }

    /** 12345678909 -> 123.456.789-09 (se não tiver 11 dígitos, devolve como veio). */
    public static function cpf(?string $valor): string
    {
        $d = self::digitos($valor);

        return strlen($d) === 11 ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $d) : (string) $valor;
    }

    /** 31912345678 -> (31) 91234-5678; 3133334444 -> (31) 3333-4444. */
    public static function telefone(?string $valor): string
    {
        $d = self::digitos($valor);

        return match (strlen($d)) {
            11 => preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $d),
            10 => preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $d),
            default => (string) $valor,
        };
    }
}

<?php

namespace App\Support;

use Closure;

/** Regras de senha do sistema: mínimo de 8 caracteres, com letras e números, e confirmação. */
class RegrasDeSenha
{
    public static function regras(): array
    {
        return [
            'required',
            'confirmed',
            // Regra própria (em vez de Password::min()) para as mensagens saírem em português.
            function (string $atributo, mixed $valor, Closure $falhar) {
                if (mb_strlen((string) $valor) < 8) {
                    $falhar('A senha precisa ter pelo menos 8 caracteres.');
                } elseif (! preg_match('/\pL/u', $valor)) {
                    $falhar('A senha precisa ter pelo menos uma letra.');
                } elseif (! preg_match('/\pN/u', $valor)) {
                    $falhar('A senha precisa ter pelo menos um número.');
                }
            },
        ];
    }

    /** Mensagens em português para um campo de senha (ex.: "senha" ou "nova_senha"). */
    public static function mensagens(string $campo): array
    {
        return [
            "{$campo}.required" => 'Informe a senha.',
            "{$campo}.confirmed" => 'A confirmação não é igual à senha.',
        ];
    }
}

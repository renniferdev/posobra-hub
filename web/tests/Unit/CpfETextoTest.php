<?php

use App\Rules\Cpf;
use App\Support\Texto;

it('valida CPF pelos dígitos verificadores', function (string $cpf, bool $esperado) {
    expect(Cpf::valido($cpf))->toBe($esperado);
})->with([
    'válido sem máscara' => ['52998224725', true],
    'válido com máscara' => ['529.982.247-25', true],
    'outro válido' => ['11144477735', true],
    'dígito verificador errado' => ['52998224726', false],
    'todos iguais' => ['11111111111', false],
    'curto demais' => ['5299822472', false],
    'longo demais' => ['529982247250', false],
    'letras' => ['abcdefghijk', false],
    'vazio' => ['', false],
]);

it('formata CPF e telefone só para exibição', function () {
    expect(Texto::cpf('52998224725'))->toBe('529.982.247-25')
        ->and(Texto::telefone('31912345678'))->toBe('(31) 91234-5678')
        ->and(Texto::telefone('3133334444'))->toBe('(31) 3333-4444')
        ->and(Texto::digitos('(31) 91234-5678'))->toBe('31912345678');
});

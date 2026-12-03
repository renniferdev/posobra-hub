<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Nome do banco usado SÓ pelos testes. O RefreshDatabase apaga e recria as tabelas dele a cada teste. */
    private const BANCO_DE_TESTE = 'posobra_hub_teste';

    /**
     * Roda antes de cada teste, logo depois de a aplicação subir e ANTES de o RefreshDatabase mexer no banco.
     *
     * Por que isto existe: as variáveis de ambiente do Docker (DB_DATABASE=posobra_hub) têm prioridade sobre
     * o phpunit.xml, e os testes acabaram apagando o banco de desenvolvimento. Então o banco de teste é
     * imposto aqui, por código, e qualquer outro nome faz o teste parar antes de tocar em dados.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        config(['database.connections.'.config('database.default').'.database' => self::BANCO_DE_TESTE]);
        DB::purge(); // descarta conexões abertas para que a próxima já use o banco de teste

        $banco = config('database.connections.'.config('database.default').'.database');

        if ($banco !== self::BANCO_DE_TESTE) {
            throw new RuntimeException("Os testes só podem rodar no banco '".self::BANCO_DE_TESTE."', mas o banco atual é '{$banco}'.");
        }
    }
}

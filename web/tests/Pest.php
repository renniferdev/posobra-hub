<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuração do Pest
|--------------------------------------------------------------------------
| Todos os testes da pasta Feature usam o TestCase do Laravel (que sobe a aplicação)
| e o RefreshDatabase (que recria as tabelas do banco de TESTE antes de cada teste,
| para um teste nunca depender dos dados de outro).
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

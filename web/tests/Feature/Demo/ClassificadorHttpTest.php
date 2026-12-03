<?php

use App\Enums\PrioridadeChamado;
use App\Services\Classificacao\ClassificadorDeChamados;
use App\Services\Classificacao\ClassificadorHttp;
use App\Services\Classificacao\ClassificadorPorPalavrasChave;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->classificador = new ClassificadorHttp(new ClassificadorPorPalavrasChave, 'http://python.teste', 1);
});

it('usa a resposta do serviço Python quando ele está no ar', function () {
    Http::fake(['python.teste/classificar' => Http::response(['categoria' => 'Pintura', 'prioridade' => 'baixa', 'palavras' => ['tinta']])]);

    $r = $this->classificador->classificar('qualquer texto');

    expect($r->categoria)->toBe('Pintura')->and($r->prioridade)->toBe(PrioridadeChamado::Baixa)->and($r->palavras)->toBe(['tinta']);
    Http::assertSent(fn ($req) => $req->url() === 'http://python.teste/classificar' && $req['descricao'] === 'qualquer texto');
});

it('cai no classificador PHP quando o serviço está fora ou dormindo', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    $r = $this->classificador->classificar('Infiltração na parede');

    expect($r->categoria)->toBe('Impermeabilização')->and($r->prioridade)->toBe(PrioridadeChamado::Urgente);
});

it('cai no classificador PHP quando o serviço responde erro ou lixo', function (mixed $resposta) {
    Http::fake(['*' => $resposta]);

    $r = $this->classificador->classificar('Vazamento na torneira');

    expect($r->categoria)->toBe('Hidráulica')->and($r->prioridade)->toBe(PrioridadeChamado::Urgente);
})->with([
    'erro 500' => fn () => Http::response('erro', 500),
    'prioridade inválida' => fn () => Http::response(['categoria' => 'Pintura', 'prioridade' => 'explosiva', 'palavras' => []]),
    'sem palavras' => fn () => Http::response(['categoria' => 'Pintura', 'prioridade' => 'baixa']),
]);

it('o container escolhe o classificador conforme CLASSIFICADOR', function () {
    config(['services.classificador.driver' => 'palavras']);
    expect(app(ClassificadorDeChamados::class))->toBeInstanceOf(ClassificadorPorPalavrasChave::class);

    config(['services.classificador.driver' => 'python']);
    expect(app(ClassificadorDeChamados::class))->toBeInstanceOf(ClassificadorHttp::class);
});

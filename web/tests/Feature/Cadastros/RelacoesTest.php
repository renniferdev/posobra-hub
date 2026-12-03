<?php

use App\Models\Cliente;
use App\Models\Empreendimento;
use App\Models\Equipe;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\QueryException;

it('liga a unidade ao empreendimento e ao cliente', function () {
    $empreendimento = Empreendimento::factory()->create();
    $cliente = Cliente::factory()->create();

    $unidade = Unidade::factory()->create([
        'empreendimento_id' => $empreendimento->id,
        'cliente_id' => $cliente->id,
    ]);

    expect($unidade->empreendimento->is($empreendimento))->toBeTrue()
        ->and($unidade->cliente->is($cliente))->toBeTrue();
});

it('lista as unidades de um empreendimento e de um cliente', function () {
    $empreendimento = Empreendimento::factory()->create();
    $cliente = Cliente::factory()->create();

    // Números fixos: o sorteio da factory podia repetir bloco + número e violar o índice único.
    Unidade::factory()->count(3)->sequence(['numero' => '101'], ['numero' => '102'], ['numero' => '103'])->create([
        'empreendimento_id' => $empreendimento->id,
        'cliente_id' => $cliente->id,
        'bloco' => 'A',
    ]);

    expect($empreendimento->unidades)->toHaveCount(3)
        ->and($cliente->unidades)->toHaveCount(3);
});

it('aceita unidade sem dono', function () {
    $unidade = Unidade::factory()->create(['cliente_id' => null]);

    expect($unidade->cliente)->toBeNull();
});

it('deixa a unidade sem dono quando o cliente é apagado', function () {
    $cliente = Cliente::factory()->create();
    $unidade = Unidade::factory()->create(['cliente_id' => $cliente->id]);

    $cliente->delete();

    expect($unidade->fresh()->cliente_id)->toBeNull();
});

it('não deixa apagar um empreendimento que ainda tem unidades', function () {
    $unidade = Unidade::factory()->create();

    $unidade->empreendimento->delete();
})->throws(QueryException::class);

it('não aceita duas unidades iguais no mesmo empreendimento', function () {
    $empreendimento = Empreendimento::factory()->create();
    $dados = ['empreendimento_id' => $empreendimento->id, 'bloco' => 'A', 'numero' => '101'];

    Unidade::factory()->create($dados);
    Unidade::factory()->create($dados);
})->throws(QueryException::class);

it('liga o técnico à sua equipe', function () {
    $equipe = Equipe::factory()->create();
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $equipe->id]);

    expect($tecnico->equipe->is($equipe))->toBeTrue()
        ->and($equipe->usuarios)->toHaveCount(1);
});

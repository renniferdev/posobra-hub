<?php

use App\Models\Cliente;
use App\Models\Empreendimento;
use App\Models\Unidade;
use App\Models\User;

beforeEach(function () {
    $this->gestor = User::factory()->gestor()->create();
    $this->atendente = User::factory()->atendente()->create();
    $this->tecnico = User::factory()->tecnico()->create();

    $this->cliente = Cliente::factory()->create();
    $this->empreendimento = Empreendimento::factory()->create();
});

// Quem acessa cada tela --------------------------------------------------------------------------------

it('o técnico recebe 403 em todas as telas de cadastro', function (string $rota) {
    $url = route($rota, ['cliente' => $this->cliente, 'empreendimento' => $this->empreendimento]);

    $this->actingAs($this->tecnico)->get($url)->assertForbidden();
})->with([
    'clientes.index', 'clientes.create', 'clientes.edit',
    'empreendimentos.index', 'empreendimentos.create', 'empreendimentos.show', 'empreendimentos.edit',
]);

it('gestor e atendente acessam as telas de clientes (listar, criar e editar)', function (string $perfil, string $rota) {
    $this->actingAs($this->{$perfil})->get(route($rota, ['cliente' => $this->cliente]))->assertOk();
})->with(['gestor', 'atendente'])->with(['clientes.index', 'clientes.create', 'clientes.edit']);

it('gestor e atendente listam e veem o detalhe do empreendimento', function (string $perfil) {
    $this->actingAs($this->{$perfil})->get(route('empreendimentos.index'))->assertOk();
    $this->actingAs($this->{$perfil})->get(route('empreendimentos.show', $this->empreendimento))->assertOk();
})->with(['gestor', 'atendente']);

it('só o gestor abre os formulários de empreendimento', function () {
    $this->actingAs($this->gestor)->get(route('empreendimentos.create'))->assertOk();
    $this->actingAs($this->gestor)->get(route('empreendimentos.edit', $this->empreendimento))->assertOk();

    $this->actingAs($this->atendente)->get(route('empreendimentos.create'))->assertForbidden();
    $this->actingAs($this->atendente)->get(route('empreendimentos.edit', $this->empreendimento))->assertForbidden();
});

it('visitantes vão para o login', function () {
    $this->get(route('clientes.create'))->assertRedirect('/login');
    $this->get(route('empreendimentos.create'))->assertRedirect('/login');
});

// Os botões só aparecem para quem pode --------------------------------------------------------------------

it('mostra os botões de criar, editar e desativar conforme o perfil', function () {
    $unidade = Unidade::factory()->create(['empreendimento_id' => $this->empreendimento->id]);

    // Empreendimentos e unidades: só o gestor.
    $this->actingAs($this->gestor)->get(route('empreendimentos.index'))
        ->assertSee('Novo empreendimento')->assertSee('Desativar');
    $this->actingAs($this->gestor)->get(route('empreendimentos.show', $this->empreendimento))
        ->assertSee('Nova unidade')->assertSee('Editar empreendimento');

    $this->actingAs($this->atendente)->get(route('empreendimentos.index'))
        ->assertDontSee('Novo empreendimento')->assertDontSee('Desativar')->assertDontSee('>Editar<', false);
    $this->actingAs($this->atendente)->get(route('empreendimentos.show', $this->empreendimento))
        ->assertDontSee('Nova unidade')->assertDontSee('Editar empreendimento')
        ->assertSee('Bloco '.$unidade->bloco);

    // Clientes: gestor e atendente criam e editam; só o gestor desativa.
    $this->actingAs($this->atendente)->get(route('clientes.index'))
        ->assertSee('Novo cliente')->assertSee('Editar')->assertDontSee('Desativar');
    $this->actingAs($this->gestor)->get(route('clientes.index'))
        ->assertSee('Novo cliente')->assertSee('Editar')->assertSee('Desativar');
});

// Regras da Policy, sem passar pelas telas --------------------------------------------------------------------

it('as Policies aplicam a matriz de permissões', function () {
    $unidade = Unidade::factory()->create();

    // Clientes
    expect($this->gestor->can('create', Cliente::class))->toBeTrue()
        ->and($this->atendente->can('create', Cliente::class))->toBeTrue()
        ->and($this->atendente->can('update', $this->cliente))->toBeTrue()
        ->and($this->gestor->can('desativar', $this->cliente))->toBeTrue()
        ->and($this->atendente->can('desativar', $this->cliente))->toBeFalse()
        ->and($this->tecnico->can('viewAny', Cliente::class))->toBeFalse()
        ->and($this->tecnico->can('create', Cliente::class))->toBeFalse();

    // Empreendimentos e unidades
    foreach ([[Empreendimento::class, $this->empreendimento], [Unidade::class, $unidade]] as [$classe, $registro]) {
        expect($this->gestor->can('create', $classe))->toBeTrue()
            ->and($this->gestor->can('update', $registro))->toBeTrue()
            ->and($this->gestor->can('desativar', $registro))->toBeTrue()
            ->and($this->atendente->can('viewAny', $classe))->toBeTrue()
            ->and($this->atendente->can('view', $registro))->toBeTrue()
            ->and($this->atendente->can('create', $classe))->toBeFalse()
            ->and($this->atendente->can('update', $registro))->toBeFalse()
            ->and($this->atendente->can('desativar', $registro))->toBeFalse()
            ->and($this->tecnico->can('viewAny', $classe))->toBeFalse();
    }
});

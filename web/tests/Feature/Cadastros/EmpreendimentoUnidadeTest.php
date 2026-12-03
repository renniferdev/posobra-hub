<?php

use App\Livewire\Empreendimentos\Form;
use App\Livewire\Empreendimentos\Show;
use App\Models\Cliente;
use App\Models\Empreendimento;
use App\Models\Unidade;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->gestor = User::factory()->gestor()->create();
    $this->atendente = User::factory()->atendente()->create();
    $this->empreendimento = Empreendimento::factory()->create();
});

// Empreendimento -----------------------------------------------------------------------------------------------

it('o gestor cadastra um empreendimento e vai para o detalhe', function () {
    Livewire::actingAs($this->gestor)->test(Form::class)
        ->set('nome', 'Residencial Aurora')->set('cidade', 'Belo Horizonte')->set('uf', 'mg')->set('data_entrega', '2025-06-30')
        ->call('salvar')
        ->assertHasNoErrors();

    $novo = Empreendimento::firstWhere('nome', 'Residencial Aurora');

    expect($novo->uf)->toBe('MG')->and($novo->ativo)->toBeTrue()->and($novo->data_entrega->toDateString())->toBe('2025-06-30');
});

it('o gestor edita um empreendimento', function () {
    Livewire::actingAs($this->gestor)->test(Form::class, ['empreendimento' => $this->empreendimento])
        ->set('nome', 'Nome Atualizado')
        ->call('salvar')
        ->assertHasNoErrors();

    expect($this->empreendimento->fresh()->nome)->toBe('Nome Atualizado');
});

it('rejeita UF inválida e campos vazios', function () {
    Livewire::actingAs($this->gestor)->test(Form::class)
        ->set('nome', 'Residencial Aurora')->set('cidade', 'Cidade')->set('uf', 'XX')->set('data_entrega', '2025-06-30')
        ->call('salvar')
        ->assertHasErrors('uf')
        ->assertSee('Escolha uma UF válida.');

    Livewire::actingAs($this->gestor)->test(Form::class)->call('salvar')->assertHasErrors(['nome', 'cidade', 'uf', 'data_entrega']);
});

it('o atendente não cria nem edita empreendimento (403)', function () {
    Livewire::actingAs($this->atendente)->test(Form::class)->assertForbidden();
    Livewire::actingAs($this->atendente)->test(Form::class, ['empreendimento' => $this->empreendimento])->assertForbidden();
});

// Unidades -----------------------------------------------------------------------------------------------------

it('o gestor cadastra unidade e associa o cliente dono', function () {
    $cliente = Cliente::factory()->create(['nome' => 'Dona Beatriz']);

    Livewire::actingAs($this->gestor)->test(Show::class, ['empreendimento' => $this->empreendimento])
        ->call('novaUnidade')
        ->set('bloco', 'B')->set('numero', '203')->set('clienteId', (string) $cliente->id)
        ->call('salvarUnidade')
        ->assertHasNoErrors()
        ->assertSee('Unidade cadastrada com sucesso.')
        ->assertSee('Bloco B · apto 203')
        ->assertSee('Dona Beatriz');

    $unidade = $this->empreendimento->unidades()->first();
    expect($unidade->cliente_id)->toBe($cliente->id)->and($unidade->ativo)->toBeTrue();
});

it('a unidade pode ficar sem cliente', function () {
    Livewire::actingAs($this->gestor)->test(Show::class, ['empreendimento' => $this->empreendimento])
        ->call('novaUnidade')->set('bloco', 'A')->set('numero', '101')
        ->call('salvarUnidade')->assertHasNoErrors()->assertSee('Sem cliente');

    expect($this->empreendimento->unidades()->first()->cliente_id)->toBeNull();
});

it('o gestor edita a unidade e troca o cliente dono', function () {
    $antigo = Cliente::factory()->create();
    $novo = Cliente::factory()->create();
    $unidade = Unidade::factory()->create(['empreendimento_id' => $this->empreendimento->id, 'cliente_id' => $antigo->id]);

    Livewire::actingAs($this->gestor)->test(Show::class, ['empreendimento' => $this->empreendimento])
        ->call('editarUnidade', $unidade->id)
        ->assertSet('bloco', $unidade->bloco)
        ->set('clienteId', (string) $novo->id)
        ->call('salvarUnidade')
        ->assertHasNoErrors();

    expect($unidade->fresh()->cliente_id)->toBe($novo->id);
});

it('não repete bloco e número no mesmo empreendimento, mas aceita em outro', function () {
    Unidade::factory()->create(['empreendimento_id' => $this->empreendimento->id, 'bloco' => 'A', 'numero' => '101']);
    $outro = Empreendimento::factory()->create();

    Livewire::actingAs($this->gestor)->test(Show::class, ['empreendimento' => $this->empreendimento])
        ->call('novaUnidade')->set('bloco', 'A')->set('numero', '101')
        ->call('salvarUnidade')
        ->assertHasErrors('numero')
        ->assertSee('Já existe uma unidade com este bloco e número');

    Livewire::actingAs($this->gestor)->test(Show::class, ['empreendimento' => $outro])
        ->call('novaUnidade')->set('bloco', 'A')->set('numero', '101')
        ->call('salvarUnidade')->assertHasNoErrors();
});

it('não associa cliente desativado a uma unidade', function () {
    $inativo = Cliente::factory()->create(['ativo' => false]);

    Livewire::actingAs($this->gestor)->test(Show::class, ['empreendimento' => $this->empreendimento])
        ->call('novaUnidade')->set('bloco', 'A')->set('numero', '101')->set('clienteId', (string) $inativo->id)
        ->call('salvarUnidade')
        ->assertHasErrors('clienteId');
});

it('o atendente vê as unidades, mas não cadastra, edita nem desativa (403)', function () {
    $unidade = Unidade::factory()->create(['empreendimento_id' => $this->empreendimento->id]);
    // Uma instância nova por chamada: depois de um 403 o componente não responde mais.
    $abrir = fn () => Livewire::actingAs($this->atendente)->test(Show::class, ['empreendimento' => $this->empreendimento]);

    $abrir()->assertSee('Bloco '.$unidade->bloco);
    $abrir()->call('novaUnidade')->assertForbidden();
    $abrir()->call('editarUnidade', $unidade->id)->assertForbidden();
    $abrir()->call('alternarAtivo', $unidade->id)->assertForbidden();

    expect($unidade->fresh()->ativo)->toBeTrue();
});

it('não mexe em unidade de outro empreendimento (404)', function () {
    $deOutro = Unidade::factory()->create();

    Livewire::actingAs($this->gestor)->test(Show::class, ['empreendimento' => $this->empreendimento])
        ->call('editarUnidade', $deOutro->id)
        ->assertNotFound();
});

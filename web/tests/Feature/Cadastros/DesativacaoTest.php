<?php

use App\Livewire\Chamados\Create as NovoChamado;
use App\Livewire\Clientes\Index as ClientesIndex;
use App\Livewire\Empreendimentos\Index as EmpreendimentosIndex;
use App\Livewire\Empreendimentos\Show as EmpreendimentoShow;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Cliente;
use App\Models\Empreendimento;
use App\Models\Unidade;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->gestor = User::factory()->gestor()->create();
    $this->atendente = User::factory()->atendente()->create();

    $this->cliente = Cliente::factory()->create(['nome' => 'Cliente Antigo']);
    $this->empreendimento = Empreendimento::factory()->create(['nome' => 'Residencial Histórico']);
    $this->unidade = Unidade::factory()->create([
        'empreendimento_id' => $this->empreendimento->id, 'bloco' => 'A', 'numero' => '101', 'cliente_id' => $this->cliente->id,
    ]);
    $this->chamado = Chamado::factory()->create(['unidade_id' => $this->unidade->id, 'descricao' => 'Chamado antigo do cliente']);
});

// Desativar sem apagar -----------------------------------------------------------------------------------------

it('desativar cliente mantém o registro e o histórico dos chamados', function () {
    Livewire::actingAs($this->gestor)->test(ClientesIndex::class)
        ->call('alternarAtivo', $this->cliente->id)
        ->assertSee('desativado');

    expect($this->cliente->fresh()->ativo)->toBeFalse()
        ->and(Cliente::count())->toBe(1)
        ->and($this->unidade->fresh()->cliente_id)->toBe($this->cliente->id);

    // O chamado antigo continua abrindo e mostrando o cliente e o empreendimento.
    $this->actingAs($this->gestor)->get(route('chamados.show', $this->chamado))
        ->assertOk()->assertSee('Cliente Antigo')->assertSee('Residencial Histórico');
});

it('desativar empreendimento e unidade mantém os chamados antigos na lista e no detalhe', function () {
    Livewire::actingAs($this->gestor)->test(EmpreendimentosIndex::class)->call('alternarAtivo', $this->empreendimento->id);

    Livewire::actingAs($this->gestor)->test(EmpreendimentoShow::class, ['empreendimento' => $this->empreendimento])
        ->call('alternarAtivo', $this->unidade->id);

    expect($this->empreendimento->fresh()->ativo)->toBeFalse()
        ->and($this->unidade->fresh()->ativo)->toBeFalse()
        ->and(Chamado::count())->toBe(1);

    $this->actingAs($this->gestor)->get(route('chamados.index'))->assertOk()->assertSee('Chamado antigo do cliente');
    $this->actingAs($this->gestor)->get(route('chamados.show', $this->chamado))->assertOk()->assertSee('Residencial Histórico');
});

it('reativa clientes, empreendimentos e unidades', function () {
    $this->cliente->update(['ativo' => false]);
    $this->empreendimento->update(['ativo' => false]);
    $this->unidade->update(['ativo' => false]);

    Livewire::actingAs($this->gestor)->test(ClientesIndex::class)->set('desativados', true)->call('alternarAtivo', $this->cliente->id);
    Livewire::actingAs($this->gestor)->test(EmpreendimentosIndex::class)->set('desativados', true)->call('alternarAtivo', $this->empreendimento->id);
    Livewire::actingAs($this->gestor)->test(EmpreendimentoShow::class, ['empreendimento' => $this->empreendimento])
        ->call('alternarAtivo', $this->unidade->id);

    expect($this->cliente->fresh()->ativo)->toBeTrue()
        ->and($this->empreendimento->fresh()->ativo)->toBeTrue()
        ->and($this->unidade->fresh()->ativo)->toBeTrue();
});

// Permissão para desativar -------------------------------------------------------------------------------------

it('o atendente não desativa cliente nem empreendimento (403)', function () {
    Livewire::actingAs($this->atendente)->test(ClientesIndex::class)->call('alternarAtivo', $this->cliente->id)->assertForbidden();
    Livewire::actingAs($this->atendente)->test(EmpreendimentosIndex::class)->call('alternarAtivo', $this->empreendimento->id)->assertForbidden();

    expect($this->cliente->fresh()->ativo)->toBeTrue()->and($this->empreendimento->fresh()->ativo)->toBeTrue();
});

// Filtro "mostrar desativados" ---------------------------------------------------------------------------------

it('as listas escondem os desativados por padrão e mostram com o filtro', function () {
    Cliente::factory()->create(['nome' => 'Cliente Inativo', 'ativo' => false]);
    Empreendimento::factory()->create(['nome' => 'Empreendimento Inativo', 'ativo' => false]);

    Livewire::actingAs($this->gestor)->test(ClientesIndex::class)
        ->assertSee('Cliente Antigo')->assertDontSee('Cliente Inativo')
        ->set('desativados', true)
        ->assertSee('Cliente Antigo')->assertSee('Cliente Inativo')->assertSee('Desativado');

    Livewire::actingAs($this->gestor)->test(EmpreendimentosIndex::class)
        ->assertSee('Residencial Histórico')->assertDontSee('Empreendimento Inativo')
        ->set('desativados', true)
        ->assertSee('Empreendimento Inativo');
});

it('a lista de unidades esconde as desativadas por padrão e mostra com o filtro', function () {
    Unidade::factory()->create(['empreendimento_id' => $this->empreendimento->id, 'bloco' => 'Z', 'numero' => '999', 'ativo' => false]);

    Livewire::actingAs($this->gestor)->test(EmpreendimentoShow::class, ['empreendimento' => $this->empreendimento])
        ->assertSee('Bloco A · apto 101')->assertDontSee('Bloco Z · apto 999')
        ->set('desativadas', true)
        ->assertSee('Bloco Z · apto 999')->assertSee('Desativada');
});

// Opções de novo chamado ---------------------------------------------------------------------------------------

it('empreendimento desativado sai das opções de novo chamado, e as unidades dele também', function () {
    $this->empreendimento->update(['ativo' => false]);

    Livewire::actingAs($this->atendente)->test(NovoChamado::class)
        ->assertDontSee('Residencial Histórico');

    expect(Unidade::disponiveisParaChamado()->pluck('id')->all())->toBe([]);
});

it('unidade desativada ou com cliente desativado sai das opções de novo chamado', function () {
    $livre = Unidade::factory()->create(['empreendimento_id' => $this->empreendimento->id, 'bloco' => 'B', 'numero' => '202']);
    expect(Unidade::disponiveisParaChamado()->pluck('id')->sort()->values()->all())->toBe([$this->unidade->id, $livre->id]);

    $this->unidade->update(['ativo' => false]);
    expect(Unidade::disponiveisParaChamado()->pluck('id')->all())->toBe([$livre->id]);

    $this->unidade->update(['ativo' => true]);
    $this->cliente->update(['ativo' => false]);
    expect(Unidade::disponiveisParaChamado()->pluck('id')->all())->toBe([$livre->id]); // sem dono continua valendo
});

it('o servidor recusa abrir chamado em unidade desativada, mesmo com a requisição forjada', function () {
    $this->unidade->update(['ativo' => false]);
    $categoria = Categoria::factory()->create();

    Livewire::actingAs($this->atendente)->test(NovoChamado::class)
        ->set('empreendimentoId', (string) $this->empreendimento->id)
        ->set('unidadeId', (string) $this->unidade->id)
        ->set('categoriaId', (string) $categoria->id)
        ->set('descricao', 'Vazamento na pia da cozinha.')
        ->call('salvar')
        ->assertHasErrors('unidadeId');

    expect(Chamado::count())->toBe(1); // só o chamado antigo
});

it('ainda abre chamado em unidade ativa', function () {
    $categoria = Categoria::factory()->create();

    Livewire::actingAs($this->atendente)->test(NovoChamado::class)
        ->set('empreendimentoId', (string) $this->empreendimento->id)
        ->set('unidadeId', (string) $this->unidade->id)
        ->set('categoriaId', (string) $categoria->id)
        ->set('descricao', 'Vazamento na pia da cozinha.')
        ->call('salvar')
        ->assertHasNoErrors();

    expect(Chamado::count())->toBe(2);
});

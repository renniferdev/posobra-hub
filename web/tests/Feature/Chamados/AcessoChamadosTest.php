<?php

use App\Enums\StatusChamado;
use App\Livewire\Chamados\Index;
use App\Livewire\Chamados\Show;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->equipeA = Equipe::factory()->create(['nome' => 'Equipe Alfa']);
    $this->equipeB = Equipe::factory()->create(['nome' => 'Equipe Beta']);

    $this->chamadoA = Chamado::factory()->create(['descricao' => 'Chamado exclusivo da equipe Alfa', 'equipe_id' => $this->equipeA->id]);
    $this->chamadoB = Chamado::factory()->create(['descricao' => 'Chamado exclusivo da equipe Beta', 'equipe_id' => $this->equipeB->id]);
    $this->chamadoSemEquipe = Chamado::factory()->create(['descricao' => 'Chamado ainda sem equipe']);

    $this->gestor = User::factory()->gestor()->create();
    $this->atendente = User::factory()->atendente()->create();
    $this->tecnicoA = User::factory()->tecnico()->create(['equipe_id' => $this->equipeA->id]);
});

// Quem vê o quê na lista ------------------------------------------------------------------------

it('gestor e atendente veem todos os chamados na lista', function (string $perfil) {
    Livewire::actingAs($this->{$perfil})->test(Index::class)
        ->assertSee('Chamado exclusivo da equipe Alfa')
        ->assertSee('Chamado exclusivo da equipe Beta')
        ->assertSee('Chamado ainda sem equipe');
})->with(['gestor', 'atendente']);

it('o técnico vê na lista só os chamados da sua equipe', function () {
    Livewire::actingAs($this->tecnicoA)->test(Index::class)
        ->assertSee('Chamado exclusivo da equipe Alfa')
        ->assertDontSee('Chamado exclusivo da equipe Beta')
        ->assertDontSee('Chamado ainda sem equipe');
});

it('técnico sem equipe não vê nenhum chamado', function () {
    $semEquipe = User::factory()->tecnico()->create(['equipe_id' => null]);

    Livewire::actingAs($semEquipe)->test(Index::class)
        ->assertDontSee('Chamado exclusivo da equipe Alfa')
        ->assertSee('Nenhum chamado encontrado');
});

it('a busca do técnico também respeita a equipe dele', function () {
    // Mesmo buscando pelo texto do chamado da equipe Beta, o técnico da Alfa não o encontra.
    Livewire::actingAs($this->tecnicoA)->test(Index::class)
        ->set('busca', 'equipe Beta')
        ->assertDontSee('Chamado exclusivo da equipe Beta');
});

it('filtra por status, prioridade e vencidos e pagina em português', function () {
    Chamado::factory()->vencido()->count(2)->create(['prioridade' => 'urgente', 'descricao' => 'Chamado vencido e urgente']);
    Chamado::factory()->count(12)->create(['prioridade' => 'baixa']);

    Livewire::actingAs($this->gestor)->test(Index::class)
        ->assertSee('Mostrando') // paginação traduzida (lang/pt_BR.json)
        ->set('vencidos', true)
        ->assertSee('Chamado vencido e urgente')
        ->set('vencidos', false)
        ->set('prioridade', 'baixa')
        ->assertDontSee('Chamado vencido e urgente')
        ->set('prioridade', '')
        ->set('status', 'concluido')
        ->assertSee('Nenhum chamado encontrado');
});

// Acesso à tela de detalhe ----------------------------------------------------------------------

it('manda visitantes para o login', function () {
    $this->get(route('chamados.index'))->assertRedirect('/login');
    $this->get(route('chamados.show', $this->chamadoA))->assertRedirect('/login');
});

it('gestor e atendente abrem qualquer chamado', function (string $perfil) {
    $this->actingAs($this->{$perfil})->get(route('chamados.show', $this->chamadoB))->assertOk();
})->with(['gestor', 'atendente']);

it('o técnico abre o chamado da sua equipe', function () {
    $this->actingAs($this->tecnicoA)->get(route('chamados.show', $this->chamadoA))->assertOk();
});

it('o técnico recebe 403 no chamado de outra equipe ou sem equipe', function () {
    $this->actingAs($this->tecnicoA)->get(route('chamados.show', $this->chamadoB))->assertForbidden();
    $this->actingAs($this->tecnicoA)->get(route('chamados.show', $this->chamadoSemEquipe))->assertForbidden();
});

// Abrir chamado ---------------------------------------------------------------------------------

it('gestor e atendente acessam a tela de novo chamado', function (string $perfil) {
    $this->actingAs($this->{$perfil})->get(route('chamados.create'))->assertOk();
})->with(['gestor', 'atendente']);

it('o técnico recebe 403 ao tentar abrir um chamado', function () {
    $this->actingAs($this->tecnicoA)->get(route('chamados.create'))->assertForbidden();
});

// O que cada perfil pode alterar ----------------------------------------------------------------

it('o técnico atualiza o status e registra observação no chamado da sua equipe', function () {
    Livewire::actingAs($this->tecnicoA)->test(Show::class, ['chamado' => $this->chamadoA])
        ->set('novoStatus', 'em_atendimento')
        ->set('observacao', 'Equipe no local.')
        ->call('atualizar')
        ->assertHasNoErrors();

    expect($this->chamadoA->fresh()->status)->toBe(StatusChamado::EmAtendimento)
        ->and($this->chamadoA->historico()->first()->observacao)->toContain('Equipe no local.');
});

it('o técnico NÃO consegue atribuir equipe (403)', function () {
    Livewire::actingAs($this->tecnicoA)->test(Show::class, ['chamado' => $this->chamadoA])
        ->set('equipeId', (string) $this->equipeB->id)
        ->call('atribuirEquipe')
        ->assertForbidden();

    expect($this->chamadoA->fresh()->equipe_id)->toBe($this->equipeA->id);
});

it('o técnico não vê o formulário de atribuir equipe', function () {
    Livewire::actingAs($this->tecnicoA)->test(Show::class, ['chamado' => $this->chamadoA])
        ->assertDontSee('Atribuir equipe')
        ->assertSee('Atualizar atendimento');
});

it('o atendente atribui equipe ao chamado', function () {
    Livewire::actingAs($this->atendente)->test(Show::class, ['chamado' => $this->chamadoSemEquipe])
        ->set('equipeId', (string) $this->equipeB->id)
        ->call('atribuirEquipe')
        ->assertHasNoErrors();

    expect($this->chamadoSemEquipe->fresh()->equipe_id)->toBe($this->equipeB->id);
});

it('exige mudar o status ou escrever uma observação ao salvar', function () {
    Livewire::actingAs($this->gestor)->test(Show::class, ['chamado' => $this->chamadoA])
        ->call('atualizar')
        ->assertHasErrors('observacao');
});

// Regra da Policy, sem passar pelas telas ------------------------------------------------------------

it('a ChamadoPolicy aplica as regras de cada perfil', function () {
    expect($this->gestor->can('view', $this->chamadoB))->toBeTrue()
        ->and($this->atendente->can('create', Chamado::class))->toBeTrue()
        ->and($this->tecnicoA->can('create', Chamado::class))->toBeFalse()
        ->and($this->tecnicoA->can('view', $this->chamadoA))->toBeTrue()
        ->and($this->tecnicoA->can('view', $this->chamadoB))->toBeFalse()
        ->and($this->tecnicoA->can('atualizar', $this->chamadoA))->toBeTrue()
        ->and($this->tecnicoA->can('atribuirEquipe', $this->chamadoA))->toBeFalse();
});

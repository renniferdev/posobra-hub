<?php

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Livewire\Chamados\Show;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-03-10 12:00:00');

    $this->equipe = Equipe::factory()->create();
    $this->outraEquipe = Equipe::factory()->create();

    // Categoria de 24 h, aberta às 08:00. Média = 24 h (prazo 11/03 08:00); urgente = 12 h (prazo 10/03 20:00).
    $this->categoria = Categoria::factory()->create(['prazo_sla_horas' => 24]);
    $this->chamado = Chamado::factory()->create([
        'categoria_id' => $this->categoria->id,
        'equipe_id' => $this->equipe->id,
        'prioridade' => PrioridadeChamado::Media,
        'aberto_em' => Carbon::parse('2026-03-10 08:00:00'),
        'prazo_sla_em' => Carbon::parse('2026-03-11 08:00:00'),
    ]);

    $this->gestor = User::factory()->gestor()->create();
    $this->atendente = User::factory()->atendente()->create();
    $this->tecnico = User::factory()->tecnico()->create(['equipe_id' => $this->equipe->id]);
    $this->tecnicoDeFora = User::factory()->tecnico()->create(['equipe_id' => $this->outraEquipe->id]);
});

afterEach(fn () => Carbon::setTestNow());

function alterarPrioridade(User $usuario, Chamado $chamado, string $prioridade, string $observacao = 'Cliente relatou risco de dano maior.')
{
    return Livewire::actingAs($usuario)->test(Show::class, ['chamado' => $chamado])
        ->set('novaPrioridade', $prioridade)
        ->set('observacao', $observacao)
        ->call('atualizar');
}

// Quem pode mudar ------------------------------------------------------------------------------

it('gestor, atendente e técnico da equipe mudam a prioridade', function (string $perfil) {
    alterarPrioridade($this->{$perfil}, $this->chamado, 'urgente')->assertHasNoErrors();

    expect($this->chamado->fresh()->prioridade)->toBe(PrioridadeChamado::Urgente);
})->with(['gestor', 'atendente', 'tecnico']);

it('técnico de outra equipe não chega nem a abrir o chamado (403)', function () {
    Livewire::actingAs($this->tecnicoDeFora)->test(Show::class, ['chamado' => $this->chamado])->assertForbidden();
});

it('a Policy libera a mudança de prioridade só para quem pode atualizar o chamado', function () {
    expect($this->gestor->can('alterarPrioridade', $this->chamado))->toBeTrue()
        ->and($this->atendente->can('alterarPrioridade', $this->chamado))->toBeTrue()
        ->and($this->tecnico->can('alterarPrioridade', $this->chamado))->toBeTrue()
        ->and($this->tecnicoDeFora->can('alterarPrioridade', $this->chamado))->toBeFalse();
});

// Recálculo do SLA -----------------------------------------------------------------------------

it('recalcula o prazo a partir da abertura, não de agora', function () {
    alterarPrioridade($this->gestor, $this->chamado, 'urgente');

    // Aberto às 08:00 + 12 h (24 h x 0,5) = 20:00. Se contasse de "agora" (12:00), seria 00:00 do dia seguinte.
    expect($this->chamado->fresh()->prazo_sla_em->toDateTimeString())->toBe('2026-03-10 20:00:00');
});

it('recalcula também ao rebaixar a prioridade', function () {
    alterarPrioridade($this->atendente, $this->chamado, 'baixa');

    // 24 h x 1,5 = 36 h -> 11/03 20:00
    expect($this->chamado->fresh()->prazo_sla_em->toDateTimeString())->toBe('2026-03-11 20:00:00');
});

it('mostra o prazo antigo e o novo antes de salvar', function () {
    Livewire::actingAs($this->gestor)->test(Show::class, ['chamado' => $this->chamado])
        ->set('novaPrioridade', 'urgente')
        ->assertSee('11/03/2026 08:00')
        ->assertSee('10/03/2026 20:00');
});

it('avisa depois de salvar: "Prazo recalculado: de X para Y"', function () {
    alterarPrioridade($this->gestor, $this->chamado, 'urgente')
        ->assertSee('Prazo recalculado: de 11/03/2026 08:00 para 10/03/2026 20:00');
});

// Observação obrigatória -----------------------------------------------------------------------

it('exige observação ao mudar a prioridade', function (string $observacao) {
    alterarPrioridade($this->gestor, $this->chamado, 'urgente', $observacao)->assertHasErrors('observacao');

    $chamado = $this->chamado->fresh();
    expect($chamado->prioridade)->toBe(PrioridadeChamado::Media)
        ->and($chamado->prazo_sla_em->toDateTimeString())->toBe('2026-03-11 08:00:00')
        ->and($chamado->historico()->count())->toBe(0);
})->with(['vazia' => [''], 'só espaços' => ['   '], 'curta demais (2)' => ['ok']]);

it('aceita observação com 3 caracteres', function () {
    alterarPrioridade($this->gestor, $this->chamado, 'urgente', 'sim')->assertHasNoErrors();

    expect($this->chamado->fresh()->prioridade)->toBe(PrioridadeChamado::Urgente);
});

it('rejeita prioridade inválida', function () {
    alterarPrioridade($this->gestor, $this->chamado, 'critica')->assertHasErrors('novaPrioridade');
});

// Estados finais -------------------------------------------------------------------------------

it('não permite mudar a prioridade de chamado concluído ou cancelado (403)', function (StatusChamado $final, string $perfil) {
    $this->chamado->update(['status' => $final]);

    alterarPrioridade($this->{$perfil}, $this->chamado, 'urgente')->assertForbidden();

    expect($this->chamado->fresh()->prioridade)->toBe(PrioridadeChamado::Media);
})->with([StatusChamado::Concluido, StatusChamado::Cancelado])->with(['gestor', 'atendente', 'tecnico']);

it('o gestor muda a prioridade ao reabrir um chamado concluído', function () {
    $this->chamado->update(['status' => StatusChamado::Concluido, 'concluido_em' => now()]);

    Livewire::actingAs($this->gestor)->test(Show::class, ['chamado' => $this->chamado])
        ->set('novoStatus', 'aberto')
        ->set('novaPrioridade', 'urgente')
        ->set('observacao', 'Problema voltou a acontecer.')
        ->call('atualizar')
        ->assertHasNoErrors();

    $chamado = $this->chamado->fresh();
    expect($chamado->status)->toBe(StatusChamado::Aberto)
        ->and($chamado->concluido_em)->toBeNull()
        ->and($chamado->prioridade)->toBe(PrioridadeChamado::Urgente);
});

it('atendente e técnico não mudam a prioridade na reabertura (só o gestor)', function (string $perfil) {
    $this->chamado->update(['status' => StatusChamado::Concluido, 'concluido_em' => now()]);

    Livewire::actingAs($this->{$perfil})->test(Show::class, ['chamado' => $this->chamado])
        ->set('novoStatus', 'aberto')
        ->set('novaPrioridade', 'urgente')
        ->set('observacao', 'Problema voltou a acontecer.')
        ->call('atualizar')
        ->assertForbidden();

    expect($this->chamado->fresh()->prioridade)->toBe(PrioridadeChamado::Media);
})->with(['atendente', 'tecnico']);

it('a Policy trata o estado final e a reabertura', function () {
    $this->chamado->update(['status' => StatusChamado::Concluido]);
    $concluido = $this->chamado->fresh();

    expect($this->gestor->can('alterarPrioridade', [$concluido, false]))->toBeFalse()
        ->and($this->gestor->can('alterarPrioridade', [$concluido, true]))->toBeTrue()
        ->and($this->atendente->can('alterarPrioridade', [$concluido, true]))->toBeFalse()
        ->and($this->tecnico->can('alterarPrioridade', [$concluido, true]))->toBeFalse();
});

it('o select de prioridade fica desabilitado em chamado concluído', function () {
    $this->chamado->update(['status' => StatusChamado::Concluido]);

    Livewire::actingAs($this->gestor)->test(Show::class, ['chamado' => $this->chamado])
        ->assertSee('a prioridade só pode ser alterada pelo gestor ao reabri-lo');
});

// Histórico ------------------------------------------------------------------------------------

it('registra no histórico a mudança, o usuário, a data e a observação', function () {
    alterarPrioridade($this->atendente, $this->chamado, 'urgente', 'Risco de infiltração.');

    $registro = $this->chamado->historico()->first();
    [$resumo, $nota] = $registro->partes();

    expect($registro->acao)->toBe('mudanca_prioridade')
        ->and($registro->usuario_id)->toBe($this->atendente->id)
        ->and($registro->criado_em->toDateTimeString())->toBe('2026-03-10 12:00:00')
        ->and($resumo)->toContain('Prioridade alterada: média → urgente')
        ->and($nota)->toBe('Risco de infiltração.');
});

it('mostra o item na linha do tempo com a observação em destaque', function () {
    alterarPrioridade($this->gestor, $this->chamado, 'urgente', 'Risco de infiltração.')
        ->assertSee('Prioridade alterada: média → urgente')
        ->assertSee('Risco de infiltração.')
        ->assertSeeHtml('border-teal-500'); // bloco de destaque da observação
});

it('não grava nada quando a prioridade escolhida é a mesma', function () {
    Livewire::actingAs($this->gestor)->test(Show::class, ['chamado' => $this->chamado])
        ->set('observacao', 'Só uma observação.')
        ->call('atualizar');

    expect($this->chamado->historico()->pluck('acao')->all())->toBe(['observacao'])
        ->and($this->chamado->fresh()->prazo_sla_em->toDateTimeString())->toBe('2026-03-11 08:00:00');
});

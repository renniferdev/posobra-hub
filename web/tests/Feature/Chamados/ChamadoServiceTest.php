<?php

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\Unidade;
use App\Models\User;
use App\Services\Chamados\ChamadoService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-03-10 12:00:00');
    $this->servico = app(ChamadoService::class);
    $this->atendente = User::factory()->atendente()->create();
});

afterEach(fn () => Carbon::setTestNow());

it('abre o chamado calculando o prazo do SLA pela categoria e prioridade', function () {
    $categoria = Categoria::factory()->create(['prazo_sla_horas' => 48]);

    $chamado = $this->servico->abrir(Unidade::factory()->create(), $categoria, PrioridadeChamado::Urgente, 'Vazamento na pia.', $this->atendente);

    expect($chamado->status)->toBe(StatusChamado::Aberto)
        ->and($chamado->aberto_em->toDateTimeString())->toBe('2026-03-10 12:00:00')
        ->and($chamado->prazo_sla_em->toDateTimeString())->toBe('2026-03-11 12:00:00'); // 48 h x 0,5 = 24 h
});

it('registra a abertura no histórico', function () {
    $chamado = $this->servico->abrir(Unidade::factory()->create(), Categoria::factory()->create(), PrioridadeChamado::Media, 'Porta emperrada.', $this->atendente);

    expect($chamado->historico)->toHaveCount(1)
        ->and($chamado->historico->first()->acao)->toBe('abertura')
        ->and($chamado->historico->first()->usuario->is($this->atendente))->toBeTrue();
});

it('ao concluir grava a data de conclusão e ao reabrir apaga', function () {
    $chamado = Chamado::factory()->create();

    $this->servico->mudarStatus($chamado, StatusChamado::Concluido, $this->atendente);
    expect($chamado->fresh()->concluido_em->toDateTimeString())->toBe('2026-03-10 12:00:00');

    $this->servico->mudarStatus($chamado, StatusChamado::EmAtendimento, $this->atendente);
    expect($chamado->fresh()->concluido_em)->toBeNull();
});

it('registra no histórico a mudança de status com a observação', function () {
    $chamado = Chamado::factory()->create();

    $this->servico->mudarStatus($chamado, StatusChamado::EmAtendimento, $this->atendente, 'Cliente contatado.');

    $registro = $chamado->historico()->first();
    expect($registro->acao)->toBe('mudanca_status')
        ->and($registro->observacao)->toContain('Aberto → Em atendimento')->toContain('Cliente contatado.');
});

it('não registra nada quando o status não mudou', function () {
    $chamado = Chamado::factory()->create();

    $this->servico->mudarStatus($chamado, StatusChamado::Aberto, $this->atendente);

    expect($chamado->historico()->count())->toBe(0);
});

it('atribui e remove a equipe, registrando no histórico', function () {
    $chamado = Chamado::factory()->create();
    $equipe = Equipe::factory()->create();

    $this->servico->atribuirEquipe($chamado, $equipe, $this->atendente);
    expect($chamado->fresh()->equipe_id)->toBe($equipe->id);

    $this->servico->atribuirEquipe($chamado, null, $this->atendente);
    expect($chamado->fresh()->equipe_id)->toBeNull()
        ->and($chamado->historico()->count())->toBe(2);
});

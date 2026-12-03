<?php

use App\Enums\PrioridadeChamado;
use App\Enums\SlaSituacao;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Services\Sla\CalculadoraSla;
use Illuminate\Support\Carbon;

beforeEach(function () {
    // Congela o relógio: o teste não depende da hora em que roda.
    Carbon::setTestNow('2026-03-10 12:00:00');
    $this->sla = new CalculadoraSla;
});

afterEach(fn () => Carbon::setTestNow());

it('calcula as horas do SLA pela categoria e pela prioridade', function (PrioridadeChamado $prioridade, int $esperado) {
    $categoria = new Categoria(['prazo_sla_horas' => 48]);

    expect($this->sla->horas($categoria, $prioridade))->toBe($esperado);
})->with([
    'urgente = metade' => [PrioridadeChamado::Urgente, 24],
    'alta = 75%' => [PrioridadeChamado::Alta, 36],
    'média = prazo da categoria' => [PrioridadeChamado::Media, 48],
    'baixa = 150%' => [PrioridadeChamado::Baixa, 72],
]);

it('arredonda as horas para cima', function () {
    // 25 h x 0,75 = 18,75 -> 19 h (nunca damos menos do que a conta)
    expect($this->sla->horas(new Categoria(['prazo_sla_horas' => 25]), PrioridadeChamado::Alta))->toBe(19);
});

it('calcula a data limite somando as horas à abertura', function () {
    $prazo = $this->sla->prazo(now(), new Categoria(['prazo_sla_horas' => 24]), PrioridadeChamado::Media);

    expect($prazo->toDateTimeString())->toBe('2026-03-11 12:00:00');
});

it('não altera a data de abertura original', function () {
    $abertura = now();
    $this->sla->prazo($abertura, new Categoria(['prazo_sla_horas' => 24]), PrioridadeChamado::Media);

    expect($abertura->toDateTimeString())->toBe('2026-03-10 12:00:00');
});

// Situação do chamado diante do prazo -----------------------------------------------------------

function chamadoComPrazo(string $prazo, StatusChamado $status = StatusChamado::Aberto, ?string $concluidoEm = null): Chamado
{
    return new Chamado([
        'status' => $status,
        'prazo_sla_em' => Carbon::parse($prazo),
        'concluido_em' => $concluidoEm ? Carbon::parse($concluidoEm) : null,
    ]);
}

it('classifica a situação do SLA de um chamado em andamento', function (string $prazo, SlaSituacao $esperada) {
    expect($this->sla->situacao(chamadoComPrazo($prazo)))->toBe($esperada);
})->with([
    'prazo daqui a 3 dias: no prazo' => ['2026-03-13 12:00:00', SlaSituacao::NoPrazo],
    'prazo daqui a 25 horas: no prazo' => ['2026-03-11 13:00:00', SlaSituacao::NoPrazo],
    'prazo daqui a 24 horas: vencendo' => ['2026-03-11 12:00:00', SlaSituacao::Vencendo],
    'prazo daqui a 1 hora: vencendo' => ['2026-03-10 13:00:00', SlaSituacao::Vencendo],
    'prazo passou há 1 minuto: vencido' => ['2026-03-10 11:59:00', SlaSituacao::Vencido],
    'prazo passou há 5 dias: vencido' => ['2026-03-05 12:00:00', SlaSituacao::Vencido],
]);

it('chamado concluído antes do prazo fica como concluído no prazo', function () {
    $chamado = chamadoComPrazo('2026-03-10 18:00:00', StatusChamado::Concluido, '2026-03-10 10:00:00');

    expect($this->sla->situacao($chamado))->toBe(SlaSituacao::ConcluidoNoPrazo);
});

it('chamado concluído depois do prazo fica como concluído com atraso', function () {
    $chamado = chamadoComPrazo('2026-03-10 08:00:00', StatusChamado::Concluido, '2026-03-10 10:00:00');

    expect($this->sla->situacao($chamado))->toBe(SlaSituacao::ConcluidoComAtraso);
});

it('chamado concluído não volta a ficar vencido com o passar do tempo', function () {
    $chamado = chamadoComPrazo('2026-03-01 08:00:00', StatusChamado::Concluido, '2026-03-01 07:00:00');

    expect($this->sla->situacao($chamado))->toBe(SlaSituacao::ConcluidoNoPrazo);
});

it('chamado cancelado não tem SLA', function () {
    expect($this->sla->situacao(chamadoComPrazo('2026-03-01 08:00:00', StatusChamado::Cancelado)))->toBeNull();
});

// Escopos de consulta (usam o banco) ----------------------------------------------------------------

it('os escopos vencidos e vencendoEm separam os chamados corretamente', function () {
    $vencido = Chamado::factory()->create(['prazo_sla_em' => now()->subHour()]);
    $vencendo = Chamado::factory()->create(['prazo_sla_em' => now()->addHours(5)]);
    $folgado = Chamado::factory()->create(['prazo_sla_em' => now()->addDays(3)]);
    Chamado::factory()->concluido()->create(['prazo_sla_em' => now()->subDays(2)]); // concluído nunca é "vencido"

    expect(Chamado::vencidos()->pluck('id')->all())->toBe([$vencido->id])
        ->and(Chamado::vencendoEm(24)->pluck('id')->all())->toBe([$vencendo->id])
        ->and(Chamado::emAndamento()->count())->toBe(3);
});

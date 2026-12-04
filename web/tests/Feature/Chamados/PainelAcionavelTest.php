<?php

use App\Livewire\Chamados\Index;
use App\Livewire\Painel;
use App\Models\Chamado;
use App\Models\Empreendimento;
use App\Models\Equipe;
use App\Models\Unidade;
use App\Models\User;
use App\Services\Painel\FiltroPainel;
use App\Services\Painel\Indicadores;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-03-10 12:00:00');
    $this->gestor = User::factory()->gestor()->create();
    $this->indicadores = app(Indicadores::class);

    $this->empA = Empreendimento::factory()->create(['nome' => 'Residencial Alfa']);
    $this->empB = Empreendimento::factory()->create(['nome' => 'Residencial Beta']);
    $this->unidadeA = Unidade::factory()->create(['empreendimento_id' => $this->empA->id]);
    $this->unidadeB = Unidade::factory()->create(['empreendimento_id' => $this->empB->id]);
});

afterEach(fn () => Carbon::setTestNow());

/** Chamado aberto há $dias dias (em andamento, prazo de 48 h depois da abertura). */
function chamadoAbertoHa(int $dias, ?Unidade $unidade = null, array $extra = []): Chamado
{
    $aberto = now()->subDays($dias);

    return Chamado::factory()->create([
        'unidade_id' => ($unidade ?? test()->unidadeA)->id,
        'aberto_em' => $aberto,
        'prazo_sla_em' => $aberto->copy()->addHours(48),
        ...$extra,
    ]);
}

// FiltroPainel: valida o que vem da URL --------------------------------------------------------------------

it('os períodos de 7, 30 e 90 dias começam no início do dia certo', function (string $dias) {
    $filtro = FiltroPainel::criar($dias);

    expect($filtro->de->toDateTimeString())->toBe(now()->subDays((int) $dias)->startOfDay()->toDateTimeString())
        ->and($filtro->ate)->toBeNull()
        ->and($filtro->temPeriodo())->toBeTrue();
})->with(['7', '30', '90']);

it('período personalizado usa as datas informadas e troca as invertidas', function () {
    $filtro = FiltroPainel::criar('personalizado', '2026-03-05', '2026-03-01');

    expect($filtro->de->format('Y-m-d'))->toBe('2026-03-01')
        ->and($filtro->ate->format('Y-m-d'))->toBe('2026-03-05')
        ->and($filtro->descricaoPeriodo())->toBe('de 01/03/2026 a 05/03/2026');
});

it('valores inválidos viram "sem filtro", sem erro', function (string $periodo, string $de, string $ate, string $emp) {
    $filtro = FiltroPainel::criar($periodo, $de, $ate, $emp);

    expect($filtro->temPeriodo())->toBeFalse()->and($filtro->empreendimento)->toBeNull();
})->with([
    'período desconhecido' => ['999', '2026-03-01', '2026-03-05', 'abc'],
    'datas lixo' => ['personalizado', 'ontem', '31/12/2026', '-3'],
    'data impossível' => ['personalizado', '2026-02-31', '', '0'],
]);

// Indicadores com filtros ---------------------------------------------------------------------------------

it('o filtro de empreendimento vale para todos os indicadores', function () {
    chamadoAbertoHa(1, $this->unidadeA);
    chamadoAbertoHa(1, $this->unidadeA);
    chamadoAbertoHa(1, $this->unidadeB);
    chamadoAbertoHa(10, $this->unidadeA);   // vencido (prazo de 48 h)
    chamadoAbertoHa(10, $this->unidadeB);   // vencido, de outro empreendimento

    $dados = $this->indicadores->para($this->gestor, FiltroPainel::criar('', null, null, $this->empA->id));

    expect($dados['abertos'])->toBe(3)
        ->and($dados['vencidos'])->toBe(1)
        ->and($dados['porEmpreendimento'])->toHaveCount(1)
        ->and($dados['porEmpreendimento']->first()->id)->toBe($this->empA->id)
        ->and($dados['porCategoria']->sum('total'))->toBe(3)
        ->and($dados['porStatus']->sum('total'))->toBe(3)
        ->and($dados['vencidosLista']->pluck('unidade.empreendimento_id')->unique()->all())->toBe([$this->empA->id]);
});

it('o filtro de período considera a data de abertura', function () {
    chamadoAbertoHa(2);
    chamadoAbertoHa(5);
    chamadoAbertoHa(20);
    chamadoAbertoHa(60);

    $conta = fn (string $periodo) => $this->indicadores->para($this->gestor, FiltroPainel::criar($periodo))['porStatus']->sum('total');

    expect($conta('7'))->toBe(2)
        ->and($conta('30'))->toBe(3)
        ->and($conta('90'))->toBe(4)
        ->and($conta(''))->toBe(4);

    $personalizado = FiltroPainel::criar('personalizado', '2026-02-18', '2026-03-06'); // pega 20 e 5 dias atrás
    expect($this->indicadores->para($this->gestor, $personalizado)['porStatus']->sum('total'))->toBe(2);
});

it('o dia final do período personalizado entra por inteiro', function () {
    chamadoAbertoHa(0, null, ['aberto_em' => '2026-03-05 23:30:00', 'prazo_sla_em' => '2026-03-08 00:00:00']);

    $filtro = FiltroPainel::criar('personalizado', '2026-03-05', '2026-03-05');

    expect($this->indicadores->para($this->gestor, $filtro)['abertos'])->toBe(1);
});

it('com período, os concluídos são os abertos nele; sem período vale a janela de 30 dias', function () {
    chamadoAbertoHa(3, null, ['status' => 'concluido', 'concluido_em' => now()->subDays(2)]);
    chamadoAbertoHa(60, null, ['status' => 'concluido', 'concluido_em' => now()->subDays(50)]);

    $sem = $this->indicadores->para($this->gestor);
    $com = $this->indicadores->para($this->gestor, FiltroPainel::criar('90'));

    expect($sem['concluidos'])->toBe(1)->and($sem['rotuloConcluidos'])->toBe('Concluídos em 30 dias')
        ->and($com['concluidos'])->toBe(2)->and($com['rotuloConcluidos'])->toBe('Concluídos no período');
});

it('o gráfico semanal ignora o período e mantém as 8 semanas', function () {
    chamadoAbertoHa(2);
    chamadoAbertoHa(30);

    $dados = $this->indicadores->para($this->gestor, FiltroPainel::criar('7'));

    expect($dados['porSemana'])->toHaveCount(8)->and($dados['porSemana']->sum('total'))->toBe(2)
        ->and($dados['porStatus']->sum('total'))->toBe(1);
});

// Tabela de vencidos ---------------------------------------------------------------------------------------

it('a tabela de vencidos mostra o mais atrasado primeiro e limita em 10', function () {
    $equipe = Equipe::factory()->create(['nome' => 'Equipe Horizonte']);
    $menos = chamadoAbertoHa(5, null, ['equipe_id' => $equipe->id]);   // prazo há 3 dias
    $mais = chamadoAbertoHa(20);                                        // prazo há 18 dias
    chamadoAbertoHa(1);                                                 // no prazo: não entra

    $lista = $this->indicadores->para($this->gestor)['vencidosLista'];
    expect($lista->pluck('id')->all())->toBe([$mais->id, $menos->id]);

    Livewire::actingAs($this->gestor)->test(Painel::class)
        ->assertSee('Equipe Horizonte')->assertSee('Sem equipe')->assertSee('18 dias')
        ->assertDontSee('Ver os ');

    foreach (range(1, 12) as $i) {
        chamadoAbertoHa(6 + $i);
    }
    $dados = $this->indicadores->para($this->gestor);
    expect($dados['vencidosLista'])->toHaveCount(Indicadores::LIMITE_VENCIDOS)->and($dados['vencidos'])->toBe(14);

    Livewire::actingAs($this->gestor)->test(Painel::class)->assertSee('Ver os 14 chamados vencidos na lista');
});

it('o atraso aparece em dias, e em horas quando passou menos de um dia', function () {
    $horas = Chamado::factory()->create(['aberto_em' => now()->subHours(60), 'prazo_sla_em' => now()->subHours(5)]);
    $dia = Chamado::factory()->create(['aberto_em' => now()->subDays(3), 'prazo_sla_em' => now()->subDay()->subMinutes(30)]);
    $noPrazo = Chamado::factory()->create(['prazo_sla_em' => now()->addDay()]);

    expect($horas->atrasoEmTexto())->toBe('5 horas')
        ->and($dia->atrasoEmTexto())->toBe('1 dia')
        ->and($noPrazo->atrasoEmTexto())->toBe('—');
});

// Permissões -----------------------------------------------------------------------------------------------

it('o técnico vê na tabela de vencidos só os da equipe dele, mesmo filtrando por outro empreendimento', function () {
    $minha = Equipe::factory()->create();
    $outra = Equipe::factory()->create();
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $minha->id]);

    $meu = chamadoAbertoHa(10, $this->unidadeA, ['equipe_id' => $minha->id, 'descricao' => 'Vencido da minha equipe']);
    $alheio = chamadoAbertoHa(10, $this->unidadeB, ['equipe_id' => $outra->id, 'descricao' => 'Vencido de outra equipe']);

    $dados = $this->indicadores->para($tecnico);
    expect($dados['vencidosLista']->pluck('id')->all())->toBe([$meu->id])->and($dados['vencidos'])->toBe(1);

    // Pedir o empreendimento do chamado alheio não revela nada: o escopo do perfil vem antes do filtro.
    $outroEmp = $this->indicadores->para($tecnico, FiltroPainel::criar('', null, null, $this->empB->id));
    expect($outroEmp['vencidosLista'])->toBeEmpty()->and($outroEmp['abertos'])->toBe(0);

    Livewire::actingAs($tecnico)->test(Painel::class)
        ->assertSee("#{$meu->id}")->assertDontSee("#{$alheio->id} ·");
});

it('o técnico sem equipe não vê vencidos', function () {
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => null]);
    chamadoAbertoHa(10);

    expect($this->indicadores->para($tecnico)['vencidosLista'])->toBeEmpty();
});

it('gestor e atendente veem todos os vencidos', function (string $perfil) {
    chamadoAbertoHa(10, $this->unidadeA);
    chamadoAbertoHa(10, $this->unidadeB);

    $usuario = User::factory()->{$perfil}()->create();

    expect($this->indicadores->para($usuario)['vencidosLista'])->toHaveCount(2);
})->with(['gestor', 'atendente']);

// Painel (Livewire): filtros e links -----------------------------------------------------------------------

it('os filtros do painel mudam os números e vão para a URL', function () {
    chamadoAbertoHa(2, $this->unidadeA);
    chamadoAbertoHa(40, $this->unidadeA);
    chamadoAbertoHa(2, $this->unidadeB);

    Livewire::actingAs($this->gestor)->test(Painel::class)
        ->assertSet('periodo', '')
        ->set('periodo', '7')
        ->assertSee('Considerando chamados abertos a partir de 03/03/2026')
        ->set('empreendimento', (string) $this->empA->id)
        ->assertSet('empreendimento', (string) $this->empA->id)
        ->assertViewHas('dados', fn ($d) => $d['porStatus']->sum('total') === 1)
        ->call('limparFiltros')
        ->assertSet('periodo', '')->assertSet('empreendimento', '')
        ->assertViewHas('dados', fn ($d) => $d['porStatus']->sum('total') === 3);
});

it('trocar o período personalizado para 30 dias apaga as datas', function () {
    Livewire::actingAs($this->gestor)->test(Painel::class)
        ->set('periodo', 'personalizado')->set('de', '2026-03-01')->set('ate', '2026-03-05')
        ->set('periodo', '30')
        ->assertSet('de', '')->assertSet('ate', '');
});

it('o painel aceita valores estranhos na URL sem quebrar', function () {
    chamadoAbertoHa(1);

    Livewire::actingAs($this->gestor)->withQueryParams(['periodo' => 'xyz', 'de' => 'lixo', 'empreendimento' => '<script>'])
        ->test(Painel::class)->assertOk()->assertSee('Chamados em andamento');
});

it('os cartões e gráficos apontam para a lista de Chamados com os mesmos filtros', function () {
    chamadoAbertoHa(10, $this->unidadeA);

    $teste = Livewire::actingAs($this->gestor)->test(Painel::class)->set('periodo', '30')->set('empreendimento', (string) $this->empA->id);
    $de = now()->subDays(30)->format('Y-m-d');

    $teste->assertSeeHtml('vencidos=1')        // cartão "Vencidos no SLA"
        ->assertSeeHtml('status=concluido')    // cartão "Concluídos"
        ->assertSeeHtml('status=aberto')       // fatia do gráfico de status
        ->assertSeeHtml("de={$de}");           // o período do painel acompanha o link

    expect(route('chamados.index', FiltroPainel::criar('30', null, null, $this->empA->id)->parametrosLista(['vencidos' => 1])))
        ->toContain("de={$de}")->toContain("empreendimento={$this->empA->id}")->toContain('vencidos=1');
});

// Lista de Chamados: mesmos filtros, vindos do painel ---------------------------------------------------------

it('a lista abre filtrada pelo que o painel mandou (vencidos, período e empreendimento)', function () {
    chamadoAbertoHa(10, $this->unidadeA, ['descricao' => 'Vencido recente no Alfa']);
    chamadoAbertoHa(60, $this->unidadeA, ['descricao' => 'Vencido antigo no Alfa']);
    chamadoAbertoHa(10, $this->unidadeB, ['descricao' => 'Vencido recente no Beta']);
    chamadoAbertoHa(1, $this->unidadeA, ['descricao' => 'Dentro do prazo no Alfa']);

    Livewire::actingAs($this->gestor)
        ->withQueryParams(['vencidos' => '1', 'de' => now()->subDays(30)->format('Y-m-d'), 'empreendimento' => (string) $this->empA->id])
        ->test(Index::class)
        ->assertSee('Vencido recente no Alfa')
        ->assertDontSee('Vencido antigo no Alfa')
        ->assertDontSee('Vencido recente no Beta')
        ->assertDontSee('Dentro do prazo no Alfa')
        ->assertSee('Abertos a partir de');
});

it('a contagem do painel é igual à da lista aberta pelo cartão', function () {
    foreach ([3, 6, 12, 40] as $dias) {
        chamadoAbertoHa($dias, $this->unidadeA);
    }
    chamadoAbertoHa(8, $this->unidadeB);

    $filtro = FiltroPainel::criar('30', null, null, $this->empA->id);
    $vencidosNoPainel = $this->indicadores->para($this->gestor, $filtro)['vencidos'];

    $lista = Livewire::actingAs($this->gestor)
        ->withQueryParams($filtro->parametrosLista(['vencidos' => 1]))
        ->test(Index::class);

    expect($lista->viewData('chamados')->total())->toBe($vencidosNoPainel)->and($vencidosNoPainel)->toBe(3);
});

it('a lista ignora datas inválidas e o técnico continua vendo só a equipe dele', function () {
    $minha = Equipe::factory()->create();
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $minha->id]);
    chamadoAbertoHa(2, null, ['equipe_id' => $minha->id, 'descricao' => 'Da minha equipe']);
    chamadoAbertoHa(2, null, ['descricao' => 'De outra equipe']);

    Livewire::actingAs($tecnico)->withQueryParams(['de' => 'lixo', 'ate' => '2026-13-45'])->test(Index::class)
        ->assertOk()->assertSee('Da minha equipe')->assertDontSee('De outra equipe')->assertDontSee('Abertos ');
});

it('limpar o período na lista remove só o período', function () {
    chamadoAbertoHa(2, null, ['descricao' => 'Recente']);
    chamadoAbertoHa(40, null, ['descricao' => 'Antigo']);

    Livewire::actingAs($this->gestor)->withQueryParams(['de' => now()->subDays(7)->format('Y-m-d')])->test(Index::class)
        ->assertSee('Recente')->assertDontSee('Antigo')
        ->call('limparPeriodo')
        ->assertSet('de', '')->assertSee('Antigo');
});

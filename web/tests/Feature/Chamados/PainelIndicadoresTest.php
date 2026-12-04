<?php

use App\Livewire\Painel;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Empreendimento;
use App\Models\Equipe;
use App\Models\Unidade;
use App\Models\User;
use App\Services\Painel\Comparacao;
use App\Services\Painel\FiltroPainel;
use App\Services\Painel\Indicadores;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

// "Agora" fixo: 10/03/2026 12:00. Período de 7 dias = 03/03 a 10/03 (8 dias); o anterior = 23/02 a 02/03.
beforeEach(function () {
    Carbon::setTestNow('2026-03-10 12:00:00');
    $this->gestor = User::factory()->gestor()->create();
    $this->indicadores = app(Indicadores::class);

    $this->empA = Empreendimento::factory()->create();
    $this->empB = Empreendimento::factory()->create();
    $this->unidadeA = Unidade::factory()->create(['empreendimento_id' => $this->empA->id]);
    $this->unidadeB = Unidade::factory()->create(['empreendimento_id' => $this->empB->id]);
});

afterEach(fn () => Carbon::setTestNow());

/** Chamado em andamento aberto há $dias dias, com prazo de 48 h (fica vencido depois de 2 dias). */
function emAndamentoHa(int $dias, array $extra = []): Chamado
{
    $aberto = now()->subDays($dias);

    return Chamado::factory()->create([
        'unidade_id' => test()->unidadeA->id,
        'aberto_em' => $aberto,
        'prazo_sla_em' => $aberto->copy()->addHours(48),
        ...$extra,
    ]);
}

/** Chamado concluído: aberto há $dias dias, concluído $horas h depois, com SLA de $sla horas. */
function concluidoHa(int $dias, int $horas, int $sla = 48, array $extra = []): Chamado
{
    $aberto = now()->subDays($dias);

    return Chamado::factory()->create([
        'unidade_id' => test()->unidadeA->id,
        'status' => 'concluido',
        'aberto_em' => $aberto,
        'prazo_sla_em' => $aberto->copy()->addHours($sla),
        'concluido_em' => $aberto->copy()->addHours($horas),
        ...$extra,
    ]);
}

// Comparacao: as regras de cálculo -----------------------------------------------------------------------------

it('calcula a variação percentual e decide a cor pela direção que é boa para o indicador', function (int $atual, int $anterior, bool $subirEhBom, string $tendencia, string $texto) {
    $c = Comparacao::entre($atual, $anterior, $subirEhBom);

    expect($c->tendencia)->toBe($tendencia)->and($c->texto())->toBe($texto);
})->with([
    'sobe e subir é ruim' => [56, 50, false, Comparacao::PIORA, '+12% contra o período anterior'],
    'sobe e subir é bom' => [56, 50, true, Comparacao::MELHORA, '+12% contra o período anterior'],
    'cai e subir é ruim' => [25, 50, false, Comparacao::MELHORA, '-50% contra o período anterior'],
    'cai e subir é bom' => [25, 50, true, Comparacao::PIORA, '-50% contra o período anterior'],
    'igual' => [50, 50, false, Comparacao::ESTAVEL, 'Estável contra o período anterior'],
]);

it('a seta mostra a direção do número e a cor mostra se é bom ou ruim', function () {
    $subiuRuim = Comparacao::entre(60, 50, subirEhBom: false);
    $caiuBom = Comparacao::entre(40, 50, subirEhBom: false);

    expect($subiuRuim->seta())->toBe('▲')->and($subiuRuim->classes())->toContain('red')
        ->and($caiuBom->seta())->toBe('▼')->and($caiuBom->classes())->toContain('emerald')
        ->and(Comparacao::entre(5, 5, subirEhBom: true)->classes())->toContain('slate');
});

it('trata a divisão por zero: período anterior zerado vira "sem base" e zero com zero é estável', function () {
    $semBase = Comparacao::entre(7, 0, subirEhBom: false);
    $estavel = Comparacao::entre(0, 0, subirEhBom: false);

    expect($semBase->tendencia)->toBe(Comparacao::SEM_BASE)->and($semBase->variacao)->toBeNull()
        ->and($semBase->texto())->toContain('Sem base')
        ->and($estavel->tendencia)->toBe(Comparacao::ESTAVEL);
});

it('sem valor atual não há comparação e sem valor anterior fica "sem base"', function () {
    expect(Comparacao::entre(null, 10.0, subirEhBom: false))->toBeNull()
        ->and(Comparacao::entre(10.0, null, subirEhBom: false)->tendencia)->toBe(Comparacao::SEM_BASE);
});

it('o cumprimento do SLA é comparado em pontos percentuais', function () {
    $c = Comparacao::entre(75.5, 70.0, subirEhBom: true, emPontos: true);

    expect($c->tendencia)->toBe(Comparacao::MELHORA)->and($c->texto())->toBe('+5,5 p.p. contra o período anterior');
});

// FiltroPainel::anterior ---------------------------------------------------------------------------------------

it('o período anterior tem a mesma quantidade de dias, logo antes do atual', function () {
    $sete = FiltroPainel::criar('7', null, null, 4)->anterior();
    $custom = FiltroPainel::criar('personalizado', '2026-03-05', '2026-03-09')->anterior();

    expect($sete->de->format('Y-m-d'))->toBe('2026-02-23')->and($sete->ate->format('Y-m-d'))->toBe('2026-03-02')
        ->and($sete->empreendimento)->toBe(4)
        ->and($custom->de->format('Y-m-d'))->toBe('2026-02-28')->and($custom->ate->format('Y-m-d'))->toBe('2026-03-04');
});

it('sem período fechado não existe período anterior comparável', function (string $periodo, ?string $de, ?string $ate) {
    expect(FiltroPainel::criar($periodo, $de, $ate)->anterior())->toBeNull();
})->with([
    'todo o período' => ['', null, null],
    'personalizado só com início' => ['personalizado', '2026-03-01', null],
    'personalizado só com fim' => ['personalizado', null, '2026-03-05'],
    'personalizado inválido' => ['personalizado', 'lixo', 'lixo'],
]);

// Indicadores: comparação ----------------------------------------------------------------------------------------

it('sem período os cartões não trazem comparação', function () {
    emAndamentoHa(1);

    expect($this->indicadores->para($this->gestor)['comparacoes'])->toBeNull();
});

it('compara em andamento, vencidos e concluídos com o período anterior', function () {
    // Período atual (03/03 a 10/03): 3 em andamento, 2 vencidos (abertos há 3 e 6 dias), 1 concluído.
    emAndamentoHa(1);
    emAndamentoHa(3);
    emAndamentoHa(6);
    concluidoHa(4, 10);
    // Período anterior (23/02 a 02/03): 1 em andamento (já vencido) e 2 concluídos.
    emAndamentoHa(10);
    concluidoHa(11, 10);
    concluidoHa(12, 10);

    $dados = $this->indicadores->para($this->gestor, FiltroPainel::criar('7'));
    $c = $dados['comparacoes'];

    expect($dados['abertos'])->toBe(3)->and($dados['vencidos'])->toBe(2)->and($dados['concluidos'])->toBe(1)
        ->and($dados['periodoAnterior'])->toBe('de 23/02/2026 a 02/03/2026')
        ->and($c['abertos']->tendencia)->toBe(Comparacao::PIORA)         // 1 → 3 = +200% (subir é ruim)
        ->and($c['abertos']->variacao)->toBe(200.0)
        ->and($c['vencidos']->tendencia)->toBe(Comparacao::PIORA)        // 1 → 2 = +100%
        ->and($c['concluidos']->tendencia)->toBe(Comparacao::PIORA)      // 2 → 1 = -50% (subir é bom)
        ->and($c['concluidos']->variacao)->toBe(-50.0);
});

it('período anterior vazio vira "sem base", sem divisão por zero', function () {
    emAndamentoHa(1);
    concluidoHa(2, 10);

    $c = $this->indicadores->para($this->gestor, FiltroPainel::criar('7'))['comparacoes'];

    expect($c['abertos']->tendencia)->toBe(Comparacao::SEM_BASE)
        ->and($c['concluidos']->tendencia)->toBe(Comparacao::SEM_BASE)
        ->and($c['sla']->tendencia)->toBe(Comparacao::SEM_BASE)
        ->and($c['tempoMedio']->tendencia)->toBe(Comparacao::SEM_BASE)
        ->and($c['vencidos']->tendencia)->toBe(Comparacao::ESTAVEL);     // 0 e 0
});

it('sem nenhum dado nos dois períodos nada quebra', function () {
    $dados = $this->indicadores->para($this->gestor, FiltroPainel::criar('30'));

    expect($dados['comparacoes']['abertos']->tendencia)->toBe(Comparacao::ESTAVEL)
        ->and($dados['comparacoes']['tempoMedio'])->toBeNull()
        ->and($dados['comparacoes']['sla'])->toBeNull()
        ->and($dados['slaPercentual'])->toBeNull();
});

it('a comparação respeita o empreendimento e o perfil do técnico', function () {
    $minha = Equipe::factory()->create();
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $minha->id]);

    emAndamentoHa(1, ['equipe_id' => $minha->id]);                       // atual, meu
    emAndamentoHa(1);                                                    // atual, de outra equipe
    emAndamentoHa(10, ['equipe_id' => $minha->id]);                      // anterior, meu
    emAndamentoHa(10);
    emAndamentoHa(10);                                                   // anteriores de outra equipe

    $filtro = FiltroPainel::criar('7');

    // Gestor: 2 atuais contra 3 anteriores. Técnico: 1 contra 1.
    expect($this->indicadores->para($this->gestor, $filtro)['comparacoes']['abertos']->variacao)->toBe(-33.0)
        ->and($this->indicadores->para($tecnico, $filtro)['comparacoes']['abertos']->tendencia)->toBe(Comparacao::ESTAVEL)
        ->and($this->indicadores->para($tecnico, $filtro)['abertos'])->toBe(1);
});

// Indicadores: SLA e tempo médio ---------------------------------------------------------------------------------

it('o cumprimento do SLA é concluídos dentro do prazo dividido pelo total de concluídos', function () {
    concluidoHa(5, 10, sla: 24);    // dentro do prazo
    concluidoHa(5, 24, sla: 24);    // exatamente no prazo: conta como dentro
    concluidoHa(5, 30, sla: 24);    // atrasado

    $dados = $this->indicadores->para($this->gestor);

    expect($dados['concluidos'])->toBe(3)->and($dados['concluidosNoPrazo'])->toBe(2)->and($dados['slaPercentual'])->toBe(66.7);
});

it('sem concluídos o SLA e o tempo médio ficam vazios', function () {
    emAndamentoHa(1);

    $dados = $this->indicadores->para($this->gestor);

    expect($dados['slaPercentual'])->toBeNull()->and($dados['tempoMedioHoras'])->toBeNull()
        ->and($dados['atendimentoPorCategoria'])->toBeEmpty();
});

it('chamados em andamento não entram no SLA', function () {
    concluidoHa(5, 10);
    emAndamentoHa(10);   // vencido, mas não concluído

    expect($this->indicadores->para($this->gestor)['slaPercentual'])->toBe(100.0);
});

it('calcula o tempo médio e o SLA por categoria, do mais demorado para o mais rápido', function () {
    $hidraulica = Categoria::factory()->create(['nome' => 'Hidráulica']);
    $eletrica = Categoria::factory()->create(['nome' => 'Elétrica']);

    concluidoHa(6, 10, sla: 48, extra: ['categoria_id' => $eletrica->id]);
    concluidoHa(6, 20, sla: 48, extra: ['categoria_id' => $eletrica->id]);        // média 15 h, 100% no prazo
    concluidoHa(6, 50, sla: 48, extra: ['categoria_id' => $hidraulica->id]);      // 50 h, atrasado

    $linhas = $this->indicadores->para($this->gestor)['atendimentoPorCategoria'];

    expect($linhas->pluck('nome')->all())->toBe(['Hidráulica', 'Elétrica'])
        ->and($linhas[0]->horas)->toBe(50.0)->and($linhas[0]->percentual)->toBe(0.0)->and($linhas[0]->total)->toBe(1)
        ->and($linhas[1]->horas)->toBe(15.0)->and($linhas[1]->percentual)->toBe(100.0)->and($linhas[1]->total)->toBe(2);
});

it('o atendimento por categoria segue o período e o empreendimento', function () {
    $outra = Categoria::factory()->create(['nome' => 'Pintura']);
    concluidoHa(2, 10);                                                              // dentro dos 7 dias, Alfa
    concluidoHa(30, 10, extra: ['categoria_id' => $outra->id]);                      // fora dos 7 dias
    concluidoHa(2, 10, extra: ['unidade_id' => $this->unidadeB->id]);                // outro empreendimento

    $dados = $this->indicadores->para($this->gestor, FiltroPainel::criar('7', null, null, $this->empA->id));

    expect($dados['atendimentoPorCategoria'])->toHaveCount(1)
        ->and($dados['atendimentoPorCategoria']->sum('total'))->toBe(1)
        ->and($dados['concluidos'])->toBe(1);
});

it('o técnico só tem SLA e atendimento dos chamados da equipe dele', function () {
    $minha = Equipe::factory()->create();
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $minha->id]);

    concluidoHa(5, 10, sla: 48, extra: ['equipe_id' => $minha->id]);    // dentro do prazo
    concluidoHa(5, 60, sla: 48);                                         // de outra equipe, atrasado

    $dados = $this->indicadores->para($tecnico);

    expect($dados['concluidos'])->toBe(1)->and($dados['slaPercentual'])->toBe(100.0)
        ->and($dados['atendimentoPorCategoria'])->toHaveCount(1)
        ->and($dados['tempoMedioHoras'])->toBe(10.0);
});

// Indicadores: carga por equipe ----------------------------------------------------------------------------------

it('conta os chamados em andamento por equipe, com vencidos, equipes zeradas e "sem equipe"', function () {
    $alfa = Equipe::factory()->create(['nome' => 'Alfa']);
    $beta = Equipe::factory()->create(['nome' => 'Beta']);
    $gama = Equipe::factory()->create(['nome' => 'Gama']);

    emAndamentoHa(1, ['equipe_id' => $alfa->id]);
    emAndamentoHa(1, ['equipe_id' => $alfa->id]);
    emAndamentoHa(10, ['equipe_id' => $alfa->id]);     // vencido
    emAndamentoHa(1, ['equipe_id' => $beta->id]);
    emAndamentoHa(1);                                   // sem equipe
    concluidoHa(3, 5, extra: ['equipe_id' => $gama->id]);   // concluído não é carga

    $carga = $this->indicadores->para($this->gestor)['cargaPorEquipe']->keyBy('nome');

    expect($carga->keys()->sort()->values()->all())->toBe(['Alfa', 'Beta', 'Gama', 'Sem equipe'])
        ->and($carga['Alfa']['abertos'])->toBe(3)->and($carga['Alfa']['vencidos'])->toBe(1)
        ->and($carga['Beta']['abertos'])->toBe(1)->and($carga['Beta']['vencidos'])->toBe(0)
        ->and($carga['Gama']['abertos'])->toBe(0)
        ->and($carga['Sem equipe']['abertos'])->toBe(1)
        ->and($carga['Alfa']['percentual'])->toBe(60.0)
        ->and($carga['Alfa']['largura'])->toBe(100.0);
});

it('marca como sobrecarregada a equipe acima de 25% da média', function () {
    $alfa = Equipe::factory()->create(['nome' => 'Alfa']);
    $beta = Equipe::factory()->create(['nome' => 'Beta']);
    $gama = Equipe::factory()->create(['nome' => 'Gama']);

    foreach (range(1, 4) as $i) {
        emAndamentoHa(1, ['equipe_id' => $alfa->id]);   // média = (4+1+1)/3 = 2; limite = 2,5
    }
    emAndamentoHa(1, ['equipe_id' => $beta->id]);
    emAndamentoHa(1, ['equipe_id' => $gama->id]);

    $carga = $this->indicadores->para($this->gestor)['cargaPorEquipe']->keyBy('nome');

    expect($carga['Alfa']['sobrecarregada'])->toBeTrue()
        ->and($carga['Beta']['sobrecarregada'])->toBeFalse()
        ->and($carga['Gama']['sobrecarregada'])->toBeFalse();
});

it('com carga igual ninguém é sobrecarregado e sem chamados não há divisão por zero', function () {
    $alfa = Equipe::factory()->create();
    $beta = Equipe::factory()->create();

    expect($this->indicadores->para($this->gestor)['cargaPorEquipe']->pluck('percentual')->all())->toBe([0.0, 0.0]);

    emAndamentoHa(1, ['equipe_id' => $alfa->id]);
    emAndamentoHa(1, ['equipe_id' => $beta->id]);
    $carga = $this->indicadores->para($this->gestor)['cargaPorEquipe'];

    expect($carga->where('sobrecarregada', true))->toBeEmpty()->and($carga->first()['percentual'])->toBe(50.0);
});

it('a carga ignora o período mas respeita o empreendimento', function () {
    $alfa = Equipe::factory()->create(['nome' => 'Alfa']);

    emAndamentoHa(1, ['equipe_id' => $alfa->id]);
    emAndamentoHa(40, ['equipe_id' => $alfa->id]);                                           // fora dos 7 dias
    emAndamentoHa(1, ['equipe_id' => $alfa->id, 'unidade_id' => $this->unidadeB->id]);       // outro empreendimento

    $total = fn (FiltroPainel $f) => $this->indicadores->para($this->gestor, $f)['cargaPorEquipe']->firstWhere('nome', 'Alfa')['abertos'];

    expect($total(FiltroPainel::criar('7')))->toBe(3)
        ->and($total(FiltroPainel::criar('7', null, null, $this->empA->id)))->toBe(2);
});

it('o técnico só vê a própria equipe na carga, e nunca "Sem equipe"', function () {
    $minha = Equipe::factory()->create(['nome' => 'Minha']);
    $outra = Equipe::factory()->create(['nome' => 'Outra']);
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $minha->id]);

    emAndamentoHa(1, ['equipe_id' => $minha->id]);
    emAndamentoHa(1, ['equipe_id' => $outra->id]);
    emAndamentoHa(1);

    $carga = $this->indicadores->para($tecnico)['cargaPorEquipe'];

    expect($carga)->toHaveCount(1)
        ->and($carga->first()['nome'])->toBe('Minha')->and($carga->first()['abertos'])->toBe(1)
        ->and($carga->first()['sobrecarregada'])->toBeFalse();
});

it('o técnico sem equipe não vê carga nenhuma', function () {
    Equipe::factory()->create();
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => null]);
    emAndamentoHa(1);

    expect($this->indicadores->para($tecnico)['cargaPorEquipe'])->toBeEmpty();
});

// Painel (Livewire) ----------------------------------------------------------------------------------------------

it('o painel mostra a comparação quando há período anterior e esconde quando não há', function () {
    emAndamentoHa(1);
    emAndamentoHa(10);

    Livewire::actingAs($this->gestor)->test(Painel::class)
        ->assertDontSee('contra o período anterior')
        ->set('periodo', '7')
        ->assertSee('Estável contra o período anterior')
        ->assertSee('Comparação com o período anterior (de 23/02/2026 a 02/03/2026)')
        ->set('periodo', 'personalizado')->set('de', '2026-03-01')
        ->assertDontSee('contra o período anterior')
        ->assertSee('Sem período anterior comparável');
});

it('o painel mostra SLA, atendimento por categoria e carga por equipe', function () {
    $equipe = Equipe::factory()->create(['nome' => 'Equipe Horizonte']);
    $cat = Categoria::factory()->create(['nome' => 'Esquadrias']);
    concluidoHa(4, 10, sla: 48, extra: ['categoria_id' => $cat->id]);
    emAndamentoHa(1, ['equipe_id' => $equipe->id]);

    Livewire::actingAs($this->gestor)->test(Painel::class)
        ->assertSee('Cumprimento do SLA')->assertSee('100,0%')->assertSee('1 de 1 concluídos dentro do prazo')
        ->assertSee('Esquadrias')->assertSee('10,0 h')
        ->assertSee('Equipe Horizonte')->assertSee('1 chamado');
});

it('o painel sem concluídos mostra traço no SLA e avisa nas tabelas', function () {
    Livewire::actingAs($this->gestor)->test(Painel::class)
        ->assertSee('Sem chamados concluídos para calcular')
        ->assertSee('Nenhum chamado concluído')
        ->assertSee('Nenhuma equipe para mostrar');
});

it('o painel do técnico mostra só a equipe dele', function () {
    $minha = Equipe::factory()->create(['nome' => 'Equipe Minha']);
    Equipe::factory()->create(['nome' => 'Equipe Alheia']);
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $minha->id]);

    Livewire::actingAs($tecnico)->test(Painel::class)
        ->assertSee('Equipe Minha')->assertDontSee('Equipe Alheia');
});

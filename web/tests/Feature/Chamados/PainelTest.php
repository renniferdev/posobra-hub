<?php

use App\Livewire\Painel;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\User;
use App\Services\Painel\Indicadores;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-03-10 12:00:00');
    $this->gestor = User::factory()->gestor()->create();
    $this->indicadores = app(Indicadores::class);
});

afterEach(fn () => Carbon::setTestNow());

it('conta chamados em andamento, vencidos e concluídos', function () {
    Chamado::factory()->count(2)->create();                       // em andamento, no prazo
    Chamado::factory()->vencido()->create();                      // em andamento e vencido
    Chamado::factory()->concluido()->create();                    // concluído agora há pouco
    Chamado::factory()->concluido()->create(['concluido_em' => now()->subDays(40)]); // concluído fora da janela de 30 dias

    $dados = $this->indicadores->para($this->gestor);

    expect($dados['abertos'])->toBe(3)
        ->and($dados['vencidos'])->toBe(1)
        ->and($dados['concluidos'])->toBe(1);
});

it('calcula o tempo médio de atendimento em horas', function () {
    $abertura = now()->subDays(3);
    Chamado::factory()->create(['status' => 'concluido', 'aberto_em' => $abertura, 'prazo_sla_em' => $abertura->copy()->addDays(5), 'concluido_em' => $abertura->copy()->addHours(10)]);
    Chamado::factory()->create(['status' => 'concluido', 'aberto_em' => $abertura, 'prazo_sla_em' => $abertura->copy()->addDays(5), 'concluido_em' => $abertura->copy()->addHours(20)]);

    expect($this->indicadores->para($this->gestor)['tempoMedioHoras'])->toBe(15.0);
});

it('sem chamados concluídos o tempo médio fica vazio', function () {
    expect($this->indicadores->para($this->gestor)['tempoMedioHoras'])->toBeNull();
});

it('agrupa os chamados por status, categoria e empreendimento', function () {
    Chamado::factory()->count(3)->create();
    Chamado::factory()->concluido()->create();

    $dados = $this->indicadores->para($this->gestor);
    $porStatus = $dados['porStatus']->pluck('total', 'rotulo');

    expect($porStatus['Aberto'])->toBe(3)
        ->and($porStatus['Concluído'])->toBe(1)
        ->and($dados['porCategoria']->sum('total'))->toBe(4)
        ->and($dados['porEmpreendimento']->sum('total'))->toBe(4)
        ->and($dados['porSemana'])->toHaveCount(8)
        ->and($dados['porSemana']->sum('total'))->toBe(4);
});

it('lista os chamados que vencem nas próximas 24 horas, do mais próximo ao mais distante', function () {
    $depois = Chamado::factory()->create(['prazo_sla_em' => now()->addHours(20)]);
    $antes = Chamado::factory()->create(['prazo_sla_em' => now()->addHours(2)]);
    Chamado::factory()->create(['prazo_sla_em' => now()->addDays(5)]);   // longe demais
    Chamado::factory()->vencido()->create();                             // já vencido não entra

    expect($this->indicadores->para($this->gestor)['vencendo']->pluck('id')->all())->toBe([$antes->id, $depois->id]);
});

it('o painel do técnico considera só os chamados da equipe dele', function () {
    $equipe = Equipe::factory()->create();
    $tecnico = User::factory()->tecnico()->create(['equipe_id' => $equipe->id]);

    Chamado::factory()->count(2)->create(['equipe_id' => $equipe->id]);
    Chamado::factory()->count(5)->create(); // de outras equipes

    expect($this->indicadores->para($tecnico)['abertos'])->toBe(2)
        ->and($this->indicadores->para($this->gestor)['abertos'])->toBe(7);
});

it('mostra o painel para cada perfil', function (string $perfil) {
    Chamado::factory()->create();

    $this->actingAs(User::factory()->{$perfil}()->create());

    Livewire::test(Painel::class)->assertOk()->assertSee('Chamados em andamento');
})->with(['gestor', 'atendente', 'tecnico']);

it('mostra estado vazio quando não há chamados', function () {
    Livewire::actingAs($this->gestor)->test(Painel::class)->assertSee('Ainda não há chamados para mostrar');
});

it('o painel está na página inicial depois do login', function () {
    $this->actingAs($this->gestor)->get('/')->assertRedirect('/painel');
    $this->actingAs($this->gestor)->get('/painel')->assertOk()->assertSee('Vencendo nas próximas 24 horas');
});

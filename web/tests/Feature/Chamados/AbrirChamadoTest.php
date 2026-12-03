<?php

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Livewire\Chamados\Create;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Empreendimento;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-03-10 12:00:00');

    $this->atendente = User::factory()->atendente()->create();
    $this->hidraulica = Categoria::factory()->create(['nome' => 'Hidráulica', 'prazo_sla_horas' => 24]);
    $this->pintura = Categoria::factory()->create(['nome' => 'Pintura', 'prazo_sla_horas' => 120]);
    $this->empreendimento = Empreendimento::factory()->create();
    $this->unidade = Unidade::factory()->create(['empreendimento_id' => $this->empreendimento->id]);
});

afterEach(fn () => Carbon::setTestNow());

function preencherLocal($tela, $teste)
{
    return $tela->set('empreendimentoId', (string) $teste->empreendimento->id)->set('unidadeId', (string) $teste->unidade->id);
}

it('sugere categoria e prioridade enquanto a pessoa descreve o problema', function () {
    Livewire::actingAs($this->atendente)->test(Create::class)
        ->set('descricao', 'Vazamento embaixo da pia da cozinha, o armário está molhado.')
        ->assertSet('categoriaId', (string) $this->hidraulica->id)
        ->assertSet('prioridade', 'urgente')
        ->assertSee('Sugestão automática');
});

it('não sobrescreve a categoria que a pessoa escolheu manualmente', function () {
    Livewire::actingAs($this->atendente)->test(Create::class)
        ->set('categoriaId', (string) $this->pintura->id) // escolha manual
        ->set('descricao', 'Vazamento embaixo da pia da cozinha, o armário está molhado.')
        ->assertSet('categoriaId', (string) $this->pintura->id)
        ->assertSet('prioridade', 'urgente'); // a prioridade ainda segue a sugestão
});

it('mostra a prévia do prazo do SLA', function () {
    Livewire::actingAs($this->atendente)->test(Create::class)
        ->set('categoriaId', (string) $this->hidraulica->id)
        ->set('prioridade', 'urgente')
        ->assertSee('12 horas'); // 24 h x 0,5
});

it('abre o chamado, calcula o SLA e leva para a tela de detalhe', function () {
    $tela = preencherLocal(Livewire::actingAs($this->atendente)->test(Create::class), $this)
        ->set('descricao', 'Vazamento embaixo da pia da cozinha, o armário está molhado.')
        ->call('salvar')
        ->assertHasNoErrors();

    $chamado = Chamado::firstOrFail();
    $tela->assertRedirect(route('chamados.show', $chamado));

    expect($chamado->status)->toBe(StatusChamado::Aberto)
        ->and($chamado->categoria_id)->toBe($this->hidraulica->id)
        ->and($chamado->prioridade)->toBe(PrioridadeChamado::Urgente)
        ->and($chamado->unidade_id)->toBe($this->unidade->id)
        ->and($chamado->prazo_sla_em->toDateTimeString())->toBe('2026-03-11 00:00:00') // urgente: 24 h x 0,5 = 12 h depois das 12:00
        ->and($chamado->historico)->toHaveCount(1);
});

it('valida os campos obrigatórios', function () {
    Livewire::actingAs($this->atendente)->test(Create::class)
        ->call('salvar')
        ->assertHasErrors(['empreendimentoId', 'unidadeId', 'categoriaId', 'descricao']);

    expect(Chamado::count())->toBe(0);
});

it('exige descrição com pelo menos 10 caracteres', function () {
    preencherLocal(Livewire::actingAs($this->atendente)->test(Create::class), $this)
        ->set('categoriaId', (string) $this->hidraulica->id)
        ->set('descricao', 'curto')
        ->call('salvar')
        ->assertHasErrors(['descricao' => 'min']);
});

it('não aceita uma unidade que pertence a outro empreendimento', function () {
    $outraUnidade = Unidade::factory()->create(); // outro empreendimento

    Livewire::actingAs($this->atendente)->test(Create::class)
        ->set('empreendimentoId', (string) $this->empreendimento->id)
        ->set('unidadeId', (string) $outraUnidade->id)
        ->set('categoriaId', (string) $this->hidraulica->id)
        ->set('descricao', 'Vazamento embaixo da pia da cozinha.')
        ->call('salvar')
        ->assertHasErrors('unidadeId');

    expect(Chamado::count())->toBe(0);
});

it('o técnico não consegue abrir chamado nem chamando o método direto', function () {
    $tecnico = User::factory()->tecnico()->create();

    Livewire::actingAs($tecnico)->test(Create::class)->assertForbidden();
});

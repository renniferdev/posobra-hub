<?php

use App\Enums\Perfil;
use App\Exceptions\RegraDeUsuarioException;
use App\Livewire\Usuarios\Form;
use App\Livewire\Usuarios\Index;
use App\Models\AuditoriaUsuario;
use App\Models\Chamado;
use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.demo' => false]);
    $this->gestor = User::factory()->gestor()->create();
    $this->alvo = User::factory()->atendente()->create(['name' => 'Funcionario Que Saiu']);
});

function desativarPelaTela($ator, $alvo, string $motivo = 'Desligamento da empresa')
{
    return Livewire::actingAs($ator)->test(Index::class)
        ->call('pedirDesativacao', $alvo->id)->set('motivo', $motivo)->call('confirmarDesativacao');
}

it('desativa registrando quem, quando e o motivo, e encerra as sessões', function () {
    DB::table('sessions')->insert(['id' => 'sessao-alvo', 'user_id' => $this->alvo->id, 'payload' => '', 'last_activity' => time()]);
    $tokenAntigo = $this->alvo->remember_token;

    desativarPelaTela($this->gestor, $this->alvo)->assertHasNoErrors()->assertSee('desativado');

    $this->alvo->refresh();
    expect($this->alvo->ativo)->toBeFalse()
        ->and($this->alvo->desativado_por)->toBe($this->gestor->id)
        ->and($this->alvo->desativado_em)->not->toBeNull()
        ->and($this->alvo->motivo_desativacao)->toBe('Desligamento da empresa')
        ->and($this->alvo->remember_token)->not->toBe($tokenAntigo)
        ->and(DB::table('sessions')->where('user_id', $this->alvo->id)->exists())->toBeFalse()
        ->and(User::count())->toBe(2); // nada foi excluído

    $registro = AuditoriaUsuario::where('acao', 'desativado')->sole();
    expect($registro->ator_id)->toBe($this->gestor->id)->and($registro->alvo_id)->toBe($this->alvo->id)
        ->and($registro->detalhes)->toBe(['motivo' => 'Desligamento da empresa'])->and($registro->created_at)->not->toBeNull();
});

it('exige o motivo da desativação', function () {
    desativarPelaTela($this->gestor, $this->alvo, '')->assertHasErrors('motivo')->assertSee('Informe o motivo');

    expect($this->alvo->fresh()->ativo)->toBeTrue();
});

it('o nome do usuário desativado continua no histórico dos chamados', function () {
    $chamado = Chamado::factory()->create();
    $chamado->historico()->create(['usuario_id' => $this->alvo->id, 'acao' => 'observacao', 'observacao' => 'Visitei a obra e conferi o reparo.', 'criado_em' => now()]);

    desativarPelaTela($this->gestor, $this->alvo);

    $this->actingAs($this->gestor)->get(route('chamados.show', $chamado))->assertOk()->assertSee('Funcionario Que Saiu');
});

it('reativa e limpa os dados da desativação, registrando na auditoria', function () {
    desativarPelaTela($this->gestor, $this->alvo);

    Livewire::actingAs($this->gestor)->test(Index::class)->set('situacao', 'desativados')->call('reativar', $this->alvo->id);

    $this->alvo->refresh();
    expect($this->alvo->ativo)->toBeTrue()->and($this->alvo->desativado_por)->toBeNull()->and($this->alvo->motivo_desativacao)->toBeNull()
        ->and(AuditoriaUsuario::where('acao', 'reativado')->count())->toBe(1);
});

// Travas de segurança ------------------------------------------------------------------------------------------

it('o gestor não desativa a si mesmo', function () {
    User::factory()->gestor()->create(); // existe outro gestor: a trava aqui é a de "si mesmo"

    desativarPelaTela($this->gestor, $this->gestor)->assertSee('Você não pode desativar a si mesmo');

    expect($this->gestor->fresh()->ativo)->toBeTrue();
});

it('a lista não oferece o botão Desativar para o próprio gestor', function () {
    Livewire::actingAs($this->gestor)->test(Index::class)
        ->assertSee('(você)')
        ->assertSeeHtml("pedirDesativacao({$this->alvo->id})")
        ->assertDontSeeHtml("pedirDesativacao({$this->gestor->id})");
});

it('o gestor não rebaixa o próprio perfil', function () {
    Livewire::actingAs($this->gestor)->test(Form::class, ['usuario' => $this->gestor])
        ->set('perfil', 'atendente')->call('salvar')->assertSee('Você não pode alterar o seu próprio perfil');

    expect($this->gestor->fresh()->perfil->value)->toBe('gestor');
});

it('o sistema nunca fica sem gestor ativo: não desativa nem rebaixa o último', function () {
    $ultimo = $this->gestor;
    // Um gestor já desativado no banco (por exemplo, em outra aba) tenta agir: o único gestor ativo é o alvo.
    $ator = User::factory()->gestor()->desativado()->create();
    $servico = app(UsuarioService::class);

    expect(fn () => $servico->desativar($ator, $ultimo, 'Teste de trava'))->toThrow(RegraDeUsuarioException::class, 'pelo menos um gestor ativo');
    expect(fn () => $servico->atualizar($ator, $ultimo, ['name' => $ultimo->name, 'email' => $ultimo->email, 'perfil' => Perfil::Atendente, 'equipe_id' => null]))
        ->toThrow(RegraDeUsuarioException::class, 'pelo menos um gestor ativo');

    expect($ultimo->fresh()->ativo)->toBeTrue()->and($ultimo->fresh()->perfil->value)->toBe('gestor');
});

it('havendo outro gestor ativo, é permitido desativar um gestor', function () {
    $outro = User::factory()->gestor()->create();

    desativarPelaTela($this->gestor, $outro)->assertHasNoErrors();

    expect($outro->fresh()->ativo)->toBeFalse();
});

it('o atendente e o técnico não desativam ninguém (403)', function () {
    foreach ([User::factory()->atendente()->create(), User::factory()->tecnico()->create()] as $intruso) {
        Livewire::actingAs($intruso)->test(Index::class)->assertForbidden();
    }

    expect($this->alvo->fresh()->ativo)->toBeTrue();
});

// Auditoria ----------------------------------------------------------------------------------------------------

it('a tela de auditoria mostra quem, o quê e quando', function () {
    Livewire::actingAs($this->gestor)->test(Form::class, ['usuario' => $this->alvo])->set('perfil', 'gestor')->call('salvar');
    desativarPelaTela($this->gestor, User::factory()->create(['name' => 'Alvo Dois']), 'Mudou de setor');

    $this->actingAs($this->gestor)->get(route('usuarios.auditoria'))
        ->assertOk()->assertSee('Perfil alterado')->assertSee('Atendente → Gestor')->assertSee('Usuário desativado')
        ->assertSee('Motivo: Mudou de setor')->assertSee($this->gestor->name)->assertSee('Alvo Dois')->assertSee(now()->format('d/m/Y'));
});

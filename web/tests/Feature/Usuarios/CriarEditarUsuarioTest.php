<?php

use App\Enums\Perfil;
use App\Livewire\Usuarios\Form;
use App\Livewire\Usuarios\Index;
use App\Models\AuditoriaUsuario;
use App\Models\Equipe;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.demo' => false]);
    $this->gestor = User::factory()->gestor()->create();
    $this->equipe = Equipe::factory()->create();
});

function preencherUsuario($teste, array $d = [])
{
    $d += ['name' => 'Novo Usuario', 'email' => 'novo@exemplo.test', 'perfil' => 'atendente', 'equipeId' => '', 'senha' => 'Senha1234', 'senha_confirmation' => 'Senha1234'];

    foreach ($d as $campo => $valor) {
        $teste->set($campo, $valor);
    }

    return $teste;
}

// Criação ------------------------------------------------------------------------------------------------------

it('cria usuário de cada perfil, com a senha só em hash e troca obrigatória', function (string $perfil) {
    $equipe = $perfil === 'tecnico' ? (string) $this->equipe->id : '';

    preencherUsuario(Livewire::actingAs($this->gestor)->test(Form::class), ['perfil' => $perfil, 'equipeId' => $equipe])
        ->call('salvar')
        ->assertHasNoErrors()
        ->assertRedirect(route('usuarios.index'));

    $novo = User::firstWhere('email', 'novo@exemplo.test');

    expect($novo->perfil)->toBe(Perfil::from($perfil))
        ->and($novo->ativo)->toBeTrue()
        ->and($novo->deve_trocar_senha)->toBeFalse()
        ->and($novo->criado_por)->toBe($this->gestor->id)
        ->and($novo->password)->not->toBe('Senha1234')
        ->and(Hash::check('Senha1234', $novo->password))->toBeTrue();
})->with(['gestor', 'atendente', 'tecnico']);

it('o gestor pode criar outro gestor', function () {
    preencherUsuario(Livewire::actingAs($this->gestor)->test(Form::class), ['perfil' => 'gestor'])->call('salvar')->assertHasNoErrors();

    expect(User::where('perfil', Perfil::Gestor)->count())->toBe(2);
});

it('exige equipe para técnico e aceita sem equipe nos outros perfis', function () {
    preencherUsuario(Livewire::actingAs($this->gestor)->test(Form::class), ['perfil' => 'tecnico', 'equipeId' => ''])
        ->call('salvar')
        ->assertHasErrors('equipeId')
        ->assertSee('Escolha a equipe do técnico.');

    expect(User::where('email', 'novo@exemplo.test')->exists())->toBeFalse();

    preencherUsuario(Livewire::actingAs($this->gestor)->test(Form::class), ['perfil' => 'atendente', 'equipeId' => ''])
        ->call('salvar')->assertHasNoErrors();
});

it('rejeita e-mail duplicado', function () {
    User::factory()->create(['email' => 'novo@exemplo.test']);

    preencherUsuario(Livewire::actingAs($this->gestor)->test(Form::class), ['email' => 'novo@exemplo.test'])
        ->call('salvar')->assertHasErrors('email')->assertSee('Já existe um usuário com este e-mail.');
});

it('valida a senha: mínimo 8, letras e números, e confirmação', function (string $senha, string $confirmacao, string $mensagem) {
    preencherUsuario(Livewire::actingAs($this->gestor)->test(Form::class), ['senha' => $senha, 'senha_confirmation' => $confirmacao])
        ->call('salvar')->assertHasErrors('senha')->assertSee($mensagem);

    expect(User::where('email', 'novo@exemplo.test')->exists())->toBeFalse();
})->with([
    'curta' => ['Ab12', 'Ab12', 'pelo menos 8 caracteres'],
    'sem número' => ['SomenteLetras', 'SomenteLetras', 'pelo menos um número'],
    'sem letra' => ['12345678', '12345678', 'pelo menos uma letra'],
    'confirmação diferente' => ['Senha1234', 'Senha9999', 'A confirmação não é igual'],
]);

it('exige nome, e-mail e senha', function () {
    Livewire::actingAs($this->gestor)->test(Form::class)->set('perfil', 'atendente')->call('salvar')
        ->assertHasErrors(['name', 'email', 'senha']);
});

// Edição -------------------------------------------------------------------------------------------------------

it('edita nome, e-mail, perfil e equipe e registra a mudança de perfil', function () {
    $alvo = User::factory()->atendente()->create();

    Livewire::actingAs($this->gestor)->test(Form::class, ['usuario' => $alvo])
        ->assertSet('email', $alvo->email)
        ->set('name', 'Nome Novo')->set('email', 'Outro@Exemplo.test')->set('perfil', 'tecnico')->set('equipeId', (string) $this->equipe->id)
        ->call('salvar')->assertHasNoErrors();

    $alvo->refresh();
    expect($alvo->name)->toBe('Nome Novo')->and($alvo->email)->toBe('outro@exemplo.test')
        ->and($alvo->perfil)->toBe(Perfil::Tecnico)->and($alvo->equipe_id)->toBe($this->equipe->id);

    $perfil = AuditoriaUsuario::where('acao', 'perfil_alterado')->sole();
    expect($perfil->detalhes)->toBe(['de' => 'Atendente', 'para' => 'Técnico'])
        ->and($perfil->ator_id)->toBe($this->gestor->id)->and($perfil->alvo_id)->toBe($alvo->id);
});

it('editar sem trocar o e-mail não conta como duplicado', function () {
    $alvo = User::factory()->atendente()->create();

    Livewire::actingAs($this->gestor)->test(Form::class, ['usuario' => $alvo])
        ->set('name', 'So o nome')->call('salvar')->assertHasNoErrors();
});

it('redefine a senha, exige troca no próximo login, encerra sessões e audita sem gravar a senha', function () {
    $alvo = User::factory()->atendente()->create();
    DB::table('sessions')->insert(['id' => 'sessao-do-alvo', 'user_id' => $alvo->id, 'payload' => '', 'last_activity' => time()]);

    Livewire::actingAs($this->gestor)->test(Form::class, ['usuario' => $alvo])
        ->set('nova_senha', 'Provisoria99')->set('nova_senha_confirmation', 'Provisoria99')
        ->call('redefinirSenha')
        ->assertHasNoErrors()
        ->assertSet('nova_senha', '')            // a senha nunca volta para a tela
        ->assertSet('nova_senha_confirmation', '');

    $alvo->refresh();
    expect(Hash::check('Provisoria99', $alvo->password))->toBeTrue()
        ->and($alvo->deve_trocar_senha)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $alvo->id)->exists())->toBeFalse();

    $registro = AuditoriaUsuario::where('acao', 'senha_redefinida')->sole();
    expect($registro->detalhes)->toBeNull()->and(json_encode($registro->getAttributes()))->not->toContain('Provisoria99');
});

it('a redefinição valida a senha em português', function () {
    $alvo = User::factory()->create();

    Livewire::actingAs($this->gestor)->test(Form::class, ['usuario' => $alvo])
        ->set('nova_senha', 'abc')->set('nova_senha_confirmation', 'abc')
        ->call('redefinirSenha')->assertHasErrors('nova_senha')->assertSee('pelo menos 8 caracteres');
});

// Lista --------------------------------------------------------------------------------------------------------

it('a lista busca por nome ou e-mail e filtra por perfil, equipe e situação', function () {
    User::factory()->atendente()->create(['name' => 'Maria Busca', 'email' => 'maria@exemplo.test']);
    User::factory()->tecnico()->create(['name' => 'Tecnico Da Equipe', 'equipe_id' => $this->equipe->id]);
    User::factory()->atendente()->desativado()->create(['name' => 'Pessoa Inativa']);

    $tela = Livewire::actingAs($this->gestor)->test(Index::class)
        ->assertSee('Maria Busca')->assertDontSee('Pessoa Inativa'); // desativados ficam ocultos por padrão

    $tela->set('busca', 'maria@exemplo')->assertSee('Maria Busca')->assertDontSee('Tecnico Da Equipe');
    $tela->set('busca', 'Tecnico Da')->assertSee('Tecnico Da Equipe')->assertDontSee('Maria Busca');
    $tela->set('busca', '')->set('perfil', 'tecnico')->assertSee('Tecnico Da Equipe')->assertDontSee('Maria Busca');
    $tela->set('perfil', '')->set('equipe', (string) $this->equipe->id)->assertSee('Tecnico Da Equipe')->assertDontSee('Maria Busca');
    $tela->set('equipe', '')->set('situacao', 'desativados')->assertSee('Pessoa Inativa')->assertDontSee('Maria Busca');
    $tela->set('situacao', 'todos')->assertSee('Pessoa Inativa')->assertSee('Maria Busca');
});

it('a lista pagina de 10 em 10', function () {
    User::factory()->count(12)->atendente()->create();

    Livewire::actingAs($this->gestor)->test(Index::class)->assertViewHas('usuarios', fn ($p) => $p->count() === 10 && $p->total() === 13);
});

<?php

use App\Livewire\Clientes\Form;
use App\Models\Cliente;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->gestor = User::factory()->gestor()->create();
    $this->atendente = User::factory()->atendente()->create();
    $this->tecnico = User::factory()->tecnico()->create();
});

function preencherCliente($teste, array $dados = [])
{
    $dados += ['nome' => 'Maria Souza', 'cpf' => '529.982.247-25', 'email' => 'maria@exemplo.test', 'telefone' => '(31) 91234-5678'];

    return $teste->set('nome', $dados['nome'])->set('cpf', $dados['cpf'])->set('email', $dados['email'])->set('telefone', $dados['telefone']);
}

// Criar e editar -----------------------------------------------------------------------------------------------

it('gestor e atendente cadastram cliente, gravando CPF e telefone só com dígitos', function (string $perfil) {
    preencherCliente(Livewire::actingAs($this->{$perfil})->test(Form::class))
        ->call('salvar')
        ->assertHasNoErrors()
        ->assertRedirect(route('clientes.index'));

    $cliente = Cliente::firstWhere('email', 'maria@exemplo.test');

    expect($cliente->cpf)->toBe('52998224725')
        ->and($cliente->telefone)->toBe('31912345678')
        ->and($cliente->cpf_formatado)->toBe('529.982.247-25')
        ->and($cliente->telefone_formatado)->toBe('(31) 91234-5678')
        ->and($cliente->ativo)->toBeTrue();
})->with(['gestor', 'atendente']);

it('guarda o e-mail em minúsculas', function () {
    preencherCliente(Livewire::actingAs($this->gestor)->test(Form::class), ['email' => '  Maria@Exemplo.TEST '])
        ->call('salvar')->assertHasNoErrors();

    expect(Cliente::firstWhere('nome', 'Maria Souza')->email)->toBe('maria@exemplo.test');
});

it('gestor e atendente editam um cliente, e a tela já vem preenchida com máscara', function (string $perfil) {
    $cliente = Cliente::factory()->create(['cpf' => '52998224725', 'telefone' => '31912345678', 'email' => 'antigo@exemplo.test']);

    $tela = Livewire::actingAs($this->{$perfil})->test(Form::class, ['cliente' => $cliente])
        ->assertSet('cpf', '529.982.247-25')
        ->assertSet('telefone', '(31) 91234-5678');

    $tela->set('nome', 'Nome Novo')->set('email', 'novo@exemplo.test')->call('salvar')->assertHasNoErrors();

    expect($cliente->fresh())->nome->toBe('Nome Novo')->email->toBe('novo@exemplo.test');
})->with(['gestor', 'atendente']);

it('o técnico não cria nem edita cliente (403)', function () {
    $cliente = Cliente::factory()->create();

    Livewire::actingAs($this->tecnico)->test(Form::class)->assertForbidden();
    Livewire::actingAs($this->tecnico)->test(Form::class, ['cliente' => $cliente])->assertForbidden();
});

// Validações ---------------------------------------------------------------------------------------------------

it('rejeita CPF inválido', function (string $cpf) {
    preencherCliente(Livewire::actingAs($this->gestor)->test(Form::class), ['cpf' => $cpf])
        ->call('salvar')
        ->assertHasErrors('cpf')
        ->assertSee('Informe um CPF válido.');

    expect(Cliente::count())->toBe(0);
})->with(['dígito errado' => ['529.982.247-26'], 'todos iguais' => ['111.111.111-11'], 'curto' => ['123']]);

it('rejeita CPF duplicado, mesmo digitado com outra máscara', function () {
    Cliente::factory()->create(['cpf' => '52998224725']);

    preencherCliente(Livewire::actingAs($this->gestor)->test(Form::class), ['cpf' => '529.982.247-25'])
        ->call('salvar')
        ->assertHasErrors('cpf')
        ->assertSee('Já existe um cliente com este CPF.');
});

it('rejeita e-mail inválido ou duplicado', function () {
    Cliente::factory()->create(['email' => 'maria@exemplo.test']);

    preencherCliente(Livewire::actingAs($this->gestor)->test(Form::class))
        ->call('salvar')->assertHasErrors('email')->assertSee('Já existe um cliente com este e-mail.');

    preencherCliente(Livewire::actingAs($this->gestor)->test(Form::class), ['email' => 'isso-nao-e-email'])
        ->call('salvar')->assertHasErrors('email')->assertSee('Informe um e-mail válido.');
});

it('ao editar, o próprio CPF e e-mail não contam como duplicados', function () {
    $cliente = Cliente::factory()->create(['cpf' => '52998224725', 'email' => 'maria@exemplo.test']);

    Livewire::actingAs($this->gestor)->test(Form::class, ['cliente' => $cliente])
        ->set('nome', 'Maria Editada')
        ->call('salvar')
        ->assertHasNoErrors();
});

it('exige telefone com DDD (10 ou 11 dígitos)', function (string $telefone, bool $valido) {
    $tela = preencherCliente(Livewire::actingAs($this->gestor)->test(Form::class), ['telefone' => $telefone])->call('salvar');

    $valido ? $tela->assertHasNoErrors() : $tela->assertHasErrors('telefone');
})->with([
    'celular com máscara' => ['(31) 91234-5678', true],
    'fixo' => ['(31) 3333-4444', true],
    'sem DDD (9 dígitos)' => ['912345678', false],
    'DDD inexistente (00)' => ['00912345678', false],
    'letras' => ['abc', false],
]);

it('exige os campos obrigatórios, com mensagens em português', function () {
    Livewire::actingAs($this->gestor)->test(Form::class)
        ->call('salvar')
        ->assertHasErrors(['nome', 'cpf', 'email', 'telefone'])
        ->assertSee('Preencha este campo.');
});

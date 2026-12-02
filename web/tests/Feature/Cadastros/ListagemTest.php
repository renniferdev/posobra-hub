<?php

use App\Livewire\Clientes\Index as ClientesIndex;
use App\Livewire\Empreendimentos\Index as EmpreendimentosIndex;
use App\Models\Cliente;
use App\Models\Empreendimento;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->atendente()->create());
});

it('busca empreendimentos por nome ou cidade', function () {
    Empreendimento::factory()->create(['nome' => 'Residencial Alfa', 'cidade' => 'Cidade Um']);
    Empreendimento::factory()->create(['nome' => 'Condomínio Beta', 'cidade' => 'Cidade Dois']);

    Livewire::test(EmpreendimentosIndex::class)
        ->assertSee('Residencial Alfa')->assertSee('Condomínio Beta')
        ->set('busca', 'Alfa')
        ->assertSee('Residencial Alfa')->assertDontSee('Condomínio Beta')
        ->set('busca', 'Dois')
        ->assertSee('Condomínio Beta')->assertDontSee('Residencial Alfa');
});

it('pagina empreendimentos de 10 em 10', function () {
    foreach (range(1, 12) as $n) {
        Empreendimento::factory()->create(['nome' => sprintf('Residencial %02d', $n)]);
    }

    Livewire::test(EmpreendimentosIndex::class)
        ->assertSee('Residencial 10')->assertDontSee('Residencial 11')
        ->call('gotoPage', 2)
        ->assertSee('Residencial 11')->assertDontSee('Residencial 01');
});

it('busca clientes por nome, e-mail e CPF (com ou sem pontuação)', function () {
    Cliente::factory()->create(['nome' => 'Maria Teste', 'cpf' => '11122233344', 'email' => 'maria@exemplo.test']);
    Cliente::factory()->create(['nome' => 'Joao Teste', 'cpf' => '55566677788', 'email' => 'joao@exemplo.test']);

    Livewire::test(ClientesIndex::class)
        ->set('busca', 'Maria')->assertSee('Maria Teste')->assertDontSee('Joao Teste')
        ->set('busca', 'joao@exemplo')->assertSee('Joao Teste')->assertDontSee('Maria Teste')
        ->set('busca', '111.222.333-44')->assertSee('Maria Teste')->assertDontSee('Joao Teste');
});

it('mostra o CPF formatado na tabela', function () {
    Cliente::factory()->create(['cpf' => '11122233344']);

    Livewire::test(ClientesIndex::class)->assertSee('111.222.333-44');
});

it('volta para a página 1 ao mudar a busca', function () {
    foreach (range(1, 12) as $n) {
        Cliente::factory()->create(['nome' => sprintf('Cliente %02d', $n)]);
    }

    Livewire::test(ClientesIndex::class)
        ->call('gotoPage', 2)
        ->set('busca', 'Cliente 01')
        ->assertSee('Cliente 01');
});

it('avisa quando a busca não encontra nada', function () {
    Livewire::test(ClientesIndex::class)
        ->set('busca', 'nao-existe-zzz')
        ->assertSee('Nenhum cliente encontrado.');
});

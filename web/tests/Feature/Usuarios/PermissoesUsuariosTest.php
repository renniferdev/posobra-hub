<?php

use App\Livewire\Usuarios\Form;
use App\Livewire\Usuarios\Index;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.demo' => false]);
    $this->gestor = User::factory()->gestor()->create();
    $this->atendente = User::factory()->atendente()->create();
    $this->tecnico = User::factory()->tecnico()->create();
    $this->alvo = User::factory()->atendente()->create();
});

it('só o gestor acessa as telas de usuários; os outros perfis recebem 403', function (string $rota) {
    $url = route($rota, ['usuario' => $this->alvo]);

    $this->actingAs($this->gestor)->get($url)->assertOk();
    $this->actingAs($this->atendente)->get($url)->assertForbidden();
    $this->actingAs($this->tecnico)->get($url)->assertForbidden();
})->with(['usuarios.index', 'usuarios.create', 'usuarios.edit', 'usuarios.auditoria']);

it('visitantes vão para o login', function () {
    $this->get(route('usuarios.index'))->assertRedirect('/login');
});

it('o item "Usuários" só aparece no menu do gestor', function () {
    $this->actingAs($this->gestor)->get(route('painel'))->assertSee('Administração')->assertSee('/usuarios', false);
    $this->actingAs($this->atendente)->get(route('painel'))->assertDontSee('Administração')->assertDontSee('/usuarios', false);
    $this->actingAs($this->tecnico)->get(route('painel'))->assertDontSee('Administração');
});

it('as ações dos componentes também são barradas para quem não é gestor', function () {
    Livewire::actingAs($this->atendente)->test(Index::class)->assertForbidden();
    Livewire::actingAs($this->tecnico)->test(Form::class)->assertForbidden();
    Livewire::actingAs($this->atendente)->test(Form::class, ['usuario' => $this->alvo])->assertForbidden();
});

it('a Policy libera tudo só para o gestor', function () {
    expect($this->gestor->can('viewAny', User::class))->toBeTrue()
        ->and($this->gestor->can('desativar', $this->alvo))->toBeTrue()
        ->and($this->atendente->can('viewAny', User::class))->toBeFalse()
        ->and($this->atendente->can('create', User::class))->toBeFalse()
        ->and($this->tecnico->can('update', $this->alvo))->toBeFalse()
        ->and($this->tecnico->can('desativar', $this->alvo))->toBeFalse();
});

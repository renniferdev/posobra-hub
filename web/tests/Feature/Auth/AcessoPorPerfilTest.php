<?php

use App\Models\User;

// Páginas só para gestor e atendente (cadastros).
dataset('paginas_de_cadastro', ['/empreendimentos', '/clientes']);

it('manda visitantes para o login em qualquer página protegida', function (string $pagina) {
    $this->get($pagina)->assertRedirect('/login');
})->with(['/painel', '/empreendimentos', '/clientes']);

it('libera o painel para os 3 perfis', function (string $perfil) {
    $usuario = User::factory()->{$perfil}()->create();

    $this->actingAs($usuario)->get('/painel')->assertOk();
})->with(['gestor', 'atendente', 'tecnico']);

it('libera os cadastros para gestor e atendente', function (string $perfil, string $pagina) {
    $usuario = User::factory()->{$perfil}()->create();

    $this->actingAs($usuario)->get($pagina)->assertOk();
})->with(['gestor', 'atendente'])->with('paginas_de_cadastro');

it('responde 403 (proibido) para o técnico nos cadastros', function (string $pagina) {
    $tecnico = User::factory()->tecnico()->create();

    $this->actingAs($tecnico)->get($pagina)->assertForbidden();
})->with('paginas_de_cadastro');

it('esconde do técnico os links dos cadastros no menu', function () {
    $tecnico = User::factory()->tecnico()->create();

    $this->actingAs($tecnico)->get('/painel')
        ->assertDontSee('/empreendimentos')
        ->assertDontSee('/clientes');
});

it('mostra os links dos cadastros no menu do gestor', function () {
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor)->get('/painel')
        ->assertSee('/empreendimentos')
        ->assertSee('/clientes');
});

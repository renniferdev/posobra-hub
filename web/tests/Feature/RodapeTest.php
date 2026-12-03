<?php

use App\Models\User;

// Assinatura do autor: aparece no login e na área logada, com os links vindos de config/autor.php.

it('mostra o rodapé com a assinatura na tela de login', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Projeto fictício de portfólio')
        ->assertSee('Desenvolvido por')
        ->assertSee('Rennifer Teixeira')
        ->assertSee('href="https://portifolio-renniferdev.vercel.app/"', false);
});

it('mostra o rodapé na área logada, para qualquer perfil', function (string $perfil) {
    $usuario = User::factory()->{$perfil}()->create();

    $this->actingAs($usuario)->get('/painel')
        ->assertOk()
        ->assertSee('Desenvolvido por')
        ->assertSee('href="https://portifolio-renniferdev.vercel.app/"', false);
})->with(['gestor', 'atendente', 'tecnico']);

it('abre os links em nova aba com rel seguro e ícones com aria-label', function () {
    $html = $this->get('/login')->getContent();

    expect(substr_count($html, 'target="_blank" rel="noopener noreferrer"'))->toBe(3)
        ->and($html)->toContain('href="https://github.com/renniferdev"')
        ->and($html)->toContain('href="https://linkedin.com/in/rennifer-amilton-teixeira-08983219a"')
        ->and($html)->toContain('aria-label="GitHub de Rennifer Teixeira"')
        ->and($html)->toContain('aria-label="LinkedIn de Rennifer Teixeira"');
});

it('lê os links de config/autor.php, e não das views', function () {
    config(['autor.portfolio_url' => 'https://exemplo.test/outro']);

    $this->get('/login')->assertSee('href="https://exemplo.test/outro"', false);
});

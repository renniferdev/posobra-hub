<?php

use App\Livewire\Auth\Login;
use App\Livewire\Chamados\Create as ChamadosCreate;
use App\Livewire\Chamados\Index as ChamadosIndex;
use App\Livewire\Chamados\Show as ChamadosShow;
use App\Livewire\Clientes\Form as ClientesForm;
use App\Livewire\Clientes\Index as ClientesIndex;
use App\Livewire\Empreendimentos\Form as EmpreendimentosForm;
use App\Livewire\Empreendimentos\Index as EmpreendimentosIndex;
use App\Livewire\Empreendimentos\Show as EmpreendimentosShow;
use App\Livewire\Painel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Página inicial: manda para o painel (e quem não estiver logado cai no login).
Route::redirect('/', '/painel');

// Rotas só para visitantes (quem já está logado é redirecionado para /painel).
Route::get('/login', Login::class)->middleware('guest')->name('login');

// Rotas que exigem login.
Route::middleware('auth')->group(function () {
    Route::get('/painel', Painel::class)->name('painel');

    // Chamados. A regra de "quem vê o quê" está na ChamadoPolicy e no escopo Chamado::visiveisPara().
    Route::get('/chamados', ChamadosIndex::class)->name('chamados.index');
    // "/chamados/novo" precisa vir ANTES de "/chamados/{chamado}", senão "novo" seria tratado como id.
    Route::get('/chamados/novo', ChamadosCreate::class)->middleware('perfil:gestor,atendente')->name('chamados.create');
    Route::get('/chamados/{chamado}', ChamadosShow::class)->name('chamados.show');

    // Cadastros: só gestor e atendente. O técnico está logado, mas recebe 403 (proibido).
    // Dentro do grupo, as Policies decidem quem cria/edita: empreendimentos e unidades só o gestor; clientes gestor e atendente.
    Route::middleware('perfil:gestor,atendente')->group(function () {
        Route::get('/empreendimentos', EmpreendimentosIndex::class)->name('empreendimentos.index');
        Route::get('/empreendimentos/novo', EmpreendimentosForm::class)->name('empreendimentos.create');
        Route::get('/empreendimentos/{empreendimento}', EmpreendimentosShow::class)->name('empreendimentos.show');
        Route::get('/empreendimentos/{empreendimento}/editar', EmpreendimentosForm::class)->name('empreendimentos.edit');

        Route::get('/clientes', ClientesIndex::class)->name('clientes.index');
        Route::get('/clientes/novo', ClientesForm::class)->name('clientes.create');
        Route::get('/clientes/{cliente}/editar', ClientesForm::class)->name('clientes.edit');
    });

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        // Invalida a sessão e troca o token CSRF, para nada da sessão antiga ser reaproveitado.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    })->name('logout');
});

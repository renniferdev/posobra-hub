<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\TrocarSenha;
use App\Livewire\Chamados\Create as ChamadosCreate;
use App\Livewire\Chamados\Index as ChamadosIndex;
use App\Livewire\Chamados\Show as ChamadosShow;
use App\Livewire\Clientes\Form as ClientesForm;
use App\Livewire\Clientes\Index as ClientesIndex;
use App\Livewire\Empreendimentos\Form as EmpreendimentosForm;
use App\Livewire\Empreendimentos\Index as EmpreendimentosIndex;
use App\Livewire\Empreendimentos\Show as EmpreendimentosShow;
use App\Livewire\Painel;
use App\Livewire\Usuarios\Auditoria as UsuariosAuditoria;
use App\Livewire\Usuarios\Form as UsuariosForm;
use App\Livewire\Usuarios\Index as UsuariosIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Página inicial: manda para o painel (e quem não estiver logado cai no login).
Route::redirect('/', '/painel');

// Rotas só para visitantes (quem já está logado é redirecionado para /painel).
Route::get('/login', Login::class)->middleware('guest')->name('login');

// Rotas que exigem login.
Route::middleware(['auth', 'usuario.ativo'])->group(function () {
    // Troca de senha: fica FORA do grupo "senha.trocada", senão quem tem senha provisória nunca chegaria aqui.
    Route::get('/trocar-senha', TrocarSenha::class)->name('senha.trocar');

    // Tudo abaixo exige que a senha provisória já tenha sido trocada.
    Route::middleware('senha.trocada')->group(function () {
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

        // Gestão de usuários: só o gestor (e a UserPolicy confere de novo dentro das telas).
        Route::middleware('perfil:gestor')->group(function () {
            Route::get('/usuarios', UsuariosIndex::class)->name('usuarios.index');
            Route::get('/usuarios/novo', UsuariosForm::class)->name('usuarios.create');
            Route::get('/usuarios/auditoria', UsuariosAuditoria::class)->name('usuarios.auditoria');
            Route::get('/usuarios/{usuario}/editar', UsuariosForm::class)->name('usuarios.edit');
        });
    });

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        // Invalida a sessão e troca o token CSRF, para nada da sessão antiga ser reaproveitado.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    })->name('logout');
});

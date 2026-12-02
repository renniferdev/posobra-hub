<?php

use App\Livewire\Auth\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Página inicial: manda para o painel (e quem não estiver logado cai no login).
Route::redirect('/', '/painel');

// Rotas só para visitantes (quem já está logado é redirecionado para /painel).
Route::get('/login', Login::class)->middleware('guest')->name('login');

// Rotas que exigem login.
Route::middleware('auth')->group(function () {
    Route::view('/painel', 'painel')->name('painel');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        // Invalida a sessão e troca o token CSRF, para nada da sessão antiga ser reaproveitado.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    })->name('logout');
});

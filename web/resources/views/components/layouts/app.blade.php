@props(['title' => null])

@php
    $comMenu = auth()->check() && ! auth()->user()->deve_trocar_senha;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "{$title} · PósObra Hub" : 'PósObra Hub' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Logado com menu: a página tem a altura exata da tela (h-dvh) e só a coluna de conteúdo rola. Assim não surge uma
     segunda barra de rolagem e o botão Sair fica sempre visível. Visitante: tela cheia, no mínimo. --}}
<body @class(['flex flex-col bg-slate-100 font-sans text-slate-800 antialiased', 'h-dvh overflow-hidden' => $comMenu, 'min-h-dvh' => ! $comMenu])>
{{-- Faixa discreta do modo demo (DEMO_MODE=true) --}}
@if (config('app.demo'))
    <div class="shrink-0 bg-amber-100 px-4 py-1.5 text-center text-xs font-medium text-amber-900" role="note" data-demo-banner>
        Ambiente de demonstração com dados fictícios
    </div>
@endif
{{-- Quem ainda precisa trocar a senha provisória vê só a tela de troca, sem menu --}}
@if ($comMenu)
    @php
        $usuario = auth()->user();
        $iniciais = collect(explode(' ', $usuario->name))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->join('');

        // Itens do menu: [rótulo, URL, ícone, nome da rota para marcar como ativo]
        $itens = [['Painel', '/painel', 'home', 'painel'], ['Chamados', '/chamados', 'lista', 'chamados.index']];
        if ($usuario->can('create', \App\Models\Chamado::class)) {
            $itens[] = ['Novo chamado', '/chamados/novo', 'mais', 'chamados.create'];
        }
        $cadastros = $usuario->temPerfil(\App\Enums\Perfil::Gestor, \App\Enums\Perfil::Atendente)
            ? [['Empreendimentos', '/empreendimentos', 'predio', 'empreendimentos.*'], ['Clientes', '/clientes', 'usuarios', 'clientes.*']]
            : [];
        $administracao = $usuario->can('viewAny', \App\Models\User::class)
            ? [['Usuários', '/usuarios', 'escudo', 'usuarios.*']]
            : [];
    @endphp

    {{-- "menu" controla a gaveta do menu no celular (Alpine.js, que já vem com o Livewire) --}}
    <div x-data="{ menu: false }" class="min-h-0 flex-1 lg:flex">
        <div x-show="menu" x-cloak x-transition.opacity @click="menu = false" class="fixed inset-0 z-30 bg-slate-900/60 lg:hidden"></div>

        <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-900 text-slate-300 transition-transform duration-200 lg:static lg:translate-x-0"
               :class="{ 'translate-x-0': menu }">
            <div class="flex h-16 items-center justify-between px-5">
                <a href="/painel" wire:navigate class="flex items-center gap-2.5 text-white">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-teal-500 text-slate-900">
                        <x-ui.icon nome="ferramenta" class="size-4" />
                    </span>
                    <span class="font-semibold tracking-tight">PósObra Hub</span>
                </a>
                <button type="button" class="text-slate-400 hover:text-white lg:hidden" @click="menu = false" aria-label="Fechar menu">
                    <x-ui.icon nome="fechar" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
                @foreach ($itens as [$rotulo, $url, $icone, $rota])
                    <a href="{{ $url }}" wire:navigate
                       @class([
                           'flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition',
                           'bg-slate-800 text-white' => request()->routeIs($rota),
                           'hover:bg-slate-800/60 hover:text-white' => ! request()->routeIs($rota),
                       ])>
                        <x-ui.icon :nome="$icone" class="size-4.5" /> {{ $rotulo }}
                    </a>
                @endforeach

                @if ($cadastros)
                    <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wider text-slate-500">Cadastros</p>
                    @foreach ($cadastros as [$rotulo, $url, $icone, $rota])
                        <a href="{{ $url }}" wire:navigate
                           @class([
                               'flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition',
                               'bg-slate-800 text-white' => request()->routeIs($rota),
                               'hover:bg-slate-800/60 hover:text-white' => ! request()->routeIs($rota),
                           ])>
                            <x-ui.icon :nome="$icone" class="size-4.5" /> {{ $rotulo }}
                        </a>
                    @endforeach
                @endif

                @if ($administracao)
                    <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wider text-slate-500">Administração</p>
                    @foreach ($administracao as [$rotulo, $url, $icone, $rota])
                        <a href="{{ $url }}" wire:navigate
                           @class([
                               'flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition',
                               'bg-slate-800 text-white' => request()->routeIs($rota),
                               'hover:bg-slate-800/60 hover:text-white' => ! request()->routeIs($rota),
                           ])>
                            <x-ui.icon :nome="$icone" class="size-4.5" /> {{ $rotulo }}
                        </a>
                    @endforeach
                @endif
            </nav>

            <div class="border-t border-slate-800 p-3">
                {{-- Logout é POST (e não um link) para ninguém deslogar você com um link malicioso --}}
                <form method="POST" action="/logout">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-400 transition hover:bg-slate-800/60 hover:text-white">
                        <x-ui.icon nome="sair" class="size-4.5" /> Sair
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex h-full min-w-0 flex-1 flex-col overflow-y-auto">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" class="-ml-1 rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" @click="menu = true" aria-label="Abrir menu">
                        <x-ui.icon nome="menu" />
                    </button>
                    <h1 class="text-base font-semibold text-slate-900">{{ $title ?? 'PósObra Hub' }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden text-right leading-tight sm:block">
                        <p class="text-sm font-medium text-slate-800">{{ $usuario->name }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $usuario->perfil->rotulo() }}@if ($usuario->equipe) · {{ $usuario->equipe->nome }}@endif
                        </p>
                    </div>
                    <span class="flex size-9 items-center justify-center rounded-full bg-teal-600 text-sm font-semibold text-white" title="{{ $usuario->name }}">
                        {{ $iniciais }}
                    </span>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
                {{ $slot }}
            </main>

            <x-ui.rodape class="border-t border-slate-200 px-4 py-4" />
        </div>
    </div>
@else
    {{-- Visitante (tela de login) ou troca de senha obrigatória: sem menu --}}
    <div class="flex flex-1 flex-col">{{ $slot }}</div>
@endif
</body>
</html>

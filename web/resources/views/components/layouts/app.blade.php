<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? 'PósObra Hub' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    @auth
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
                <nav class="flex items-center gap-5 text-sm">
                    <a href="/painel" wire:navigate class="font-semibold text-sky-700">PósObra Hub</a>

                    {{-- O menu só mostra o que o perfil pode abrir (a rota também barra com 403, o menu é só conforto) --}}
                    @if (auth()->user()->temPerfil(\App\Enums\Perfil::Gestor, \App\Enums\Perfil::Atendente))
                        <a href="/empreendimentos" wire:navigate class="text-slate-600 hover:text-slate-900">Empreendimentos</a>
                        <a href="/clientes" wire:navigate class="text-slate-600 hover:text-slate-900">Clientes</a>
                    @endif
                </nav>

                <div class="flex items-center gap-3 text-sm">
                    <span>{{ auth()->user()->name }}</span>
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-600">
                        {{ auth()->user()->perfil->rotulo() }}
                    </span>
                    {{-- Logout é POST (e não link) para ninguém deslogar você por um link malicioso --}}
                    <form method="POST" action="/logout">
                        @csrf
                        <button type="submit" class="text-slate-500 underline hover:text-slate-800">Sair</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    <main class="mx-auto max-w-5xl px-4 py-6">
        {{ $slot }}
    </main>
</body>
</html>

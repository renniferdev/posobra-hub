<x-layouts.app titulo="Painel - PósObra Hub">
    <h1 class="mb-2 text-xl font-semibold">Olá, {{ auth()->user()->name }}</h1>
    <p class="text-slate-600">
        Você entrou como <strong>{{ auth()->user()->perfil->rotulo() }}</strong>.
        Os módulos do sistema aparecerão aqui nas próximas etapas.
    </p>
</x-layouts.app>

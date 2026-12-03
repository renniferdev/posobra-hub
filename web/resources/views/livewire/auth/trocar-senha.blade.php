<div class="flex min-h-screen flex-col justify-center bg-slate-50 px-6 py-12">
    <div class="mx-auto w-full max-w-sm">
        <div class="mb-8 flex items-center gap-2.5">
            <span class="flex size-9 items-center justify-center rounded-lg bg-teal-600 text-white">
                <x-ui.icon nome="ferramenta" class="size-4.5" />
            </span>
            <span class="font-semibold tracking-tight text-slate-900">PósObra Hub</span>
        </div>

        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Trocar senha</h1>
        <p class="mt-1 text-sm text-slate-500">
            @if ($obrigatoria)
                Sua senha é provisória. Escolha uma nova senha para continuar usando o sistema.
            @else
                Informe a senha atual e escolha uma nova.
            @endif
        </p>

        <form wire:submit="salvar" class="mt-8 space-y-5" novalidate>
            <x-ui.campo nome="senha_atual" rotulo="Senha atual">
                <x-ui.senha id="senha_atual" modelo="senha_atual" autocomplete="current-password" />
            </x-ui.campo>

            <x-ui.campo nome="senha" rotulo="Nova senha" dica="Mínimo de 8 caracteres, com letras e números.">
                <x-ui.senha id="senha" modelo="senha" />
            </x-ui.campo>

            <x-ui.campo nome="senha_confirmation" rotulo="Confirmar nova senha">
                <x-ui.senha id="senha_confirmation" modelo="senha_confirmation" />
            </x-ui.campo>

            <button type="submit" wire:loading.attr="disabled" wire:target="salvar"
                    class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                <span wire:loading.remove wire:target="salvar">Salvar nova senha</span>
                <span wire:loading wire:target="salvar">Salvando...</span>
            </button>
        </form>

        {{-- Logout é POST, como no menu --}}
        <form method="POST" action="/logout" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-sm text-slate-500 hover:text-slate-800">Sair</button>
        </form>

        <x-ui.rodape class="mt-10" />
    </div>
</div>

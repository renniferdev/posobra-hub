@php
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
@endphp

<div class="mx-auto max-w-2xl space-y-5">
    <a href="{{ route('clientes.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <x-ui.icon nome="voltar" class="size-4" /> Voltar para os clientes
    </a>

    <x-ui.card :titulo="$titulo">
        <form wire:submit="salvar" class="space-y-4" novalidate>
            <x-ui.campo nome="nome" rotulo="Nome completo">
                <input id="nome" type="text" wire:model="nome" maxlength="150" autocomplete="off" class="{{ $campo }}">
            </x-ui.campo>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.campo nome="cpf" rotulo="CPF" dica="Os dados são fictícios; o CPF precisa ser válido (dígitos verificadores).">
                    <input id="cpf" type="text" inputmode="numeric" wire:model="cpf" placeholder="000.000.000-00" autocomplete="off"
                           x-data x-on:input="$el.value = mascara('cpf', $el.value)" class="{{ $campo }}">
                </x-ui.campo>

                <x-ui.campo nome="telefone" rotulo="Telefone">
                    <input id="telefone" type="tel" inputmode="numeric" wire:model="telefone" placeholder="(31) 91234-5678" autocomplete="off"
                           x-data x-on:input="$el.value = mascara('telefone', $el.value)" class="{{ $campo }}">
                </x-ui.campo>
            </div>

            <x-ui.campo nome="email" rotulo="E-mail">
                <input id="email" type="email" wire:model="email" maxlength="150" autocomplete="off" class="{{ $campo }}">
            </x-ui.campo>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('clientes.index') }}" wire:navigate class="text-sm font-medium text-slate-600 hover:text-slate-900">Cancelar</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="salvar"
                        class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                    <span wire:loading.remove wire:target="salvar">{{ $cliente ? 'Salvar alterações' : 'Cadastrar cliente' }}</span>
                    <span wire:loading wire:target="salvar">Salvando...</span>
                </button>
            </div>
        </form>
    </x-ui.card>
</div>

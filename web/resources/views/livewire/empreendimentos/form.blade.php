@php
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
    $voltar = $empreendimento ? route('empreendimentos.show', $empreendimento) : route('empreendimentos.index');
@endphp

<div class="mx-auto max-w-2xl space-y-5">
    <a href="{{ $voltar }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <x-ui.icon nome="voltar" class="size-4" /> Voltar
    </a>

    <x-ui.card :titulo="$empreendimento ? 'Editar empreendimento' : 'Novo empreendimento'">
        <form wire:submit="salvar" class="space-y-4" novalidate>
            <x-ui.campo nome="nome" rotulo="Nome do empreendimento">
                <input id="nome" type="text" wire:model="nome" maxlength="150" autocomplete="off" class="{{ $campo }}">
            </x-ui.campo>

            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.campo nome="cidade" rotulo="Cidade" class="sm:col-span-2">
                    <input id="cidade" type="text" wire:model="cidade" maxlength="100" autocomplete="off" class="{{ $campo }}">
                </x-ui.campo>

                <x-ui.campo nome="uf" rotulo="UF">
                    <select id="uf" wire:model="uf" class="{{ $campo }}">
                        <option value="">Selecione</option>
                        @foreach ($estados as $sigla) <option value="{{ $sigla }}">{{ $sigla }}</option> @endforeach
                    </select>
                </x-ui.campo>
            </div>

            <x-ui.campo nome="data_entrega" rotulo="Data de entrega">
                <input id="data_entrega" type="date" wire:model="data_entrega" class="{{ $campo }} sm:max-w-xs">
            </x-ui.campo>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ $voltar }}" wire:navigate class="text-sm font-medium text-slate-600 hover:text-slate-900">Cancelar</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="salvar"
                        class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                    <span wire:loading.remove wire:target="salvar">{{ $empreendimento ? 'Salvar alterações' : 'Cadastrar empreendimento' }}</span>
                    <span wire:loading wire:target="salvar">Salvando...</span>
                </button>
            </div>
        </form>
    </x-ui.card>
</div>

@php
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
@endphp

<div class="space-y-5">
    <x-ui.alerta />

    <a href="{{ route('empreendimentos.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <x-ui.icon nome="voltar" class="size-4" /> Voltar para os empreendimentos
    </a>

    <x-ui.card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-slate-900">
                    {{ $empreendimento->nome }}
                    @unless ($empreendimento->ativo) <x-ui.badge class="ml-1.5 align-middle">Desativado</x-ui.badge> @endunless
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $empreendimento->cidade }}/{{ $empreendimento->uf }} · entrega em {{ $empreendimento->data_entrega->format('d/m/Y') }}
                </p>
            </div>
            @can('update', $empreendimento)
                <a href="{{ route('empreendimentos.edit', $empreendimento) }}" wire:navigate
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                    <x-ui.icon nome="editar" class="size-4" /> Editar empreendimento
                </a>
            @endcan
        </div>
    </x-ui.card>

    {{-- Formulário de unidade: só aparece para quem pode criar/editar (gestor) --}}
    @if ($formAberto)
        <x-ui.card :titulo="$unidadeEditandoId ? 'Editar unidade' : 'Nova unidade'">
            <form wire:submit="salvarUnidade" class="space-y-4" novalidate>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.campo nome="bloco" rotulo="Bloco">
                        <input id="bloco" type="text" wire:model="bloco" maxlength="10" autocomplete="off" class="{{ $campo }}">
                    </x-ui.campo>
                    <x-ui.campo nome="numero" rotulo="Número">
                        <input id="numero" type="text" wire:model="numero" maxlength="10" autocomplete="off" class="{{ $campo }}">
                    </x-ui.campo>
                    <x-ui.campo nome="clienteId" rotulo="Cliente dono" dica="Opcional: unidade ainda não vendida fica sem dono.">
                        <select id="clienteId" wire:model="clienteId" class="{{ $campo }}">
                            <option value="">Sem cliente</option>
                            @foreach ($clientes as $c) <option value="{{ $c->id }}">{{ $c->nome }}@unless ($c->ativo) (desativado)@endunless</option> @endforeach
                        </select>
                    </x-ui.campo>
                </div>
                <div class="flex items-center justify-end gap-3">
                    <button type="button" wire:click="cancelar" class="text-sm font-medium text-slate-600 hover:text-slate-900">Cancelar</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="salvarUnidade"
                            class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                        {{ $unidadeEditandoId ? 'Salvar unidade' : 'Cadastrar unidade' }}
                    </button>
                </div>
            </form>
        </x-ui.card>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Unidades</h3>
            <label class="mt-1 inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model.live="desativadas" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                Mostrar desativadas
            </label>
        </div>
        @can('create', App\Models\Unidade::class)
            <button type="button" wire:click="novaUnidade"
                    class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700">
                <x-ui.icon nome="mais" class="size-4" /> Nova unidade
            </button>
        @endcan
    </div>

    @if ($unidades->isEmpty())
        <x-ui.card>
            <x-ui.vazio icone="predio" titulo="Nenhuma unidade cadastrada" descricao="As unidades deste empreendimento aparecem aqui." />
        </x-ui.card>
    @else
        <div class="relative overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Unidade</th>
                        <th class="px-4 py-3">Cliente dono</th>
                        <th class="px-4 py-3 text-right">Chamados</th>
                        <th class="px-4 py-3 text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($unidades as $unidade)
                        <tr wire:key="uni-{{ $unidade->id }}" @class(['transition hover:bg-slate-50', 'bg-slate-50/60 text-slate-400' => ! $unidade->ativo])>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                Bloco {{ $unidade->bloco }} · apto {{ $unidade->numero }}
                                @unless ($unidade->ativo) <x-ui.badge class="ml-1.5">Desativada</x-ui.badge> @endunless
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                @if ($unidade->cliente)
                                    {{ $unidade->cliente->nome }}
                                    @unless ($unidade->cliente->ativo) <span class="text-xs text-slate-400">(cliente desativado)</span> @endunless
                                @else
                                    <span class="text-slate-400">Sem cliente</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right text-slate-600">{{ $unidade->chamados_count }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                @can('update', $unidade)
                                    <button type="button" wire:click="editarUnidade({{ $unidade->id }})" class="text-sm font-medium text-teal-700 hover:underline">Editar</button>
                                @endcan
                                @can('desativar', $unidade)
                                    @if ($unidade->ativo)
                                        <button type="button" wire:click="alternarAtivo({{ $unidade->id }})"
                                                wire:confirm="Desativar a unidade bloco {{ $unidade->bloco }}, apto {{ $unidade->numero }}? Ela deixa de aparecer nas opções de novo chamado, mas os chamados dela continuam no histórico."
                                                class="ml-3 text-sm font-medium text-red-600 hover:underline">Desativar</button>
                                    @else
                                        <button type="button" wire:click="alternarAtivo({{ $unidade->id }})" class="ml-3 text-sm font-medium text-slate-600 hover:underline">Reativar</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div>{{ $unidades->links() }}</div>
</div>

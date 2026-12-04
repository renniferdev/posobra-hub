<div class="space-y-5">
    <x-ui.alerta />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="relative w-full max-w-md">
            <x-ui.icon nome="busca" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            {{-- .live: busca a cada tecla; .debounce.300ms: espera 300 ms de pausa para não consultar o banco o tempo todo --}}
            <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por nome ou cidade" aria-label="Buscar empreendimentos"
                   class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
        </div>

        @can('create', App\Models\Empreendimento::class)
            <a href="{{ route('empreendimentos.create') }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700">
                <x-ui.icon nome="mais" class="size-4" /> Novo empreendimento
            </a>
        @endcan
    </div>

    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" wire:model.live="desativados" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
        Mostrar desativados
    </label>

    @if ($empreendimentos->isEmpty())
        <x-ui.card>
            <x-ui.vazio icone="predio" titulo="Nenhum empreendimento encontrado" descricao="Tente buscar por outro nome ou cidade." />
        </x-ui.card>
    @else
        <div class="relative overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nome</th>
                        <th class="px-4 py-3">Cidade</th>
                        <th class="px-4 py-3">Entrega</th>
                        <th class="px-4 py-3 text-right">Unidades</th>
                        <th class="px-4 py-3 text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($empreendimentos as $empreendimento)
                        <tr wire:key="emp-{{ $empreendimento->id }}" @class(['transition hover:bg-slate-50', 'bg-slate-50/60 text-slate-400' => ! $empreendimento->ativo])>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                <a href="{{ route('empreendimentos.show', $empreendimento) }}" wire:navigate class="hover:text-teal-700 hover:underline">{{ $empreendimento->nome }}</a>
                                @unless ($empreendimento->ativo) <x-ui.badge class="ml-1.5">Desativado</x-ui.badge> @endunless
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $empreendimento->cidade }}/{{ $empreendimento->uf }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $empreendimento->data_entrega->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right text-slate-600">{{ $empreendimento->unidades_count }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('empreendimentos.show', $empreendimento) }}" wire:navigate class="text-sm font-medium text-teal-700 hover:underline">Unidades</a>
                                @can('update', $empreendimento)
                                    <a href="{{ route('empreendimentos.edit', $empreendimento) }}" wire:navigate class="ml-3 text-sm font-medium text-teal-700 hover:underline">Editar</a>
                                @endcan
                                @can('desativar', $empreendimento)
                                    @if ($empreendimento->ativo)
                                        <button type="button" wire:click="alternarAtivo({{ $empreendimento->id }})"
                                                wire:confirm="Desativar {{ $empreendimento->nome }}? Ele deixa de aparecer nas opções de novo chamado, mas as unidades e o histórico dos chamados são mantidos."
                                                class="ml-3 text-sm font-medium text-red-600 hover:underline">Desativar</button>
                                    @else
                                        <button type="button" wire:click="alternarAtivo({{ $empreendimento->id }})"
                                                class="ml-3 text-sm font-medium text-slate-600 hover:underline">Reativar</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div>{{ $empreendimentos->links() }}</div>
</div>

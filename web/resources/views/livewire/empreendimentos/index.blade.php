<div class="space-y-5">
    <div class="relative max-w-md">
        <x-ui.icon nome="busca" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
        {{-- .live: busca a cada tecla; .debounce.300ms: espera 300 ms de pausa para não consultar o banco o tempo todo --}}
        <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por nome ou cidade" aria-label="Buscar empreendimentos"
               class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
    </div>

    @if ($empreendimentos->isEmpty())
        <x-ui.card>
            <x-ui.vazio icone="predio" titulo="Nenhum empreendimento encontrado" descricao="Tente buscar por outro nome ou cidade." />
        </x-ui.card>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nome</th>
                        <th class="px-4 py-3">Cidade</th>
                        <th class="px-4 py-3">Entrega</th>
                        <th class="px-4 py-3 text-right">Unidades</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($empreendimentos as $empreendimento)
                        <tr wire:key="emp-{{ $empreendimento->id }}" class="transition hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $empreendimento->nome }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $empreendimento->cidade }}/{{ $empreendimento->uf }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $empreendimento->data_entrega->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right text-slate-600">{{ $empreendimento->unidades_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div>{{ $empreendimentos->links() }}</div>
</div>

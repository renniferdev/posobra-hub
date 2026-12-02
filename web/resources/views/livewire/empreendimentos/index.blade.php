<div>
    <div class="mb-4 flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Empreendimentos</h1>

        {{-- .live: busca a cada tecla; .debounce.300ms: espera 300 ms de pausa para não consultar o banco o tempo todo --}}
        <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por nome ou cidade"
               class="w-72 rounded border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100 text-slate-600">
                <tr>
                    <th class="px-4 py-2">Nome</th>
                    <th class="px-4 py-2">Cidade</th>
                    <th class="px-4 py-2">Entrega</th>
                    <th class="px-4 py-2 text-right">Unidades</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($empreendimentos as $empreendimento)
                    <tr wire:key="emp-{{ $empreendimento->id }}">
                        <td class="px-4 py-2 font-medium">{{ $empreendimento->nome }}</td>
                        <td class="px-4 py-2">{{ $empreendimento->cidade }}/{{ $empreendimento->uf }}</td>
                        <td class="px-4 py-2">{{ $empreendimento->data_entrega->format('d/m/Y') }}</td>
                        <td class="px-4 py-2 text-right">{{ $empreendimento->unidades_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-slate-500">Nenhum empreendimento encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $empreendimentos->links() }}</div>
</div>

<div>
    <div class="mb-4 flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Clientes</h1>

        <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por nome, e-mail ou CPF"
               class="w-72 rounded border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100 text-slate-600">
                <tr>
                    <th class="px-4 py-2">Nome</th>
                    <th class="px-4 py-2">CPF</th>
                    <th class="px-4 py-2">E-mail</th>
                    <th class="px-4 py-2">Telefone</th>
                    <th class="px-4 py-2 text-right">Unidades</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($clientes as $cliente)
                    <tr wire:key="cli-{{ $cliente->id }}">
                        <td class="px-4 py-2 font-medium">{{ $cliente->nome }}</td>
                        <td class="px-4 py-2">{{ $cliente->cpf_formatado }}</td>
                        <td class="px-4 py-2">{{ $cliente->email }}</td>
                        <td class="px-4 py-2">{{ $cliente->telefone }}</td>
                        <td class="px-4 py-2 text-right">{{ $cliente->unidades_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Nenhum cliente encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $clientes->links() }}</div>
</div>

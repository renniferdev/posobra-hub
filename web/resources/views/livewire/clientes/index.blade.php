<div class="space-y-5">
    <div class="relative max-w-md">
        <x-ui.icon nome="busca" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
        <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por nome, e-mail ou CPF" aria-label="Buscar clientes"
               class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
    </div>

    @if ($clientes->isEmpty())
        <x-ui.card>
            <x-ui.vazio icone="usuarios" titulo="Nenhum cliente encontrado" descricao="Tente buscar por outro nome, e-mail ou CPF." />
        </x-ui.card>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nome</th>
                        <th class="px-4 py-3">CPF</th>
                        <th class="px-4 py-3">E-mail</th>
                        <th class="px-4 py-3">Telefone</th>
                        <th class="px-4 py-3 text-right">Unidades</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($clientes as $cliente)
                        <tr wire:key="cli-{{ $cliente->id }}" class="transition hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $cliente->nome }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $cliente->cpf_formatado }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $cliente->email }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $cliente->telefone }}</td>
                            <td class="px-4 py-3 text-right text-slate-600">{{ $cliente->unidades_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div>{{ $clientes->links() }}</div>
</div>

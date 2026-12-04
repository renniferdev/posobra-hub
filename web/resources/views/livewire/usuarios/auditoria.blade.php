<div class="space-y-5">
    <a href="{{ route('usuarios.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <x-ui.icon nome="voltar" class="size-4" /> Voltar para os usuários
    </a>

    @if ($registros->isEmpty())
        <x-ui.card>
            <x-ui.vazio icone="escudo" titulo="Nenhum registro ainda" descricao="Criações, mudanças de perfil, redefinições de senha e desativações aparecem aqui." />
        </x-ui.card>
    @else
        <div class="relative overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Quando</th>
                        <th class="px-4 py-3">Quem fez</th>
                        <th class="px-4 py-3">O quê</th>
                        <th class="px-4 py-3">Em quem</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($registros as $r)
                        <tr wire:key="aud-{{ $r->id }}">
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-800">{{ $r->ator->name }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ $r->rotulo() }}</p>
                                @if ($r->resumo()) <p class="text-xs text-slate-500">{{ $r->resumo() }}</p> @endif
                            </td>
                            <td class="px-4 py-3 text-slate-800">{{ $r->alvo->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div>{{ $registros->links() }}</div>
</div>

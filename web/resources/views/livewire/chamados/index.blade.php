@php
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">
            {{ auth()->user()->perfil === \App\Enums\Perfil::Tecnico ? 'Chamados da sua equipe.' : 'Todos os chamados de assistência técnica.' }}
        </p>

        @can('create', \App\Models\Chamado::class)
            <a href="{{ route('chamados.create') }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700">
                <x-ui.icon nome="mais" class="size-4" /> Novo chamado
            </a>
        @endcan
    </div>

    {{-- Filtros --}}
    <x-ui.card>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="relative sm:col-span-2 lg:col-span-2">
                <x-ui.icon nome="busca" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                {{-- .live.debounce: busca enquanto digita, esperando 300 ms de pausa --}}
                <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por descrição, cliente ou nº"
                       class="{{ $campo }} pl-9" aria-label="Buscar chamados">
            </div>

            <select wire:model.live="status" class="{{ $campo }}" aria-label="Status">
                <option value="">Status</option>
                @foreach ($statusLista as $s) <option value="{{ $s->value }}">{{ $s->rotulo() }}</option> @endforeach
            </select>

            <select wire:model.live="prioridade" class="{{ $campo }}" aria-label="Prioridade">
                <option value="">Prioridade</option>
                @foreach ($prioridades as $p) <option value="{{ $p->value }}">{{ $p->rotulo() }}</option> @endforeach
            </select>

            <select wire:model.live="categoria" class="{{ $campo }}" aria-label="Categoria">
                <option value="">Categoria</option>
                @foreach ($categorias as $c) <option value="{{ $c->id }}">{{ $c->nome }}</option> @endforeach
            </select>

            <select wire:model.live="empreendimento" class="{{ $campo }}" aria-label="Empreendimento">
                <option value="">Empreendimento</option>
                @foreach ($empreendimentos as $e) <option value="{{ $e->id }}">{{ $e->nome }}</option> @endforeach
            </select>
        </div>

        @if ($periodo)
            <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-teal-50 px-3 py-1 text-xs font-medium text-teal-800">
                Abertos {{ $periodo }}
                <button type="button" wire:click="limparPeriodo" class="text-teal-700 hover:text-teal-900" aria-label="Remover filtro de período">×</button>
            </p>
        @endif

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model.live="vencidos" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                Somente vencidos no SLA
            </label>

            <div class="flex items-center gap-4 text-sm">
                <span wire:loading.delay class="text-slate-400">Atualizando...</span>
                <span class="text-slate-500">{{ $chamados->total() }} {{ $chamados->total() === 1 ? 'chamado' : 'chamados' }}</span>
                @if ($filtrando)
                    <button type="button" wire:click="limparFiltros" class="font-medium text-teal-700 hover:underline">Limpar filtros</button>
                @endif
            </div>
        </div>
    </x-ui.card>

    @if ($chamados->isEmpty())
        <x-ui.card>
            <x-ui.vazio titulo="Nenhum chamado encontrado"
                        :descricao="$filtrando ? 'Tente mudar ou limpar os filtros.' : 'Quando houver chamados, eles aparecem aqui.'">
                @if ($filtrando)
                    <button type="button" wire:click="limparFiltros" class="mt-4 text-sm font-medium text-teal-700 hover:underline">Limpar filtros</button>
                @endif
            </x-ui.vazio>
        </x-ui.card>
    @else
        {{-- Tabela (telas médias e grandes) --}}
        <x-ui.tabela class="hidden md:block">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Chamado</th>
                        <th class="px-4 py-3">Categoria</th>
                        <th class="px-4 py-3">Prioridade</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">SLA</th>
                        <th class="px-4 py-3">Equipe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($chamados as $chamado)
                        <tr wire:key="chamado-{{ $chamado->id }}" class="transition hover:bg-slate-50">
                            <td class="max-w-sm px-4 py-3">
                                <a href="{{ route('chamados.show', $chamado) }}" wire:navigate class="group block">
                                    <span class="font-medium text-slate-900 group-hover:text-teal-700">#{{ $chamado->id }}</span>
                                    <span class="block truncate text-slate-700">{{ $chamado->descricao }}</span>
                                    <span class="block truncate text-xs text-slate-500">
                                        {{ $chamado->unidade->empreendimento->nome }} · Bloco {{ $chamado->unidade->bloco }}, apto {{ $chamado->unidade->numero }}
                                        · {{ $chamado->aberto_em->translatedFormat('d/m/Y H:i') }}
                                    </span>
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $chamado->categoria->nome }}</td>
                            <td class="px-4 py-3"><x-ui.badge :classes="$chamado->prioridade->classes()">{{ $chamado->prioridade->rotulo() }}</x-ui.badge></td>
                            <td class="px-4 py-3"><x-ui.badge :classes="$chamado->status->classes()">{{ $chamado->status->rotulo() }}</x-ui.badge></td>
                            <td class="px-4 py-3"><x-chamados.sla :chamado="$chamado" /></td>
                            <td class="px-4 py-3 text-slate-600">{{ $chamado->equipe?->nome ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.tabela>

        {{-- Cartões (celular) --}}
        <div class="space-y-3 md:hidden">
            @foreach ($chamados as $chamado)
                <a href="{{ route('chamados.show', $chamado) }}" wire:navigate wire:key="card-{{ $chamado->id }}"
                   class="block rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="font-semibold text-slate-900">#{{ $chamado->id }} · {{ $chamado->categoria->nome }}</span>
                        <x-ui.badge :classes="$chamado->status->classes()">{{ $chamado->status->rotulo() }}</x-ui.badge>
                    </div>
                    <p class="mt-1 line-clamp-2 text-sm text-slate-700">{{ $chamado->descricao }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $chamado->unidade->empreendimento->nome }} · Bloco {{ $chamado->unidade->bloco }}, apto {{ $chamado->unidade->numero }}
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-ui.badge :classes="$chamado->prioridade->classes()">{{ $chamado->prioridade->rotulo() }}</x-ui.badge>
                        <x-chamados.sla :chamado="$chamado" />
                    </div>
                </a>
            @endforeach
        </div>

        <div>{{ $chamados->links() }}</div>
    @endif
</div>

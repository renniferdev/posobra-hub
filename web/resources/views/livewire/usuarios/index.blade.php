@php
    $campo = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
    $corPerfil = ['gestor' => 'bg-violet-50 text-violet-700 ring-violet-600/20', 'atendente' => 'bg-sky-50 text-sky-700 ring-sky-600/20', 'tecnico' => 'bg-amber-50 text-amber-700 ring-amber-600/20'];
@endphp

<div class="space-y-5">
    <x-ui.alerta />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="relative w-full max-w-md">
            <x-ui.icon nome="busca" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por nome ou e-mail" aria-label="Buscar usuários"
                   class="{{ $campo }} w-full pl-9 pr-3">
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('usuarios.auditoria') }}" wire:navigate class="text-sm font-medium text-slate-600 hover:text-slate-900">Auditoria</a>
            @can('create', App\Models\User::class)
                <a href="{{ route('usuarios.create') }}" wire:navigate
                   class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700">
                    <x-ui.icon nome="mais" class="size-4" /> Novo usuário
                </a>
            @endcan
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <select wire:model.live="perfil" class="{{ $campo }}" aria-label="Perfil">
            <option value="">Todos os perfis</option>
            @foreach ($perfis as $p)
                <option value="{{ $p->value }}">{{ $p->rotulo() }}</option>
            @endforeach
        </select>
        <select wire:model.live="equipe" class="{{ $campo }}" aria-label="Equipe">
            <option value="">Todas as equipes</option>
            @foreach ($equipes as $e)
                <option value="{{ $e->id }}">{{ $e->nome }}</option>
            @endforeach
        </select>
        <select wire:model.live="situacao" class="{{ $campo }}" aria-label="Situação">
            <option value="ativos">Somente ativos</option>
            <option value="desativados">Somente desativados</option>
            <option value="todos">Ativos e desativados</option>
        </select>
    </div>

    @if ($usuarios->isEmpty())
        <x-ui.card>
            <x-ui.vazio icone="usuarios" titulo="Nenhum usuário encontrado" descricao="Tente outro nome, e-mail ou ajuste os filtros." />
        </x-ui.card>
    @else
        <div class="relative overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nome</th>
                        <th class="px-4 py-3">Perfil</th>
                        <th class="px-4 py-3">Equipe</th>
                        <th class="px-4 py-3">Situação</th>
                        <th class="px-4 py-3 text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($usuarios as $u)
                        @php $souEu = $u->is(auth()->user()); @endphp
                        <tr wire:key="usr-{{ $u->id }}" @class(['transition hover:bg-slate-50', 'bg-slate-50/60' => ! $u->ativo])>
                            <td class="px-4 py-3">
                                <p @class(['font-medium', 'text-slate-900' => $u->ativo, 'text-slate-400' => ! $u->ativo])>
                                    {{ $u->name }}
                                    @if ($souEu) <span class="text-xs font-normal text-slate-500">(você)</span> @endif
                                </p>
                                <p class="text-xs text-slate-500">{{ $u->email }}</p>
                            </td>
                            <td class="px-4 py-3"><x-ui.badge :classes="$corPerfil[$u->perfil->value]">{{ $u->perfil->rotulo() }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->equipe?->nome ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($u->ativo)
                                    <x-ui.badge classes="bg-emerald-50 text-emerald-700 ring-emerald-600/20">Ativo</x-ui.badge>
                                    @if ($u->deve_trocar_senha) <p class="mt-1 text-xs text-amber-700">Senha provisória</p> @endif
                                @else
                                    <x-ui.badge>Desativado</x-ui.badge>
                                    <p class="mt-1 max-w-xs text-xs text-slate-500">
                                        {{ $u->desativado_em?->format('d/m/Y') }} por {{ $u->desativadoPor?->name ?? '—' }}.
                                        Motivo: {{ $u->motivo_desativacao }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                @if ($u->ehProtegidoNaDemo())
                                    <span class="text-xs text-slate-400" title="Na demo online os 3 usuários de demonstração não podem ser alterados">Usuário de demonstração</span>
                                @else
                                @can('update', $u)
                                    <a href="{{ route('usuarios.edit', $u) }}" wire:navigate class="text-sm font-medium text-teal-700 hover:underline">Editar</a>
                                @endcan
                                @can('desativar', $u)
                                    @if ($u->ativo && ! $souEu)
                                        <button type="button" wire:click="pedirDesativacao({{ $u->id }})" class="ml-3 text-sm font-medium text-red-600 hover:underline">Desativar</button>
                                    @elseif (! $u->ativo)
                                        <button type="button" wire:click="reativar({{ $u->id }})" wire:confirm="Reativar {{ $u->name }}? Ele volta a poder entrar no sistema."
                                                class="ml-3 text-sm font-medium text-slate-600 hover:underline">Reativar</button>
                                    @endif
                                @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div>{{ $usuarios->links() }}</div>

    {{-- Confirmação de desativação: pede o motivo, que fica registrado --}}
    @if ($desativandoId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true" aria-labelledby="titulo-desativar">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 id="titulo-desativar" class="text-base font-semibold text-slate-900">Desativar usuário</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Ele não conseguirá mais entrar e as sessões abertas serão encerradas. O nome continua no histórico dos chamados.
                </p>

                <form wire:submit="confirmarDesativacao" class="mt-4 space-y-4" novalidate>
                    <x-ui.campo nome="motivo" rotulo="Motivo da desativação">
                        <textarea id="motivo" wire:model="motivo" rows="3" maxlength="500" autofocus
                                  class="{{ $campo }} w-full" placeholder="Ex.: desligamento da empresa"></textarea>
                    </x-ui.campo>

                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="cancelarDesativacao" class="text-sm font-medium text-slate-600 hover:text-slate-900">Cancelar</button>
                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700">Desativar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

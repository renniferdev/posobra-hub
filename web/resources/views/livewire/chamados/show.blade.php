@php
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
    $rotulo = 'mb-1.5 block text-sm font-medium text-slate-700';
    $unidade = $chamado->unidade;
    $cliente = $unidade->cliente;
    $sla = $chamado->situacaoSla();
@endphp

<div class="space-y-5">
    {{-- O aviso fica dentro do componente: assim aparece tanto depois de um redirecionamento quanto depois de uma ação da própria tela --}}
    <x-ui.alerta />

    <a href="{{ route('chamados.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <x-ui.icon nome="voltar" class="size-4" /> Voltar para os chamados
    </a>

    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Coluna principal --}}
        <div class="space-y-5 lg:col-span-2">
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-500">Chamado</p>
                        <h2 class="text-xl font-semibold tracking-tight text-slate-900">#{{ $chamado->id }} · {{ $chamado->categoria->nome }}</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :classes="$chamado->prioridade->classes()">{{ $chamado->prioridade->rotulo() }}</x-ui.badge>
                        <x-ui.badge :classes="$chamado->status->classes()">{{ $chamado->status->rotulo() }}</x-ui.badge>
                    </div>
                </div>

                <p class="mt-4 whitespace-pre-line rounded-lg bg-slate-50 px-4 py-3 text-sm leading-relaxed text-slate-800">{{ $chamado->descricao }}</p>

                <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Empreendimento</dt>
                        <dd class="font-medium text-slate-800">{{ $unidade->empreendimento->nome }}</dd>
                        <dd class="text-xs text-slate-500">{{ $unidade->empreendimento->cidade }}/{{ $unidade->empreendimento->uf }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Unidade</dt>
                        <dd class="font-medium text-slate-800">Bloco {{ $unidade->bloco }} · apto {{ $unidade->numero }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Cliente</dt>
                        @if ($cliente)
                            <dd class="font-medium text-slate-800">{{ $cliente->nome }}</dd>
                            <dd class="text-xs text-slate-500">{{ $cliente->telefone }} · {{ $cliente->email }}</dd>
                        @else
                            <dd class="text-slate-500">Unidade sem cliente cadastrado</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-slate-500">Aberto em</dt>
                        <dd class="font-medium text-slate-800">{{ $chamado->aberto_em->translatedFormat('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            {{-- Atualizar atendimento: gestor, atendente e técnico da equipe --}}
            @can('atualizar', $chamado)
                <x-ui.card titulo="Atualizar atendimento">
                    <form wire:submit="atualizar" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="novoStatus" class="{{ $rotulo }}">Status</label>
                                <select id="novoStatus" wire:model.live="novoStatus" class="{{ $campo }}">
                                    @foreach ($statusLista as $s) <option value="{{ $s->value }}">{{ $s->rotulo() }}</option> @endforeach
                                </select>
                                @error('novoStatus') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="novaPrioridade" class="{{ $rotulo }}">Prioridade</label>
                                <select id="novaPrioridade" wire:model.live="novaPrioridade" @disabled(! $podeAlterarPrioridade)
                                        class="{{ $campo }} disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500">
                                    @foreach ($prioridades as $p) <option value="{{ $p->value }}">{{ $p->rotulo() }}</option> @endforeach
                                </select>
                                @error('novaPrioridade') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @if (! $podeAlterarPrioridade && $chamado->status->finalizado())
                            <p class="text-xs text-slate-500">Chamado {{ mb_strtolower($chamado->status->rotulo()) }}: a prioridade só pode ser alterada pelo gestor ao reabri-lo.</p>
                        @endif

                        @if ($previaPrazo)
                            <div class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm text-amber-900">
                                <x-ui.icon nome="relogio" class="mt-0.5 size-4 shrink-0" />
                                <p>Prazo do SLA: de <strong>{{ $chamado->prazo_sla_em->format('d/m/Y H:i') }}</strong> para <strong>{{ $previaPrazo->format('d/m/Y H:i') }}</strong>. Escreva o motivo na observação.</p>
                            </div>
                        @endif

                        <div class="grid gap-4">
                            <div>
                                <label for="observacao" class="{{ $rotulo }}">Observação <span class="font-normal text-slate-400">(obrigatória ao mudar a prioridade)</span></label>
                                <textarea id="observacao" wire:model="observacao" rows="2" maxlength="1000"
                                          placeholder="Ex.: Equipe esteve no local e fotografou o problema."
                                          class="{{ $campo }}"></textarea>
                                @error('observacao') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" wire:loading.attr="disabled" wire:target="atualizar"
                                    class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                                <span wire:loading.remove wire:target="atualizar">Salvar atualização</span>
                                <span wire:loading wire:target="atualizar">Salvando...</span>
                            </button>
                        </div>
                    </form>
                </x-ui.card>
            @endcan

            {{-- Linha do tempo --}}
            <x-ui.card titulo="Histórico do chamado">
                @if ($chamado->historico->isEmpty())
                    <x-ui.vazio titulo="Sem registros ainda" class="py-6" />
                @else
                    <ol class="relative ml-2 space-y-6 border-l border-slate-200">
                        @foreach ($chamado->historico as $registro)
                            <li class="ml-5" wire:key="hist-{{ $registro->id }}">
                                <span class="absolute -left-[7px] mt-1.5 size-3.5 rounded-full border-2 border-white bg-teal-500 ring-1 ring-teal-200"></span>
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                    <p class="text-sm font-medium text-slate-800">{{ $registro->rotuloAcao() }}</p>
                                    <time class="text-xs text-slate-400" datetime="{{ $registro->criado_em->toIso8601String() }}">
                                        {{ $registro->criado_em->translatedFormat('d/m/Y H:i') }}
                                    </time>
                                </div>
                                @php([$resumo, $nota] = $registro->partes())
                                @if ($resumo)
                                    <p class="mt-0.5 text-sm text-slate-600">{{ $resumo }}</p>
                                @endif
                                @if ($nota)
                                    <p class="mt-1.5 whitespace-pre-line rounded-md border-l-4 border-teal-500 bg-teal-50 px-3 py-2 text-sm font-medium text-teal-900">{{ $nota }}</p>
                                @endif
                                <p class="mt-0.5 text-xs text-slate-400">por {{ $registro->usuario?->name ?? 'usuário removido' }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        </div>

        {{-- Coluna lateral --}}
        <div class="space-y-5">
            <x-ui.card titulo="Prazo (SLA)">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Situação</dt>
                        <dd><x-chamados.sla :chamado="$chamado" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Prazo</dt>
                        <dd class="font-medium text-slate-800">{{ $chamado->prazo_sla_em->translatedFormat('d/m/Y H:i') }}</dd>
                    </div>
                    @if ($chamado->concluido_em)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Concluído em</dt>
                            <dd class="font-medium text-slate-800">{{ $chamado->concluido_em->translatedFormat('d/m/Y H:i') }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>

            <x-ui.card titulo="Equipe responsável">
                @can('atribuirEquipe', $chamado)
                    <form wire:submit="atribuirEquipe" class="space-y-3">
                        <select wire:model="equipeId" class="{{ $campo }}" aria-label="Equipe responsável">
                            <option value="">Sem equipe</option>
                            @foreach ($equipes as $e) <option value="{{ $e->id }}">{{ $e->nome }} · {{ $e->regional }}</option> @endforeach
                        </select>
                        @error('equipeId') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" wire:loading.attr="disabled" wire:target="atribuirEquipe"
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:border-teal-500 hover:text-teal-700 disabled:opacity-60">
                            Atribuir equipe
                        </button>
                    </form>
                @else
                    <p class="text-sm text-slate-700">{{ $chamado->equipe?->nome ?? 'Sem equipe atribuída' }}</p>
                @endcan
            </x-ui.card>

            <x-ui.card titulo="Vistorias">
                @forelse ($chamado->vistorias as $vistoria)
                    <div class="border-b border-slate-100 py-3 text-sm first:pt-0 last:border-0 last:pb-0" wire:key="vist-{{ $vistoria->id }}">
                        <p class="font-medium text-slate-800">{{ $vistoria->data_hora->translatedFormat('d/m/Y H:i') }}</p>
                        <p class="text-xs text-slate-500">{{ $vistoria->equipe->nome }}</p>
                        <p class="mt-1 text-slate-600">{{ $vistoria->resultado ?? 'Agendada, ainda sem resultado.' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Nenhuma vistoria registrada.</p>
                @endforelse
            </x-ui.card>
        </div>
    </div>
</div>

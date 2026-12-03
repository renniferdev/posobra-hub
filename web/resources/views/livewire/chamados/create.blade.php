@php
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
    $rotulo = 'mb-1.5 block text-sm font-medium text-slate-700';
@endphp

<div class="mx-auto max-w-3xl space-y-5">
    <a href="{{ route('chamados.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <x-ui.icon nome="voltar" class="size-4" /> Voltar para os chamados
    </a>

    <form wire:submit="salvar" class="space-y-5">
        <x-ui.card titulo="Onde é o problema?">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="empreendimentoId" class="{{ $rotulo }}">Empreendimento</label>
                    <select id="empreendimentoId" wire:model.live="empreendimentoId" class="{{ $campo }}">
                        <option value="">Selecione...</option>
                        @foreach ($empreendimentos as $e) <option value="{{ $e->id }}">{{ $e->nome }}</option> @endforeach
                    </select>
                    @error('empreendimentoId') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="unidadeId" class="{{ $rotulo }}">Unidade</label>
                    <select id="unidadeId" wire:model.live="unidadeId" class="{{ $campo }} disabled:bg-slate-50 disabled:text-slate-400" @disabled($empreendimentoId === '')>
                        <option value="">{{ $empreendimentoId === '' ? 'Escolha o empreendimento primeiro' : 'Selecione...' }}</option>
                        @foreach ($unidades as $u)
                            <option value="{{ $u->id }}">Bloco {{ $u->bloco }} · apto {{ $u->numero }}{{ $u->cliente ? ' — '.$u->cliente->nome : ' — sem cliente' }}</option>
                        @endforeach
                    </select>
                    @error('unidadeId') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($unidadeSelecionada?->cliente)
                <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    Cliente: <strong class="text-slate-800">{{ $unidadeSelecionada->cliente->nome }}</strong>
                    · {{ $unidadeSelecionada->cliente->telefone }} · {{ $unidadeSelecionada->cliente->email }}
                </p>
            @endif
        </x-ui.card>

        <x-ui.card titulo="O que aconteceu?">
            <label for="descricao" class="{{ $rotulo }}">Descrição do problema</label>
            {{-- Ao digitar, o sistema sugere categoria e prioridade pelas palavras do texto --}}
            <textarea id="descricao" wire:model.live.debounce.500ms="descricao" rows="4" maxlength="2000"
                      placeholder="Ex.: Vazamento embaixo da pia da cozinha, o armário está sempre molhado."
                      class="{{ $campo }}"></textarea>
            @error('descricao') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($sugestao)
                <div class="mt-3 flex items-start gap-2.5 rounded-lg border border-teal-200 bg-teal-50 px-3.5 py-3 text-sm text-teal-900" role="status">
                    <x-ui.icon nome="ferramenta" class="mt-0.5 size-4 shrink-0" />
                    <p>
                        <strong>Sugestão automática:</strong>
                        @if ($sugestao['categoria'])
                            categoria <strong>{{ $sugestao['categoria'] }}</strong>,
                        @else
                            nenhuma categoria reconhecida,
                        @endif
                        prioridade <strong>{{ \App\Enums\PrioridadeChamado::from($sugestao['prioridade'])->rotulo() }}</strong>.
                        @if ($sugestao['palavras'])
                            <span class="text-teal-700">Palavras encontradas: {{ implode(', ', $sugestao['palavras']) }}.</span>
                        @endif
                        <span class="block text-xs text-teal-700">Você pode mudar os campos abaixo se achar melhor.</span>
                    </p>
                </div>
            @endif

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="categoriaId" class="{{ $rotulo }}">Categoria</label>
                    <select id="categoriaId" wire:model.live="categoriaId" class="{{ $campo }}">
                        <option value="">Selecione...</option>
                        @foreach ($categorias as $c) <option value="{{ $c->id }}">{{ $c->nome }}</option> @endforeach
                    </select>
                    @error('categoriaId') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="prioridade" class="{{ $rotulo }}">Prioridade</label>
                    <select id="prioridade" wire:model.live="prioridade" class="{{ $campo }}">
                        @foreach ($prioridades as $p) <option value="{{ $p->value }}">{{ $p->rotulo() }}</option> @endforeach
                    </select>
                    @error('prioridade') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($prazoPrevisto)
                <p class="mt-4 flex items-center gap-2 text-sm text-slate-600">
                    <x-ui.icon nome="relogio" class="size-4 text-slate-400" />
                    Prazo do SLA: <strong class="text-slate-800">{{ $prazoPrevisto['horas'] }} horas</strong>
                    (vence em {{ $prazoPrevisto['data']->translatedFormat('d/m/Y \à\s H:i') }})
                </p>
            @endif
        </x-ui.card>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('chamados.index') }}" wire:navigate class="rounded-lg px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-200/60">Cancelar</a>
            <button type="submit" wire:loading.attr="disabled" wire:target="salvar"
                    class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                <span wire:loading.remove wire:target="salvar">Abrir chamado</span>
                <span wire:loading wire:target="salvar">Salvando...</span>
            </button>
        </div>
    </form>
</div>

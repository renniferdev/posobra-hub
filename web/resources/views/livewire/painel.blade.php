@php
    $primeiroNome = explode(' ', auth()->user()->name)[0];
    $tecnico = auth()->user()->perfil === \App\Enums\Perfil::Tecnico;

    // Configurações dos gráficos (formato do Chart.js), montadas aqui e entregues ao JavaScript.
    $rotuloEixo = ['ticks' => ['precision' => 0], 'grid' => ['color' => '#f1f5f9']];
    $graficos = [
        'status' => [
            'type' => 'doughnut',
            'data' => [
                'labels' => $dados['porStatus']->pluck('rotulo'),
                'datasets' => [['data' => $dados['porStatus']->pluck('total'), 'backgroundColor' => $dados['porStatus']->pluck('cor'), 'borderWidth' => 2, 'borderColor' => '#fff']],
            ],
            'options' => ['maintainAspectRatio' => false, 'cutout' => '66%', 'plugins' => ['legend' => ['position' => 'bottom']]],
        ],
        'semana' => [
            'type' => 'bar',
            'data' => [
                'labels' => $dados['porSemana']->pluck('rotulo'),
                'datasets' => [['label' => 'Chamados abertos', 'data' => $dados['porSemana']->pluck('total'), 'backgroundColor' => '#14b8a6', 'borderRadius' => 6]],
            ],
            'options' => ['maintainAspectRatio' => false, 'plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => $rotuloEixo, 'x' => ['grid' => ['display' => false]]]],
        ],
        'categoria' => [
            'type' => 'bar',
            'data' => [
                'labels' => $dados['porCategoria']->pluck('nome'),
                'datasets' => [['data' => $dados['porCategoria']->pluck('total'), 'backgroundColor' => '#0d9488', 'borderRadius' => 4]],
            ],
            'options' => ['indexAxis' => 'y', 'maintainAspectRatio' => false, 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => $rotuloEixo, 'y' => ['grid' => ['display' => false]]]],
        ],
        'empreendimento' => [
            'type' => 'bar',
            'data' => [
                'labels' => $dados['porEmpreendimento']->pluck('nome'),
                'datasets' => [['data' => $dados['porEmpreendimento']->pluck('total'), 'backgroundColor' => '#6366f1', 'borderRadius' => 4]],
            ],
            'options' => ['indexAxis' => 'y', 'maintainAspectRatio' => false, 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => $rotuloEixo, 'y' => ['grid' => ['display' => false]]]],
        ],
    ];
    $temDados = $dados['porStatus']->sum('total') > 0;

    // Clicar numa fatia/barra abre a lista de Chamados já filtrada (mesmos filtros do painel + o da fatia).
    $lista = fn (array $extras = []) => route('chamados.index', $filtro->parametrosLista($extras));
    $graficos['status']['urls'] = $dados['porStatus']->map(fn ($s) => $lista(['status' => $s['valor']]))->all();
    $graficos['categoria']['urls'] = $dados['porCategoria']->map(fn ($c) => $lista(['categoria' => $c->id]))->all();
    // Barra de empreendimento: o filtro de empreendimento do painel é trocado pelo da barra.
    $graficos['empreendimento']['urls'] = $dados['porEmpreendimento']->map(
        fn ($e) => route('chamados.index', [...$filtro->parametrosLista(), 'empreendimento' => $e->id])
    )->all();

    // Muda sempre que um filtro muda: faz o Livewire recriar os gráficos (eles ficam em wire:ignore).
    $chave = md5(json_encode($filtro->parametrosLista()));
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Olá, {{ $primeiroNome }}</h2>
        <p class="text-sm text-slate-500">
            {{ $tecnico ? 'Resumo dos chamados da sua equipe.' : 'Resumo da operação de assistência técnica.' }}
        </p>
    </div>

    {{-- Filtros (aplicados no servidor): período de abertura e empreendimento --}}
    <x-ui.card>
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-auto sm:min-w-44">
                <label for="filtro-periodo" class="mb-1 block text-xs font-medium text-slate-500">Período (abertura)</label>
                <select id="filtro-periodo" wire:model.live="periodo" class="{{ $campo }}">
                    <option value="">Todo o período</option>
                    @foreach (\App\Services\Painel\FiltroPainel::PERIODOS as $valor => $rotulo)
                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>

            @if ($periodo === 'personalizado')
                <div class="w-full sm:w-auto">
                    <label for="filtro-de" class="mb-1 block text-xs font-medium text-slate-500">De</label>
                    <input id="filtro-de" type="date" wire:model.live="de" max="{{ $ate ?: now()->format('Y-m-d') }}" class="{{ $campo }}">
                </div>
                <div class="w-full sm:w-auto">
                    <label for="filtro-ate" class="mb-1 block text-xs font-medium text-slate-500">Até</label>
                    <input id="filtro-ate" type="date" wire:model.live="ate" min="{{ $de }}" class="{{ $campo }}">
                </div>
            @endif

            <div class="w-full sm:w-auto sm:min-w-56">
                <label for="filtro-empreendimento" class="mb-1 block text-xs font-medium text-slate-500">Empreendimento</label>
                <select id="filtro-empreendimento" wire:model.live="empreendimento" class="{{ $campo }}">
                    <option value="">Todos</option>
                    @foreach ($empreendimentos as $e) <option value="{{ $e->id }}">{{ $e->nome }}</option> @endforeach
                </select>
            </div>

            <div class="flex items-center gap-3 pb-2 text-sm">
                <span wire:loading.delay class="text-slate-400">Atualizando...</span>
                @if ($filtrando)
                    <button type="button" wire:click="limparFiltros" class="font-medium text-teal-700 hover:underline">Limpar filtros</button>
                @endif
            </div>
        </div>

        @if ($filtro->descricaoPeriodo())
            <p class="mt-3 text-xs text-slate-500">
                Considerando chamados abertos {{ $filtro->descricaoPeriodo() }}. O gráfico semanal e a carga por equipe não seguem o período.
                @if ($dados['periodoAnterior'])
                    Comparação com o período anterior ({{ $dados['periodoAnterior'] }}).
                @else
                    Sem período anterior comparável: escolha as duas datas para comparar.
                @endif
            </p>
        @elseif ($periodo === 'personalizado')
            <p class="mt-3 text-xs text-slate-500">Escolha a data inicial e/ou a final para filtrar.</p>
        @endif
    </x-ui.card>

    {{-- Indicadores (os cartões de vencidos e concluídos abrem a lista de Chamados filtrada).
         Com período de 7/30/90 dias ou personalizado (2 datas), cada um compara com o período anterior. --}}
    @php
        $cmp = $dados['comparacoes'];
    @endphp
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
        <x-ui.metrica class="xl:col-span-2" rotulo="Chamados em andamento" :valor="$dados['abertos']" icone="lista" tom="sky" detalhe="Abertos + em atendimento"
                      :comparacao="$cmp['abertos'] ?? null" />
        <x-ui.metrica class="xl:col-span-2" rotulo="Vencidos no SLA" :valor="$dados['vencidos']" icone="alerta" tom="red" detalhe="Em andamento e fora do prazo"
                      :href="$lista(['vencidos' => 1])" :comparacao="$cmp['vencidos'] ?? null" />
        <x-ui.metrica class="xl:col-span-2" :rotulo="$dados['rotuloConcluidos']" :valor="$dados['concluidos']" icone="check" tom="emerald"
                      :href="$lista(['status' => 'concluido'])" :comparacao="$cmp['concluidos'] ?? null" />
        <x-ui.metrica class="xl:col-span-2" rotulo="Tempo médio"
                      :valor="$dados['tempoMedioHoras'] === null ? '—' : number_format($dados['tempoMedioHoras'], 1, ',', '.').' h'"
                      icone="relogio" tom="amber" :detalhe="$dados['detalheTempoMedio']" :comparacao="$cmp['tempoMedio'] ?? null" />
        <x-ui.metrica class="sm:col-span-2 xl:col-span-4" rotulo="Cumprimento do SLA"
                      :valor="$dados['slaPercentual'] === null ? '—' : number_format($dados['slaPercentual'], 1, ',', '.').'%'"
                      icone="check" tom="teal" :comparacao="$cmp['sla'] ?? null"
                      :detalhe="$dados['concluidos'] === 0 ? 'Sem chamados concluídos para calcular' : $dados['concluidosNoPrazo'].' de '.$dados['concluidos'].' concluídos dentro do prazo'">
            @if ($dados['slaPercentual'] !== null)
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $dados['slaPercentual'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Cumprimento do SLA">
                    <div class="h-full rounded-full {{ $dados['slaPercentual'] >= 80 ? 'bg-emerald-500' : ($dados['slaPercentual'] >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $dados['slaPercentual'] }}%"></div>
                </div>
            @endif
        </x-ui.metrica>
    </div>

    {{-- Chamados vencidos: os mais atrasados primeiro (quem vê o quê já vem resolvido pelo escopo visiveisPara) --}}
    <x-ui.card titulo="Chamados vencidos no SLA (mais atrasados primeiro)">
        @if ($dados['vencidosLista']->isEmpty())
            <x-ui.vazio icone="check" titulo="Nenhum chamado vencido" descricao="Tudo dentro do prazo para os filtros escolhidos." class="py-8" />
        @else
            <x-ui.tabela>
                <table class="w-full min-w-[44rem] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Chamado</th>
                            <th class="px-4 py-3">Prioridade</th>
                            <th class="px-4 py-3">Equipe</th>
                            <th class="px-4 py-3 text-right">Atraso</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dados['vencidosLista'] as $chamado)
                            <tr wire:key="vencido-{{ $chamado->id }}" class="transition hover:bg-slate-50">
                                <td class="max-w-sm px-4 py-3">
                                    <a href="{{ route('chamados.show', $chamado) }}" wire:navigate class="group block">
                                        <span class="font-medium text-slate-900 group-hover:text-teal-700">#{{ $chamado->id }} · {{ $chamado->categoria->nome }}</span>
                                        <span class="block truncate text-xs text-slate-500">
                                            {{ $chamado->unidade->empreendimento->nome }} · Bloco {{ $chamado->unidade->bloco }}, apto {{ $chamado->unidade->numero }}
                                        </span>
                                    </a>
                                </td>
                                <td class="px-4 py-3"><x-ui.badge :classes="$chamado->prioridade->classes()">{{ $chamado->prioridade->rotulo() }}</x-ui.badge></td>
                                <td class="px-4 py-3 text-slate-600">{{ $chamado->equipe?->nome ?? 'Sem equipe' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-red-700">{{ $chamado->atrasoEmTexto() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-ui.tabela>

            @if ($dados['vencidos'] > $dados['vencidosLista']->count())
                <p class="mt-5 text-sm">
                    <a href="{{ $lista(['vencidos' => 1]) }}" wire:navigate class="font-medium text-teal-700 hover:underline">
                        Ver os {{ $dados['vencidos'] }} chamados vencidos na lista →
                    </a>
                </p>
            @else
                <p class="mt-5 text-sm">
                    <a href="{{ $lista(['vencidos' => 1]) }}" wire:navigate class="font-medium text-teal-700 hover:underline">Abrir na lista de chamados →</a>
                </p>
            @endif
        @endif
    </x-ui.card>

    @if (! $temDados)
        <x-ui.card>
            <x-ui.vazio titulo="Ainda não há chamados para mostrar" descricao="Quando houver chamados, os gráficos aparecem aqui." />
        </x-ui.card>
    @else
        <div class="grid gap-4 lg:grid-cols-3">
            <x-ui.card titulo="Chamados por status (clique para filtrar)">
                {{-- wire:ignore: o Livewire não mexe no gráfico, quem desenha é o Chart.js --}}
                <div wire:ignore wire:key="g-status-{{ $chave }}" class="h-64"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['status']))"></canvas></div>
            </x-ui.card>

            <x-ui.card titulo="Chamados abertos por semana (8 semanas)" class="lg:col-span-2">
                <div wire:ignore wire:key="g-semana-{{ $chave }}" class="h-64"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['semana']))"></canvas></div>
            </x-ui.card>

            <x-ui.card titulo="Chamados por categoria (clique para filtrar)" class="lg:col-span-1">
                <div wire:ignore wire:key="g-categoria-{{ $chave }}" class="h-72"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['categoria']))"></canvas></div>
            </x-ui.card>

            <x-ui.card titulo="Chamados por empreendimento (clique para filtrar)" class="lg:col-span-2">
                <div wire:ignore wire:key="g-empreendimento-{{ $chave }}" class="h-72"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['empreendimento']))"></canvas></div>
            </x-ui.card>
        </div>
    @endif

    {{-- Atendimento por categoria e carga por equipe --}}
    <div class="grid gap-4 lg:grid-cols-2">
        <x-ui.card titulo="Atendimento por categoria (concluídos)" class="min-w-0">
            @if ($dados['atendimentoPorCategoria']->isEmpty())
                <x-ui.vazio icone="check" titulo="Nenhum chamado concluído" descricao="O tempo médio e o SLA por categoria aparecem quando houver concluídos." class="py-8" />
            @else
                <x-ui.tabela>
                    <table class="w-full min-w-[26rem] text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Categoria</th>
                                <th class="px-4 py-3 text-right">Concluídos</th>
                                <th class="px-4 py-3 text-right">Tempo médio</th>
                                <th class="px-4 py-3 text-right">No prazo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($dados['atendimentoPorCategoria'] as $linha)
                                <tr wire:key="atend-{{ $linha->id }}">
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ $linha->nome }}</td>
                                    <td class="px-4 py-3 text-right text-slate-600">{{ $linha->total }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-slate-600">{{ $linha->horas === null ? '—' : number_format($linha->horas, 1, ',', '.').' h' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium {{ $linha->percentual !== null && $linha->percentual >= 80 ? 'text-emerald-700' : ($linha->percentual !== null && $linha->percentual >= 50 ? 'text-amber-700' : 'text-red-700') }}">
                                        {{ $linha->percentual === null ? '—' : number_format($linha->percentual, 1, ',', '.').'%' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-ui.tabela>
            @endif
        </x-ui.card>

        <x-ui.card titulo="Carga por equipe (em andamento agora)" class="min-w-0">
            @if ($dados['cargaPorEquipe']->isEmpty())
                <x-ui.vazio titulo="Nenhuma equipe para mostrar" descricao="Cadastre equipes para acompanhar a carga de trabalho." class="py-8" />
            @else
                <ul class="space-y-4">
                    @foreach ($dados['cargaPorEquipe'] as $equipe)
                        <li wire:key="carga-{{ $equipe['id'] ?? 'sem' }}">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="min-w-0 truncate font-medium text-slate-800">
                                    {{ $equipe['nome'] }}
                                    @if ($equipe['sobrecarregada'])
                                        <x-ui.badge classes="bg-red-50 text-red-700 ring-red-200">Sobrecarregada</x-ui.badge>
                                    @endif
                                </span>
                                <span class="shrink-0 text-slate-600">
                                    {{ $equipe['abertos'] }} {{ $equipe['abertos'] === 1 ? 'chamado' : 'chamados' }}
                                    @if ($equipe['vencidos'] > 0)<span class="text-red-600">· {{ $equipe['vencidos'] }} {{ $equipe['vencidos'] === 1 ? 'vencido' : 'vencidos' }}</span>@endif
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $equipe['sobrecarregada'] ? 'bg-red-500' : 'bg-teal-500' }}" style="width: {{ $equipe['largura'] }}%"></div>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-400">{{ number_format($equipe['percentual'], 1, ',', '.') }}% dos chamados em andamento</p>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-xs text-slate-400">"Sobrecarregada" = mais de 25% acima da média de chamados por equipe.</p>
            @endif
        </x-ui.card>
    </div>

    {{-- Vencendo nas próximas 24 h --}}
    <x-ui.card titulo="Vencendo nas próximas 24 horas">
        @if ($dados['vencendo']->isEmpty())
            <x-ui.vazio icone="check" titulo="Nenhum chamado vencendo nas próximas 24 horas" descricao="Tudo dentro do prazo por enquanto." class="py-8" />
        @else
            <ul class="-my-2 divide-y divide-slate-100">
                @foreach ($dados['vencendo'] as $chamado)
                    <li wire:key="vencendo-{{ $chamado->id }}">
                        <a href="{{ route('chamados.show', $chamado) }}" wire:navigate
                           class="-mx-2 flex items-center justify-between gap-4 rounded-lg px-2 py-3 transition hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">
                                    #{{ $chamado->id }} · {{ $chamado->categoria->nome }}
                                </p>
                                <p class="truncate text-xs text-slate-500">
                                    {{ $chamado->unidade->empreendimento->nome }} · Bloco {{ $chamado->unidade->bloco }}, apto {{ $chamado->unidade->numero }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <x-ui.badge :classes="$chamado->prioridade->classes()">{{ $chamado->prioridade->rotulo() }}</x-ui.badge>
                                <span class="w-32 text-right text-xs font-medium text-amber-700">vence {{ $chamado->prazo_sla_em->diffForHumans() }}</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>

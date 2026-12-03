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
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Olá, {{ $primeiroNome }}</h2>
        <p class="text-sm text-slate-500">
            {{ $tecnico ? 'Resumo dos chamados da sua equipe.' : 'Resumo da operação de assistência técnica.' }}
        </p>
    </div>

    {{-- Indicadores --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.metrica rotulo="Chamados em andamento" :valor="$dados['abertos']" icone="lista" tom="sky" detalhe="Abertos + em atendimento" />
        <x-ui.metrica rotulo="Vencidos no SLA" :valor="$dados['vencidos']" icone="alerta" tom="red" detalhe="Em andamento e fora do prazo" />
        <x-ui.metrica :rotulo="'Concluídos em '.\App\Services\Painel\Indicadores::DIAS_CONCLUIDOS.' dias'" :valor="$dados['concluidos']" icone="check" tom="emerald" />
        <x-ui.metrica rotulo="Tempo médio"
                      :valor="$dados['tempoMedioHoras'] === null ? '—' : number_format($dados['tempoMedioHoras'], 1, ',', '.').' h'"
                      icone="relogio" tom="amber" detalhe="Atendimento, últimos 30 dias" />
    </div>

    @if (! $temDados)
        <x-ui.card>
            <x-ui.vazio titulo="Ainda não há chamados para mostrar" descricao="Quando houver chamados, os gráficos aparecem aqui." />
        </x-ui.card>
    @else
        <div class="grid gap-4 lg:grid-cols-3">
            <x-ui.card titulo="Chamados por status">
                {{-- wire:ignore: o Livewire não mexe no gráfico, quem desenha é o Chart.js --}}
                <div wire:ignore class="h-64"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['status']))"></canvas></div>
            </x-ui.card>

            <x-ui.card titulo="Chamados abertos por semana (8 semanas)" class="lg:col-span-2">
                <div wire:ignore class="h-64"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['semana']))"></canvas></div>
            </x-ui.card>

            <x-ui.card titulo="Chamados por categoria" class="lg:col-span-1">
                <div wire:ignore class="h-72"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['categoria']))"></canvas></div>
            </x-ui.card>

            <x-ui.card titulo="Chamados por empreendimento" class="lg:col-span-2">
                <div wire:ignore class="h-72"><canvas x-data x-init="window.criarGrafico($el, @js($graficos['empreendimento']))"></canvas></div>
            </x-ui.card>
        </div>
    @endif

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

@props(['rotulo', 'valor', 'icone', 'tom' => 'teal', 'detalhe' => null, 'href' => null, 'comparacao' => null])

{{-- Cartão de indicador do painel. "tom" escolhe a cor do ícone. Com "href" o cartão inteiro vira um link. --}}
@php
    $tons = [
        'teal' => 'bg-teal-50 text-teal-700',
        'red' => 'bg-red-50 text-red-700',
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'sky' => 'bg-sky-50 text-sky-700',
        'amber' => 'bg-amber-50 text-amber-700',
    ];
@endphp

<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" wire:navigate title="Ver a lista de chamados" @endif
    {{ $attributes->class(['flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm', 'transition hover:border-teal-300 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500' => $href]) }}>
    <span class="flex size-11 shrink-0 items-center justify-center rounded-lg {{ $tons[$tom] ?? $tons['teal'] }}">
        <x-ui.icon :nome="$icone" class="size-5" />
    </span>
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm text-slate-500">{{ $rotulo }}</p>
        <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ $valor }}</p>
        @if ($detalhe)
            <p class="truncate text-xs text-slate-400">{{ $detalhe }}</p>
        @endif
        {{-- Comparação com o período anterior: a seta mostra a direção; a cor, se isso é bom (verde) ou ruim (vermelho) --}}
        @if ($comparacao)
            <p class="mt-1 text-xs font-medium {{ $comparacao->classes() }}" title="{{ $comparacao->texto() }}">
                <span aria-hidden="true">{{ $comparacao->seta() }}</span> {{ $comparacao->texto() }}
            </p>
        @endif
        {{ $slot }}
    </div>
</{{ $href ? 'a' : 'div' }}>

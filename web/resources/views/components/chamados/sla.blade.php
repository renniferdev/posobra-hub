@props(['chamado'])

{{-- Selo de SLA + texto do prazo ("venceu há 3 dias", "vence em 5 horas") --}}
@php
    $situacao = $chamado->situacaoSla();
    $emAndamento = $chamado->status->emAndamento();
@endphp

@if ($situacao)
    <div class="flex flex-col items-start gap-0.5">
        <x-ui.badge :classes="$situacao->classes()">
            <x-ui.icon :nome="$situacao->value === 'vencido' || $situacao->value === 'concluido_com_atraso' ? 'alerta' : ($emAndamento ? 'relogio' : 'check')" class="size-3" />
            {{ $situacao->rotulo() }}
        </x-ui.badge>
        @if ($emAndamento)
            <span class="text-xs text-slate-500">
                {{ $chamado->prazo_sla_em->isPast() ? 'venceu' : 'vence' }} {{ $chamado->prazo_sla_em->diffForHumans() }}
            </span>
        @endif
    </div>
@else
    <span class="text-xs text-slate-400">—</span>
@endif

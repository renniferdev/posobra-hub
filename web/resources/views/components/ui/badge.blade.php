@props(['classes' => 'bg-slate-100 text-slate-600 ring-slate-500/20'])

{{-- Selo colorido. As cores vêm dos enums (StatusChamado, PrioridadeChamado, SlaSituacao). --}}
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {$classes}"]) }}>
    {{ $slot }}
</span>

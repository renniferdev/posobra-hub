@props(['titulo', 'descricao' => null, 'icone' => 'caixa'])

{{-- Estado vazio: o que mostrar quando uma lista não tem nada --}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="mb-3 flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <x-ui.icon :nome="$icone" class="size-6" />
    </span>
    <p class="text-sm font-medium text-slate-700">{{ $titulo }}</p>
    @if ($descricao)
        <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $descricao }}</p>
    @endif
    {{ $slot }}
</div>

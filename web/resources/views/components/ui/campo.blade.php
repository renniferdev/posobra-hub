@props(['nome', 'rotulo', 'dica' => null])

{{-- Campo de formulário: rótulo, o input (slot), dica opcional e a mensagem de erro de validação. --}}
<div {{ $attributes }}>
    <label for="{{ $nome }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $rotulo }}</label>
    {{ $slot }}
    @if ($dica)
        <p class="mt-1 text-xs text-slate-500">{{ $dica }}</p>
    @endif
    @error($nome)
        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

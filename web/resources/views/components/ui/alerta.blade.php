{{-- Mensagem de sucesso (vem de session()->flash('sucesso', '...')). Some sozinha depois de 6 segundos. --}}
@if (session('sucesso'))
    {{-- wire:key novo a cada mensagem: faz o Livewire recriar o aviso (e reiniciar os 6 segundos) --}}
    <div wire:key="alerta-{{ uniqid() }}" x-data="{ aberto: true }" x-init="setTimeout(() => aberto = false, 6000)" x-show="aberto" x-transition
         role="status"
         class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <x-ui.icon nome="check" class="mt-0.5 size-4 shrink-0" />
        <p class="flex-1">{{ session('sucesso') }}</p>
        <button type="button" @click="aberto = false" class="text-emerald-700 hover:text-emerald-900" aria-label="Fechar">
            <x-ui.icon nome="fechar" class="size-4" />
        </button>
    </div>
@endif

{{-- Aviso de erro de regra de negócio (session()->now('erro', '...')) --}}
@if (session('erro'))
    <div wire:key="erro-{{ uniqid() }}" role="alert"
         class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <x-ui.icon nome="alerta" class="mt-0.5 size-4 shrink-0" />
        <p class="flex-1">{{ session('erro') }}</p>
    </div>
@endif

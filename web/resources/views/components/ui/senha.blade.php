@props(['id', 'modelo', 'autocomplete' => 'new-password'])

{{-- Campo de senha com botão de mostrar/ocultar (Alpine: só troca o tipo do input no navegador).
     Também reage ao evento "mostrar-senha", que o botão "Gerar senha" dispara para o usuário poder ver e copiar. --}}
<div class="relative" x-data="{ mostrar: false }" x-on:mostrar-senha.window="mostrar = true">
    <input id="{{ $id }}" x-bind:type="mostrar ? 'text' : 'password'" type="password" wire:model="{{ $modelo }}" autocomplete="{{ $autocomplete }}"
           {{ $attributes->merge(['class' => 'w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20']) }}>
    <button type="button" x-on:click="mostrar = !mostrar"
            x-bind:aria-label="mostrar ? 'Ocultar senha' : 'Mostrar senha'"
            aria-label="Mostrar senha"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 focus:outline-none focus-visible:text-teal-600">
        <span x-show="!mostrar"><x-ui.icon nome="olho" class="size-5" /></span>
        <span x-show="mostrar" x-cloak><x-ui.icon nome="olho-fechado" class="size-5" /></span>
    </button>
</div>

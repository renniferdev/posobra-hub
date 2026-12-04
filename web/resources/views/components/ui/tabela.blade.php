{{--
    Tabela com rolagem horizontal "fixa": quando as colunas não cabem, uma barra de rolagem fica grudada na base da
    área visível enquanto a tabela estiver na tela (como em sites de e-commerce), sem precisar descer até o fim dela.
    A barra de baixo é um espelho da rolagem da tabela (a nativa fica escondida). Só aparece se houver o que rolar.
    Uso: <x-ui.tabela> <table>...</table> </x-ui.tabela>   (aceita class="..." para ajustes, ex.: hidden md:block)
--}}
<div {{ $attributes->class('rounded-xl border border-slate-200 bg-white shadow-sm') }}
     x-data="{
         largo: false, largura: 0, travado: false,
         medir() {
             if (! this.$refs.corpo) return; // a tela já foi trocada (wire:navigate): nada a medir
             this.largura = this.$refs.corpo.scrollWidth;
             this.largo = this.largura > this.$refs.corpo.clientWidth + 1;
         },
         espelhar(de, para) {
             if (this.travado) { this.travado = false; return; }
             if (para.scrollLeft !== de.scrollLeft) { this.travado = true; para.scrollLeft = de.scrollLeft; }
         },
     }"
     x-init="
         const corpo = $refs.corpo;
         const ro = new ResizeObserver(() => medir());
         const mo = new MutationObserver(() => medir());
         ro.observe(corpo);
         mo.observe(corpo, { childList: true, subtree: true });
         medir();
     ">
    <div x-ref="corpo" @scroll="espelhar($refs.corpo, $refs.barra)"
         class="relative overflow-x-auto rounded-xl [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
         :class="largo ? 'rounded-b-none' : ''">
        {{ $slot }}
    </div>

    <div x-ref="barra" x-show="largo" x-cloak @scroll="espelhar($refs.barra, $refs.corpo)"
         class="sticky bottom-0 z-10 overflow-x-auto rounded-b-xl border-t border-slate-200 bg-slate-50"
         aria-hidden="true">
        <div class="h-px" :style="`width: ${largura}px`"></div>
    </div>
</div>

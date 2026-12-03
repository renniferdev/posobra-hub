@props(['titulo' => null])

<section {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    @if ($titulo)
        <header class="border-b border-slate-100 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-800">{{ $titulo }}</h2>
        </header>
    @endif
    <div class="p-5">{{ $slot }}</div>
</section>

{{-- Assinatura do autor. As URLs vêm de config/autor.php (variáveis AUTOR_* do .env). --}}
<footer {{ $attributes->merge(['class' => 'text-xs text-slate-400']) }}>
    <div class="flex flex-col items-center justify-center gap-x-2 gap-y-1 text-center sm:flex-row">
        <span>Projeto fictício de portfólio</span>
        <span class="hidden sm:inline" aria-hidden="true">·</span>
        <span class="inline-flex flex-wrap items-center justify-center gap-x-1.5">
            Desenvolvido por
            <a href="{{ config('autor.portfolio_url') }}" target="_blank" rel="noopener noreferrer"
               class="font-medium text-slate-500 underline-offset-2 hover:text-teal-700 hover:underline">{{ config('autor.nome') }}</a>
            <a href="{{ config('autor.github_url') }}" target="_blank" rel="noopener noreferrer" aria-label="GitHub de {{ config('autor.nome') }}"
               class="text-slate-400 transition hover:text-slate-700">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5a11.5 11.5 0 0 0-3.64 22.41c.58.1.79-.25.79-.56v-2c-3.2.7-3.88-1.37-3.88-1.37-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.83 1.19 3.09 0 4.42-2.69 5.39-5.25 5.68.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.5 11.5 0 0 0 12 .5"/></svg>
            </a>
            <a href="{{ config('autor.linkedin_url') }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn de {{ config('autor.nome') }}"
               class="text-slate-400 transition hover:text-slate-700">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.45 20.45h-3.56v-5.57c0-1.33-.03-3.04-1.85-3.04-1.86 0-2.14 1.45-2.14 2.94v5.67H9.34V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12M7.12 20.45H3.56V9h3.56zM22.22 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.73V1.73C24 .77 23.2 0 22.22 0"/></svg>
            </a>
        </span>
    </div>
</footer>

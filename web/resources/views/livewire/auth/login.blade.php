<div class="flex min-h-screen">
    {{-- Painel de marca: só aparece em telas grandes --}}
    <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-slate-900 p-12 text-white lg:flex">
        <div class="absolute -right-24 -top-24 size-96 rounded-full bg-teal-500/10"></div>
        <div class="absolute -bottom-32 -left-16 size-96 rounded-full bg-teal-500/10"></div>

        <div class="relative flex items-center gap-3">
            <span class="flex size-10 items-center justify-center rounded-xl bg-teal-500 text-slate-900">
                <x-ui.icon nome="ferramenta" />
            </span>
            <span class="text-lg font-semibold tracking-tight">PósObra Hub</span>
        </div>

        <div class="relative max-w-md">
            <h2 class="text-3xl font-semibold leading-tight tracking-tight">Assistência técnica pós-obra, no prazo e sob controle.</h2>
            <p class="mt-4 text-slate-400">Chamados, vistorias e SLA em um só lugar, com a visão que a gestão precisa para reduzir retrabalho.</p>
        </div>

        <p class="relative text-sm text-slate-500">Prumo Habitar Engenharia · projeto fictício de portfólio</p>
    </div>

    <div class="flex w-full flex-col justify-center bg-slate-50 px-6 py-12 lg:w-1/2">
        <div class="mx-auto w-full max-w-sm">
            <div class="mb-8 flex items-center gap-2.5 lg:hidden">
                <span class="flex size-9 items-center justify-center rounded-lg bg-teal-600 text-white">
                    <x-ui.icon nome="ferramenta" class="size-4.5" />
                </span>
                <span class="font-semibold tracking-tight text-slate-900">PósObra Hub</span>
            </div>

            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Entrar</h1>
            <p class="mt-1 text-sm text-slate-500">Use seu e-mail e senha para acessar o sistema.</p>

            <form wire:submit="entrar" class="mt-8 space-y-5">
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">E-mail</label>
                    <input id="email" type="email" wire:model="email" autocomplete="username" autofocus
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    @error('email') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Senha</label>
                    {{-- Alpine: "mostrar" alterna o tipo do campo entre password e text (só no navegador) --}}
                    <div class="relative" x-data="{ mostrar: false }">
                        <input id="password" x-bind:type="mostrar ? 'text' : 'password'" type="password" wire:model="password" autocomplete="current-password"
                               class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <button type="button" x-on:click="mostrar = !mostrar"
                                x-bind:aria-label="mostrar ? 'Ocultar senha' : 'Mostrar senha'"
                                aria-label="Mostrar senha"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 focus:outline-none focus-visible:text-teal-600">
                            <span x-show="!mostrar"><x-ui.icon nome="olho" class="size-5" /></span>
                            <span x-show="mostrar" x-cloak><x-ui.icon nome="olho-fechado" class="size-5" /></span>
                        </button>
                    </div>
                    @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="lembrar" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    Manter conectado
                </label>

                <button type="submit" wire:loading.attr="disabled"
                        class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                    <span wire:loading.remove wire:target="entrar">Entrar</span>
                    <span wire:loading wire:target="entrar">Entrando...</span>
                </button>
            </form>

            @if (config('app.demo'))
                <div class="mt-8 rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Acesso de demonstração</p>
                    <p class="mt-1 text-xs text-slate-500">Dados fictícios. Clique em um perfil para preencher o formulário.</p>
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @foreach ([['Gestor', 'gestor@demo.test'], ['Atendente', 'atendente@demo.test'], ['Técnico', 'tecnico@demo.test']] as [$rotulo, $email])
                            <button type="button" wire:click="preencher('{{ $email }}')"
                                    class="rounded-lg border border-slate-200 px-2 py-2 text-xs font-medium text-slate-700 transition hover:border-teal-500 hover:bg-teal-50 hover:text-teal-700">
                                {{ $rotulo }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <x-ui.rodape class="mt-10" />
    </div>
</div>

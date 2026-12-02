<div class="mx-auto mt-16 max-w-sm">
    <h1 class="mb-1 text-2xl font-semibold text-slate-800">PósObra Hub</h1>
    <p class="mb-6 text-sm text-slate-500">Entre com seu e-mail e senha.</p>

    <form wire:submit="entrar" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-700">E-mail</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" autofocus
                   class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Senha</label>
            <input id="password" type="password" wire:model="password" autocomplete="current-password"
                   class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" wire:model="lembrar"> Manter conectado
        </label>

        <button type="submit"
                class="w-full rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
            <span wire:loading.remove>Entrar</span>
            <span wire:loading>Entrando...</span>
        </button>
    </form>
</div>

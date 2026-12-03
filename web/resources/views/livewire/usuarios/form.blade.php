@php
    $campo = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20';
@endphp

<div class="mx-auto max-w-2xl space-y-5">
    <a href="{{ route('usuarios.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <x-ui.icon nome="voltar" class="size-4" /> Voltar para os usuários
    </a>

    <x-ui.alerta />

    @error('geral')
        <div role="alert" class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <x-ui.icon nome="alerta" class="mt-0.5 size-4 shrink-0" /> <p>{{ $message }}</p>
        </div>
    @enderror

    <x-ui.card :titulo="$titulo">
        {{-- "gerar": cria a senha no navegador, preenche os dois campos e a mostra para o gestor poder copiá-la --}}
        <form wire:submit="salvar" class="space-y-4" novalidate
              x-data="{ gerar() { const s = window.gerarSenha(); ['senha', 'senha_confirmation'].forEach(id => { const el = document.getElementById(id); if (el) { el.value = s; el.dispatchEvent(new Event('input', { bubbles: true })); } }); $dispatch('mostrar-senha'); } }">
            <x-ui.campo nome="name" rotulo="Nome completo">
                <input id="name" type="text" wire:model="name" maxlength="150" autocomplete="off" class="{{ $campo }}">
            </x-ui.campo>

            <x-ui.campo nome="email" rotulo="E-mail">
                <input id="email" type="email" wire:model="email" maxlength="150" autocomplete="off" class="{{ $campo }}">
            </x-ui.campo>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.campo nome="perfil" rotulo="Perfil" :dica="$ehEuMesmo ? 'Você não pode alterar o seu próprio perfil.' : null">
                    <select id="perfil" wire:model.live="perfil" @disabled($ehEuMesmo) class="{{ $campo }} disabled:bg-slate-100 disabled:text-slate-500">
                        @foreach ($perfis as $p)
                            <option value="{{ $p->value }}">{{ $p->rotulo() }}</option>
                        @endforeach
                    </select>
                </x-ui.campo>

                <x-ui.campo nome="equipeId" rotulo="Equipe{{ $perfil === 'tecnico' ? '' : ' (opcional)' }}"
                            :dica="$perfil === 'tecnico' ? 'Obrigatória para técnico: ele só vê os chamados da equipe.' : null">
                    <select id="equipeId" wire:model="equipeId" class="{{ $campo }}">
                        <option value="">Sem equipe</option>
                        @foreach ($equipes as $e)
                            <option value="{{ $e->id }}">{{ $e->nome }}</option>
                        @endforeach
                    </select>
                </x-ui.campo>
            </div>

            @unless ($usuario)
                <div class="space-y-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-medium text-slate-700">Senha inicial</p>
                        <button type="button" x-on:click="gerar()" class="text-sm font-medium text-teal-700 hover:underline">Gerar senha</button>
                    </div>

                    <x-ui.campo nome="senha" rotulo="Senha" dica="Mínimo de 8 caracteres, com letras e números. O usuário troca no primeiro acesso.">
                        <x-ui.senha id="senha" modelo="senha" />
                    </x-ui.campo>

                    <x-ui.campo nome="senha_confirmation" rotulo="Confirmar senha">
                        <x-ui.senha id="senha_confirmation" modelo="senha_confirmation" />
                    </x-ui.campo>

                    <p class="text-xs text-slate-500">Anote a senha antes de salvar: depois de salva ela não é mais exibida.</p>
                </div>
            @endunless

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('usuarios.index') }}" wire:navigate class="text-sm font-medium text-slate-600 hover:text-slate-900">Cancelar</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="salvar"
                        class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:opacity-60">
                    <span wire:loading.remove wire:target="salvar">{{ $usuario ? 'Salvar alterações' : 'Criar usuário' }}</span>
                    <span wire:loading wire:target="salvar">Salvando...</span>
                </button>
            </div>
        </form>
    </x-ui.card>

    @if ($usuario)
        <x-ui.card titulo="Redefinir senha">
            <form wire:submit="redefinirSenha" class="space-y-4" novalidate
                  x-data="{ gerar() { const s = window.gerarSenha(); ['nova_senha', 'nova_senha_confirmation'].forEach(id => { const el = document.getElementById(id); if (el) { el.value = s; el.dispatchEvent(new Event('input', { bubbles: true })); } }); $dispatch('mostrar-senha'); } }">
                <p class="text-sm text-slate-600">
                    Define uma senha provisória: o usuário será obrigado a trocá-la no próximo login e as sessões abertas dele serão encerradas.
                </p>

                <div class="flex justify-end">
                    <button type="button" x-on:click="gerar()" class="text-sm font-medium text-teal-700 hover:underline">Gerar senha</button>
                </div>

                <x-ui.campo nome="nova_senha" rotulo="Nova senha" dica="Mínimo de 8 caracteres, com letras e números.">
                    <x-ui.senha id="nova_senha" modelo="nova_senha" />
                </x-ui.campo>

                <x-ui.campo nome="nova_senha_confirmation" rotulo="Confirmar nova senha">
                    <x-ui.senha id="nova_senha_confirmation" modelo="nova_senha_confirmation" />
                </x-ui.campo>

                <div class="flex justify-end">
                    <button type="submit" wire:loading.attr="disabled" wire:target="redefinirSenha"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:opacity-60">
                        Redefinir senha
                    </button>
                </div>
            </form>
        </x-ui.card>
    @endif
</div>

<?php

namespace App\Services\Usuarios;

use App\Enums\Perfil;
use App\Exceptions\RegraDeUsuarioException;
use App\Models\AuditoriaUsuario;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Todas as regras de negócio da gestão de usuários ficam aqui (as telas só chamam estes métodos).
 * Cada método grava a mudança E o registro de auditoria na mesma transação.
 * Quando uma regra é violada, lança RegraDeUsuarioException com a mensagem para a tela.
 */
class UsuarioService
{
    /** Cria o usuário com senha inicial; ele é obrigado a trocá-la no primeiro login. */
    public function criar(User $ator, array $dados): User
    {
        if (config('app.demo')) {
            $criados = User::whereNotNull('criado_por')->count();
            if ($criados >= config('demo.limite_usuarios_criados')) {
                throw new RegraDeUsuarioException('Limite da demonstração atingido: não é possível criar mais usuários. Use "php artisan demo:resetar" para voltar ao início.');
            }
        }

        $perfil = $dados['perfil'];
        $this->exigirEquipeDoTecnico($perfil, $dados['equipe_id'] ?? null);

        return DB::transaction(function () use ($ator, $dados, $perfil) {
            $novo = User::create([
                'name' => $dados['name'],
                'email' => Str::lower($dados['email']),
                'password' => $dados['senha'], // o cast "hashed" do model grava só o hash
                'perfil' => $perfil,
                'equipe_id' => $dados['equipe_id'] ?? null,
                'deve_trocar_senha' => false, // a senha definida pelo gestor já vale; o usuário troca quando quiser (/trocar-senha)
                'criado_por' => $ator->id,
            ]);

            AuditoriaUsuario::registrar($ator, $novo, 'criado', ['perfil' => $perfil->rotulo()]);

            return $novo;
        });
    }

    /** Edita nome, e-mail, perfil e equipe. */
    public function atualizar(User $ator, User $alvo, array $dados): User
    {
        $this->bloquearSeProtegido($alvo);

        $perfil = $dados['perfil'];
        $this->exigirEquipeDoTecnico($perfil, $dados['equipe_id'] ?? null);

        $mudouPerfil = $perfil !== $alvo->perfil;

        if ($mudouPerfil && $alvo->is($ator)) {
            throw new RegraDeUsuarioException('Você não pode alterar o seu próprio perfil.');
        }

        if ($mudouPerfil && $alvo->perfil === Perfil::Gestor) {
            $this->exigirOutroGestorAtivo($alvo);
        }

        return DB::transaction(function () use ($ator, $alvo, $dados, $perfil, $mudouPerfil) {
            $perfilAntigo = $alvo->perfil;

            $alvo->fill([
                'name' => $dados['name'],
                'email' => Str::lower($dados['email']),
                'perfil' => $perfil,
                'equipe_id' => $dados['equipe_id'] ?? null,
            ]);

            $campos = collect(['name' => 'nome', 'email' => 'e-mail', 'equipe_id' => 'equipe'])
                ->filter(fn ($rotulo, $campo) => $alvo->isDirty($campo))
                ->values()->all();

            $alvo->save();

            if ($mudouPerfil) {
                AuditoriaUsuario::registrar($ator, $alvo, 'perfil_alterado', ['de' => $perfilAntigo->rotulo(), 'para' => $perfil->rotulo()]);
            }
            if ($campos) {
                AuditoriaUsuario::registrar($ator, $alvo, 'dados_alterados', ['campos' => $campos]);
            }

            return $alvo;
        });
    }

    /** Define uma nova senha (vale direto, sem troca obrigatória). Encerra as sessões dele. */
    public function redefinirSenha(User $ator, User $alvo, string $senha): void
    {
        $this->bloquearSeProtegido($alvo);

        DB::transaction(function () use ($ator, $alvo, $senha) {
            $alvo->forceFill(['password' => $senha, 'deve_trocar_senha' => false, 'remember_token' => Str::random(60)])->save();
            $this->encerrarSessoes($alvo);

            AuditoriaUsuario::registrar($ator, $alvo, 'senha_redefinida');
        });
    }

    /** Desativa (sem excluir): não loga mais, as sessões acabam e fica registrado quem, quando e por quê. */
    public function desativar(User $ator, User $alvo, string $motivo): void
    {
        $this->bloquearSeProtegido($alvo);

        if ($alvo->is($ator)) {
            throw new RegraDeUsuarioException('Você não pode desativar a si mesmo.');
        }

        if (! $alvo->ativo) {
            return;
        }

        if ($alvo->perfil === Perfil::Gestor) {
            $this->exigirOutroGestorAtivo($alvo);
        }

        DB::transaction(function () use ($ator, $alvo, $motivo) {
            $alvo->forceFill([
                'ativo' => false,
                'desativado_por' => $ator->id,
                'desativado_em' => now(),
                'motivo_desativacao' => $motivo,
                'remember_token' => Str::random(60), // invalida o "manter conectado"
            ])->save();

            $this->encerrarSessoes($alvo);

            AuditoriaUsuario::registrar($ator, $alvo, 'desativado', ['motivo' => $motivo]);
        });
    }

    public function reativar(User $ator, User $alvo): void
    {
        $this->bloquearSeProtegido($alvo);

        if ($alvo->ativo) {
            return;
        }

        DB::transaction(function () use ($ator, $alvo) {
            $alvo->forceFill(['ativo' => true, 'desativado_por' => null, 'desativado_em' => null, 'motivo_desativacao' => null])->save();

            AuditoriaUsuario::registrar($ator, $alvo, 'reativado');
        });
    }

    /** Apaga as sessões do usuário no banco: quem estiver logado cai na próxima requisição. */
    private function encerrarSessoes(User $alvo): void
    {
        DB::table('sessions')->where('user_id', $alvo->id)->delete();
    }

    private function exigirEquipeDoTecnico(Perfil $perfil, mixed $equipeId): void
    {
        if ($perfil === Perfil::Tecnico && ! $equipeId) {
            throw new RegraDeUsuarioException('Escolha a equipe do técnico.');
        }
    }

    /** O sistema nunca pode ficar sem gestor ativo: antes de tirar um, precisa existir outro. */
    private function exigirOutroGestorAtivo(User $alvo): void
    {
        $existeOutro = User::ativos()->where('perfil', Perfil::Gestor)->where('id', '!=', $alvo->id)->exists();

        if (! $existeOutro) {
            throw new RegraDeUsuarioException('O sistema precisa ter pelo menos um gestor ativo. Crie ou reative outro gestor antes.');
        }
    }

    private function bloquearSeProtegido(User $alvo): void
    {
        if ($alvo->ehProtegidoNaDemo()) {
            throw new RegraDeUsuarioException('Este é um usuário de demonstração e não pode ser alterado nem desativado na demo online.');
        }
    }
}

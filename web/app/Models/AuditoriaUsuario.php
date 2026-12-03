<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log de auditoria da gestão de usuários: quem (ator), o quê (acao), em quem (alvo) e quando (created_at). Só se grava, nunca se edita. */
class AuditoriaUsuario extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'auditoria_usuarios';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['detalhes' => 'array', 'ator_id' => 'integer', 'alvo_id' => 'integer'];
    }

    public function ator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ator_id');
    }

    public function alvo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'alvo_id');
    }

    public static function registrar(User $ator, User $alvo, string $acao, array $detalhes = []): self
    {
        return self::create(['ator_id' => $ator->id, 'alvo_id' => $alvo->id, 'acao' => $acao, 'detalhes' => $detalhes ?: null]);
    }

    public function rotulo(): string
    {
        return match ($this->acao) {
            'criado' => 'Usuário criado',
            'perfil_alterado' => 'Perfil alterado',
            'dados_alterados' => 'Dados alterados',
            'senha_redefinida' => 'Senha redefinida',
            'desativado' => 'Usuário desativado',
            'reativado' => 'Usuário reativado',
            default => $this->acao,
        };
    }

    /** Texto curto com o que mudou (nunca contém senhas). */
    public function resumo(): string
    {
        $d = $this->detalhes ?? [];

        return match ($this->acao) {
            'criado' => 'Perfil: '.($d['perfil'] ?? '—'),
            'perfil_alterado' => ($d['de'] ?? '—').' → '.($d['para'] ?? '—'),
            'dados_alterados' => 'Campos: '.implode(', ', $d['campos'] ?? []),
            'desativado' => 'Motivo: '.($d['motivo'] ?? '—'),
            default => '',
        };
    }
}

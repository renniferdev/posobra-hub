<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['chamado_id', 'usuario_id', 'acao', 'observacao', 'criado_em'])]
class HistoricoChamado extends Model
{
    use HasFactory;

    protected $table = 'historico_chamado';

    // A tabela só tem "criado_em" (sem created_at/updated_at), então desligamos os timestamps automáticos.
    public $timestamps = false;

    protected function casts(): array
    {
        return ['chamado_id' => 'integer', 'usuario_id' => 'integer', 'criado_em' => 'datetime'];
    }

    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    /** Quem fez a ação. A coluna é usuario_id, então informamos a chave estrangeira. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Separa o texto em [resumo, observação]. Só a mudança de prioridade grava as duas coisas
     * (resumo na 1ª linha, observação do usuário depois); nos outros registros tudo é "resumo".
     *
     * @return array{0: string, 1: ?string}
     */
    public function partes(): array
    {
        if ($this->acao !== 'mudanca_prioridade' || ! str_contains((string) $this->observacao, PHP_EOL)) {
            return [(string) $this->observacao, null];
        }

        [$resumo, $observacao] = explode(PHP_EOL, $this->observacao, 2);

        return [$resumo, $observacao];
    }

    /** Texto curto para a linha do tempo. */
    public function rotuloAcao(): string
    {
        return match ($this->acao) {
            'abertura' => 'Chamado aberto',
            'mudanca_status' => 'Status alterado',
            'mudanca_prioridade' => 'Prioridade alterada',
            'atribuicao' => 'Equipe atribuída',
            'observacao' => 'Observação',
            'vistoria' => 'Vistoria',
            default => ucfirst($this->acao),
        };
    }
}

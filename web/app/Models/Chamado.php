<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Enums\PrioridadeChamado;
use App\Enums\SlaSituacao;
use App\Enums\StatusChamado;
use App\Services\Sla\CalculadoraSla;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['unidade_id', 'categoria_id', 'prioridade', 'status', 'descricao', 'aberto_em', 'prazo_sla_em', 'concluido_em', 'equipe_id'])]
class Chamado extends Model
{
    use HasFactory;

    protected $table = 'chamados';

    protected function casts(): array
    {
        return [
            // O driver do SQL Server devolve números como texto ('7'). O cast garante int e comparações com === corretas.
            'unidade_id' => 'integer',
            'categoria_id' => 'integer',
            'equipe_id' => 'integer',
            'prioridade' => PrioridadeChamado::class,
            'status' => StatusChamado::class,
            'aberto_em' => 'datetime',
            'prazo_sla_em' => 'datetime',
            'concluido_em' => 'datetime',
        ];
    }

    // ---- Relacionamentos -------------------------------------------------

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    public function vistorias(): HasMany
    {
        return $this->hasMany(Vistoria::class)->orderBy('data_hora');
    }

    /** Linha do tempo: do mais recente para o mais antigo. */
    public function historico(): HasMany
    {
        return $this->hasMany(HistoricoChamado::class)->orderByDesc('criado_em')->orderByDesc('id');
    }

    // ---- Escopos: pedaços de consulta reaproveitáveis (Chamado::abertos()->vencidos()) ----

    /** Regra de visibilidade por perfil: o técnico só enxerga os chamados da sua equipe. */
    public function scopeVisiveisPara(Builder $query, User $usuario): void
    {
        if ($usuario->perfil === Perfil::Tecnico) {
            $usuario->equipe_id === null
                ? $query->whereRaw('1 = 0') // técnico sem equipe não vê nada
                : $query->where('chamados.equipe_id', $usuario->equipe_id);
        }
    }

    /** Chamados que ainda precisam de atendimento (abertos ou em atendimento). */
    public function scopeEmAndamento(Builder $query): void
    {
        $query->whereIn('chamados.status', array_map(fn (StatusChamado $s) => $s->value, StatusChamado::emAndamentoLista()));
    }

    /** Em andamento e com o prazo do SLA já passado. */
    public function scopeVencidos(Builder $query): void
    {
        $query->emAndamento()->where('chamados.prazo_sla_em', '<', now());
    }

    /** Em andamento e com o prazo vencendo nas próximas N horas (ainda não vencido). */
    public function scopeVencendoEm(Builder $query, int $horas = 24): void
    {
        $query->emAndamento()->whereBetween('chamados.prazo_sla_em', [now(), now()->addHours($horas)]);
    }

    // ---- Comportamento ----------------------------------------------------

    public function situacaoSla(): ?SlaSituacao
    {
        return app(CalculadoraSla::class)->situacao($this);
    }
}

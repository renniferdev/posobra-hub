<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['empreendimento_id', 'bloco', 'numero', 'cliente_id', 'ativo'])]
class Unidade extends Model
{
    use HasFactory;

    protected $table = 'unidades';

    protected function casts(): array
    {
        return ['empreendimento_id' => 'integer', 'cliente_id' => 'integer', 'ativo' => 'boolean'];
    }

    public function scopeAtivas(Builder $query): void
    {
        $query->where('unidades.ativo', true);
    }

    /**
     * Unidades que aparecem como opção em "novo chamado": a unidade e o empreendimento precisam estar ativos
     * e o cliente dono, se houver, também. Chamados antigos continuam ligados a elas normalmente.
     */
    public function scopeDisponiveisParaChamado(Builder $query): void
    {
        $query->where('unidades.ativo', true)
            ->whereHas('empreendimento', fn (Builder $q) => $q->where('ativo', true))
            ->where(fn (Builder $q) => $q->whereNull('cliente_id')
                ->orWhereHas('cliente', fn (Builder $c) => $c->where('ativo', true)));
    }

    /** Um chamado pertence a uma unidade. Contar os chamados mostra por que a unidade não é apagada. */
    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }

    /** A unidade pertence a um empreendimento. */
    public function empreendimento(): BelongsTo
    {
        return $this->belongsTo(Empreendimento::class);
    }

    /** E pode ter um cliente como dono (ou nenhum, se ainda não foi vendida). */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }
}

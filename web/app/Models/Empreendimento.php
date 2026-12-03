<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// O Laravel "pluraliza" nomes em inglês (Model -> models). Em português isso falha,
// por isso o nome da tabela é informado em $table nos models do projeto.
#[Fillable(['nome', 'cidade', 'uf', 'data_entrega', 'ativo'])]
class Empreendimento extends Model
{
    use HasFactory;

    protected $table = 'empreendimentos';

    protected function casts(): array
    {
        return ['data_entrega' => 'date', 'ativo' => 'boolean'];
    }

    /** A UF é sempre gravada em maiúsculas (mg -> MG). */
    protected function uf(): Attribute
    {
        return Attribute::set(fn (?string $valor) => mb_strtoupper(trim((string) $valor)));
    }

    public function scopeAtivos(Builder $query): void
    {
        $query->where('empreendimentos.ativo', true);
    }

    /** Um empreendimento tem muitas unidades. */
    public function unidades(): HasMany
    {
        return $this->hasMany(Unidade::class);
    }
}

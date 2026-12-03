<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['empreendimento_id', 'bloco', 'numero', 'cliente_id'])]
class Unidade extends Model
{
    use HasFactory;

    protected $table = 'unidades';

    protected function casts(): array
    {
        return ['empreendimento_id' => 'integer', 'cliente_id' => 'integer'];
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['chamado_id', 'equipe_id', 'data_hora', 'resultado'])]
class Vistoria extends Model
{
    use HasFactory;

    protected $table = 'vistorias';

    protected function casts(): array
    {
        return ['chamado_id' => 'integer', 'equipe_id' => 'integer', 'data_hora' => 'datetime'];
    }

    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }
}

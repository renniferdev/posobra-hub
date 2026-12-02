<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nome', 'prazo_sla_horas'])]
class Categoria extends Model
{
    use HasFactory;

    protected $table = 'categorias';

    protected function casts(): array
    {
        return ['prazo_sla_horas' => 'integer'];
    }
}

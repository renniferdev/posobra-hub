<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'cpf', 'email', 'telefone'])]
class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    /** Um cliente pode ser dono de várias unidades. */
    public function unidades(): HasMany
    {
        return $this->hasMany(Unidade::class);
    }
}

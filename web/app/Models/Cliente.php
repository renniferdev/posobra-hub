<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'cpf', 'email', 'telefone'])]
class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    /** CPF para exibir na tela: 12345678909 vira 123.456.789-09 (no banco ficam só os dígitos). */
    protected function cpfFormatado(): Attribute
    {
        return Attribute::get(fn () => preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $this->cpf));
    }

    /** Um cliente pode ser dono de várias unidades. */
    public function unidades(): HasMany
    {
        return $this->hasMany(Unidade::class);
    }
}

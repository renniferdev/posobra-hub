<?php

namespace App\Models;

use App\Support\Texto;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'cpf', 'email', 'telefone', 'ativo'])]
class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    /** No banco, CPF e telefone ficam só com dígitos; a máscara é só para exibir (e a entrada é limpa aqui). */
    protected function cpf(): Attribute
    {
        return Attribute::set(fn (?string $valor) => Texto::digitos($valor));
    }

    protected function telefone(): Attribute
    {
        return Attribute::set(fn (?string $valor) => Texto::digitos($valor));
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $valor) => mb_strtolower(trim((string) $valor)));
    }

    /** CPF para exibir na tela: 12345678909 vira 123.456.789-09. */
    protected function cpfFormatado(): Attribute
    {
        return Attribute::get(fn () => Texto::cpf($this->cpf));
    }

    /** Telefone para exibir: 31912345678 vira (31) 91234-5678. */
    protected function telefoneFormatado(): Attribute
    {
        return Attribute::get(fn () => Texto::telefone($this->telefone));
    }

    /** Só os ativos (as listas padrão e as opções de novo chamado). */
    public function scopeAtivos(Builder $query): void
    {
        $query->where('clientes.ativo', true);
    }

    /** Um cliente pode ser dono de várias unidades. */
    public function unidades(): HasMany
    {
        return $this->hasMany(Unidade::class);
    }
}

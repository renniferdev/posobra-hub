<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'regional'])]
class Equipe extends Model
{
    use HasFactory;

    protected $table = 'equipes';

    /** Os usuários (técnicos) que fazem parte da equipe. */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

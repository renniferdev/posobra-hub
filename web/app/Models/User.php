<?php

namespace App\Models;

use App\Enums\Perfil;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'perfil', 'equipe_id', 'ativo', 'deve_trocar_senha', 'criado_por'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Valores iniciais (o banco também tem estes padrões, mas o model recém-criado ainda não os leu). */
    protected $attributes = ['ativo' => true, 'deve_trocar_senha' => false];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'perfil' => Perfil::class,
            'equipe_id' => 'integer',
            'criado_por' => 'integer',
            'desativado_por' => 'integer',
            'ativo' => 'boolean',
            'deve_trocar_senha' => 'boolean',
            'desativado_em' => 'datetime',
        ];
    }

    /** A equipe do usuário (nula para gestor e atendente). */
    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    /** Quem desativou este usuário (a linha da tabela continua existindo, para o histórico). */
    public function desativadoPor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'desativado_por');
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('ativo', true);
    }

    /** Usuário de demonstração protegido: na demo online ninguém pode alterá-lo nem desativá-lo. */
    public function ehProtegidoNaDemo(): bool
    {
        return config('app.demo') && in_array($this->email, config('demo.emails_protegidos'), true);
    }

    /** Diz se o usuário tem um dos perfis informados. */
    public function temPerfil(Perfil ...$perfis): bool
    {
        return in_array($this->perfil, $perfis, true);
    }
}

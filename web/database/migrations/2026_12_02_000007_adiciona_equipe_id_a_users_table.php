<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nulo para quem não pertence a uma equipe (gestor e atendente). O técnico terá uma.
            $table->foreignId('equipe_id')->nullable()->after('perfil')->constrained('equipes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('equipe_id');
        });
    }
};

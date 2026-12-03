<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vistorias', function (Blueprint $table) {
            $table->id();
            // Se o chamado for apagado, as vistorias dele vão junto.
            $table->foreignId('chamado_id')->constrained('chamados')->cascadeOnDelete();
            $table->foreignId('equipe_id')->constrained('equipes');
            $table->dateTime('data_hora');
            $table->text('resultado')->nullable(); // vazio enquanto a vistoria não aconteceu
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vistorias');
    }
};

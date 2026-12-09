<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Renda (salário, 13º, extras). Meses sempre no 1º dia.
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->string('description');
            $table->bigInteger('amount'); // centavos
            $table->date('start_month');
            $table->boolean('recurring')->default(true); // true = todo mês a partir de start_month
            $table->date('end_month')->nullable();       // último mês (recorrente); null = sem fim
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};

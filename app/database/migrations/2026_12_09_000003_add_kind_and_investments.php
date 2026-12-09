<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tipo de gasto para a regra 50/30/20: essential (necessidade) | lifestyle (desejo) | null (sem classificação)
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('kind', 16)->nullable()->after('is_fixed');
        });

        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 32);              // caixinha, cdb, tesouro, acoes, fii, cripto, previdencia, outro
            $table->bigInteger('current_balance')->nullable(); // saldo atual informado (centavos); null = soma dos movimentos
            $table->date('balance_updated_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('investment_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investment_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 16);         // deposit (aporte) | withdraw (resgate)
            $table->bigInteger('amount');            // centavos, sempre positivo
            $table->date('moved_on');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['moved_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_movements');
        Schema::dropIfExists('investments');
        Schema::table('purchases', fn (Blueprint $t) => $t->dropColumn('kind'));
    }
};

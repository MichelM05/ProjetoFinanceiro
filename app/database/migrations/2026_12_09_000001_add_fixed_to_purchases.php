<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            // Gasto fixo: repete todo mês (uma "parcela" por fatura) até fixed_until (1º dia do último mês) ou para sempre
            $table->boolean('is_fixed')->default(false)->after('first_installment');
            $table->date('fixed_until')->nullable()->after('is_fixed');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['is_fixed', 'fixed_until']);
        });
    }
};

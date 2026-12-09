<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pessoas: contatos com quem há dívidas. Uma delas é "Eu" (is_me).
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_me')->default(false);
            $table->string('pix_key')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->timestamps();
        });

        // Fatura de um cartão em um mês (reference_month = dia 1 do mês).
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->date('reference_month');
            $table->timestamps();
            $table->unique(['card_id', 'reference_month']);
        });

        // De onde sai o dinheiro para pagar (Caixinha, 13º...).
        Schema::create('funding_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Compra no cartão. Valores em centavos, sempre por parcela.
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->date('purchase_date');
            $table->bigInteger('installment_amount');
            $table->unsignedSmallInteger('installments_total')->default(1);
            $table->unsignedSmallInteger('first_installment')->default(1);
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('funding_source_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->string('review_note')->nullable();
            $table->string('import_key')->nullable()->unique();
            $table->timestamps();
        });

        // Quem participa da compra e quanto (por parcela).
        // direction: self (minha parte), receivable (a pessoa me deve), payable (eu devo à pessoa).
        Schema::create('purchase_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->restrictOnDelete();
            $table->string('direction', 16);
            $table->bigInteger('amount');
            $table->timestamps();
        });

        // Cada parcela de uma compra caindo em uma fatura.
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_number');
            $table->bigInteger('amount');
            $table->timestamps();
            $table->unique(['purchase_id', 'installment_number']);
        });

        // Dívida entre mim e uma pessoa. Vem de uma parcela (invoice_item) ou é avulsa (empréstimo).
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained()->restrictOnDelete();
            $table->string('direction', 16); // receivable | payable
            $table->bigInteger('amount');
            $table->string('description');
            $table->date('occurred_on');
            $table->date('due_on');
            $table->foreignId('invoice_item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['person_id', 'direction', 'due_on']);
        });

        // Pagamentos (totais ou parciais) de uma dívida.
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount');
            $table->date('paid_on');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settlements', 'debts', 'invoice_items', 'purchase_shares', 'purchases',
            'categories', 'funding_sources', 'invoices', 'cards', 'people'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

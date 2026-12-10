<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Table des dépenses du cabinet (dans chaque base tenant isolée).
     */
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->string('title');
            $table->enum('category', [
                'loyer',
                'prothesiste',
                'fournitures',
                'salaires',
                'charges_fixes',
                'materiel',
                'impots',
                'autre',
            ])->default('fournitures');
            $table->decimal('amount', 10, 2);
            $table->date('expense_date');
            $table->enum('payment_method', [
                'especes',
                'cheque',
                'virement',
                'carte',
            ])->default('especes');
            $table->string('supplier_name')->nullable();
            $table->string('reference')->nullable();
            $table->string('receipt_path')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->index(['cabinet_id', 'expense_date']);
            $table->index(['category', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};

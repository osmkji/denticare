<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le suivi du coût total et le lien comptable `expense_id` sur `stock_movements`.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_movements', 'total_cost')) {
                $table->decimal('total_cost', 10, 2)->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('stock_movements', 'expense_id')) {
                $table->foreignId('expense_id')
                    ->nullable()
                    ->after('total_cost')
                    ->constrained('expenses')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movements', 'expense_id')) {
                $table->dropConstrainedForeignId('expense_id');
            }
            if (Schema::hasColumn('stock_movements', 'total_cost')) {
                $table->dropColumn('total_cost');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables de gestion du stock dentaire (dans chaque base tenant isolée).
     */
    public function up(): void
    {
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->enum('category', [
                'anesthesie',
                'hygiene_sterilisation',
                'restaurateur_composite',
                'endodontie',
                'chirurgie_implant',
                'orthodontie',
                'autre',
            ])->default('autre');
            $table->integer('quantity')->default(0);
            $table->integer('min_threshold')->default(5);
            $table->enum('unit', [
                'boite',
                'flacon',
                'seringue',
                'paquet',
                'unite',
            ])->default('boite');
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('supplier_name')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'category']);
            $table->index(['expiry_date']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->enum('type', ['in', 'out', 'expired']);
            $table->integer('quantity');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['stock_item_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_items');
    }
};

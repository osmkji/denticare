<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->nullable()->constrained('cabinets')->cascadeOnDelete();
            $table->string('name');
            $table->string('dosage')->nullable();
            $table->string('form')->nullable(); // Comprimé, Gélule, Solution, Bain de bouche
            $table->string('default_posology'); // Ex: 1 comprimé matin et soir
            $table->string('duration')->nullable(); // Ex: 6 jours
            $table->string('instructions')->nullable(); // Ex: Au milieu des repas
            $table->string('category')->default('Général'); // Antibiotique, Antalgique, Anti-inflammatoire, Bain de bouche
            $table->timestamps();
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('dentist_id')->constrained('users')->cascadeOnDelete();
            $table->date('prescribed_at');
            $table->json('items'); // Tableau des médicaments avec posologies
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'patient_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('medications');
    }
};


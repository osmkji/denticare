<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->string('name');
            $table->string('dosage')->nullable();
            $table->string('form')->nullable();
            $table->string('default_posology');
            $table->string('duration')->nullable();
            $table->string('instructions')->nullable();
            $table->string('category')->default('Général');
            $table->timestamps();
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->unsignedBigInteger('dentist_id')->nullable()->index();
            $table->date('prescribed_at');
            $table->json('items');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'patient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('medications');
    }
};

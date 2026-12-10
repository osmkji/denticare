<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dental_acts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->unsignedBigInteger('dentist_id')->nullable()->index();
            $table->string('tooth_number', 5)->nullable();
            $table->enum('act_type', [
                'healthy',
                'caries',
                'composite',
                'endo',
                'extraction',
                'crown',
                'implant',
                'absent',
                'scaling',
            ])->default('healthy');
            $table->string('description');
            $table->text('clinical_notes')->nullable();
            $table->decimal('price', 10, 2)->default(0.00);
            $table->enum('status', ['planned', 'completed'])->default('planned');
            $table->date('performed_at')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'patient_id']);
            $table->index(['patient_id', 'tooth_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_acts');
    }
};

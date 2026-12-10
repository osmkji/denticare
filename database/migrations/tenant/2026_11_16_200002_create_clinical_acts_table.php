<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_acts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->unsignedBigInteger('dentist_id')->nullable()->index();
            $table->string('code')->nullable();
            $table->string('description');
            $table->string('tooth_number')->nullable();
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['planned', 'in_progress', 'validated'])->default('validated');
            $table->dateTime('performed_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'performed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_acts');
    }
};

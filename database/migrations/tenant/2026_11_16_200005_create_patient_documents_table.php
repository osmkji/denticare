<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable()->index();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path');
            $table->enum('type', ['xray', 'photo', 'other'])->default('other');
            $table->timestamps();

            $table->index(['cabinet_id', 'patient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_documents');
    }
};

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
        Schema::table('cabinets', function (Blueprint $table) {
            $table->string('brand_color', 7)->default('#0f4c5c')->after('logo_path');
            $table->string('secondary_color', 7)->default('#2a9d8f')->after('brand_color');
            $table->string('stamp_signature_path')->nullable()->after('secondary_color');
            $table->string('inpe_number')->nullable()->after('stamp_signature_path');
            $table->string('ice_number')->nullable()->after('inpe_number');
            $table->string('website')->nullable()->after('ice_number');
            $table->string('email')->nullable()->after('website');
            $table->string('specialty')->nullable()->after('email');
            $table->text('document_footer')->nullable()->after('specialty');
            $table->enum('template_style', ['classic', 'modern', 'minimal'])->default('modern')->after('document_footer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cabinets', function (Blueprint $table) {
            $table->dropColumn([
                'brand_color',
                'secondary_color',
                'stamp_signature_path',
                'inpe_number',
                'ice_number',
                'website',
                'email',
                'specialty',
                'document_footer',
                'template_style',
            ]);
        });
    }
};

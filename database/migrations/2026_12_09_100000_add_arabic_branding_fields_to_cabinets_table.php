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
            if (! Schema::hasColumn('cabinets', 'name_ar')) {
                $table->string('name_ar')->nullable()->after('name');
            }
            if (! Schema::hasColumn('cabinets', 'specialty_ar')) {
                $table->string('specialty_ar')->nullable()->after('specialty');
            }
            if (! Schema::hasColumn('cabinets', 'address_ar')) {
                $table->text('address_ar')->nullable()->after('address');
            }
            if (! Schema::hasColumn('cabinets', 'city_ar')) {
                $table->string('city_ar')->nullable()->after('city');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cabinets', function (Blueprint $table) {
            $columns = array_filter(
                ['name_ar', 'specialty_ar', 'address_ar', 'city_ar'],
                fn (string $col) => Schema::hasColumn('cabinets', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};

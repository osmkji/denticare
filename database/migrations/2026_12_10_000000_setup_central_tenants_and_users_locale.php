<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('cabinets') && ! Schema::hasTable('tenants')) {
            Schema::rename('cabinets', 'tenants');
        }

        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                if (! Schema::hasColumn('tenants', 'slug')) {
                    $table->string('slug')->nullable()->unique()->after('name');
                }
                if (! Schema::hasColumn('tenants', 'database_name')) {
                    $table->string('database_name')->nullable()->unique()->after('slug');
                }
            });

            // Backfill slug and database_name for existing tenants if any
            $existingTenants = DB::table('tenants')->get(['id', 'name', 'slug', 'database_name']);
            foreach ($existingTenants as $tenant) {
                $updates = [];
                if (empty($tenant->slug)) {
                    $updates['slug'] = Str::slug($tenant->name ?: 'cabinet') . '-' . $tenant->id;
                }
                if (empty($tenant->database_name)) {
                    $driver = config('database.connections.central.driver', config('database.default', 'sqlite'));
                    $updates['database_name'] = $driver === 'sqlite'
                        ? "cabinet_{$tenant->id}.sqlite"
                        : "denticare_cabinet_{$tenant->id}";
                }
                if (! empty($updates)) {
                    DB::table('tenants')->where('id', $tenant->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('users')) {
            $hasCabinetId = Schema::hasColumn('users', 'cabinet_id');

            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'tenant_id')) {
                    $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
                }
                if (! Schema::hasColumn('users', 'locale')) {
                    $table->enum('locale', ['fr', 'ar', 'en'])->default('fr')->after('permissions');
                }
            });

            if ($hasCabinetId) {
                DB::table('users')->whereNull('tenant_id')->update([
                    'tenant_id' => DB::raw('cabinet_id'),
                ]);

                Schema::table('users', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('cabinet_id');
                });
            }

            Schema::table('users', function (Blueprint $table) {
                $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'tenant_id')) {
                    $table->dropConstrainedForeignId('tenant_id');
                }
                if (Schema::hasColumn('users', 'locale')) {
                    $table->dropColumn('locale');
                }
            });
        }

        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                $cols = array_filter(['slug', 'database_name'], fn (string $c) => Schema::hasColumn('tenants', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });

            if (! Schema::hasTable('cabinets')) {
                Schema::rename('tenants', 'cabinets');
            }
        }
    }
};

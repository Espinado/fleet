<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('trip_steps') && ! Schema::hasColumn('trip_steps', 'region_id')) {
            Schema::table('trip_steps', function (Blueprint $table) {
                $table->unsignedBigInteger('region_id')->nullable()->after('country_id');
            });
        }

        if (Schema::hasTable('order_steps') && ! Schema::hasColumn('order_steps', 'region_id')) {
            Schema::table('order_steps', function (Blueprint $table) {
                $table->unsignedBigInteger('region_id')->nullable()->after('country_id');
            });
        }

        if (Schema::hasTable('clients') && ! Schema::hasColumn('clients', 'jur_region_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->unsignedBigInteger('jur_region_id')->nullable()->after('jur_country_id');
            });
        }

        if (Schema::hasTable('clients') && ! Schema::hasColumn('clients', 'fiz_region_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->unsignedBigInteger('fiz_region_id')->nullable()->after('fiz_country_id');
            });
        }

        if (Schema::hasTable('drivers') && ! Schema::hasColumn('drivers', 'declared_region_id')) {
            Schema::table('drivers', function (Blueprint $table) {
                $table->unsignedBigInteger('declared_region_id')->nullable()->after('declared_country_id');
            });
        }

        if (Schema::hasTable('drivers') && ! Schema::hasColumn('drivers', 'actual_region_id')) {
            Schema::table('drivers', function (Blueprint $table) {
                $table->unsignedBigInteger('actual_region_id')->nullable()->after('actual_country_id');
            });
        }

        // Маршрут рейса хранится в trip_steps (origin/destination_* удалены из trips в cleanup_structure).
    }

    public function down(): void
    {
        if (Schema::hasTable('trip_steps') && Schema::hasColumn('trip_steps', 'region_id')) {
            Schema::table('trip_steps', function (Blueprint $table) {
                $table->dropColumn('region_id');
            });
        }

        if (Schema::hasTable('order_steps') && Schema::hasColumn('order_steps', 'region_id')) {
            Schema::table('order_steps', function (Blueprint $table) {
                $table->dropColumn('region_id');
            });
        }

        if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'jur_region_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('jur_region_id');
            });
        }

        if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'fiz_region_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('fiz_region_id');
            });
        }

        if (Schema::hasTable('drivers') && Schema::hasColumn('drivers', 'declared_region_id')) {
            Schema::table('drivers', function (Blueprint $table) {
                $table->dropColumn('declared_region_id');
            });
        }

        if (Schema::hasTable('drivers') && Schema::hasColumn('drivers', 'actual_region_id')) {
            Schema::table('drivers', function (Blueprint $table) {
                $table->dropColumn('actual_region_id');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('name');
            $table->string('iso', 3);
            $table->string('phone_code', 10)->nullable();
            $table->timestamps();

            $table->index('iso');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};

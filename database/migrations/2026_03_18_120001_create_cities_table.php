<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('country_id');
            $table->unsignedInteger('local_id')->comment('Per-country id from config/API');
            $table->unsignedBigInteger('region_id')->nullable();
            $table->string('name');
            $table->timestamps();

            $table->unique(['country_id', 'local_id']);
            $table->index('country_id');
            $table->foreign('region_id')->references('id')->on('regions')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};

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
        Schema::create('optimization_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('optimization_assets')->cascadeOnDelete();
            $table->string('variant_key');
            $table->json('settings')->nullable();
            $table->string('output_path');
            $table->unsignedBigInteger('output_size');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('optimization_variants');
    }
};

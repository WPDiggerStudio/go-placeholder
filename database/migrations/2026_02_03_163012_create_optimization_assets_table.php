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
        Schema::create('optimization_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('session_id')->nullable()->constrained('optimization_sessions')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('optimization_sites')->nullOnDelete();

            $table->string('original_name');
            $table->string('original_mime');
            $table->unsignedBigInteger('original_size');
            $table->string('original_ext');
            $table->string('original_path');
            $table->string('original_checksum')->nullable();
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();

            $table->string('output_format')->nullable();
            $table->string('output_path')->nullable();
            $table->unsignedBigInteger('output_size')->nullable();
            $table->integer('savings_percent')->nullable();

            $table->string('status')->default('queued'); // queued, processing, done, failed, skipped
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('attempts')->default(0);
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('optimization_assets');
    }
};

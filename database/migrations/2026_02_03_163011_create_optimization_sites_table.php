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
        Schema::create('optimization_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('optimization_accounts')->cascadeOnDelete();
            $table->string('url');
            $table->string('public_key')->unique();
            $table->string('secret_hash');
            $table->string('status')->default('active');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('optimization_sites');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sso_auth_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code_hash', 128)->unique();
            $table->uuid('user_id');
            $table->string('client_id', 100);
            $table->string('redirect_uri', 255);
            $table->string('code_challenge', 128);
            $table->string('code_challenge_method', 16)->default('S256');
            $table->string('nonce', 120)->nullable();
            $table->string('sid', 80);
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_auth_codes');
    }
};

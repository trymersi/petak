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
        Schema::create('users', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('phone_e164', 16)->unique();
            $table->string('name', 120)->nullable();
            $table->string('username', 40)->nullable()->unique();
            $table->jsonb('roles')->default('["buyer"]');
            $table->string('status', 10)->default('active'); // active|limited|banned
            $table->timestampTz('ktp_verified_at')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->softDeletesTz();
            $table->timestampsTz();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUlid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};

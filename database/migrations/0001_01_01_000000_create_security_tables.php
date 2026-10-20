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
        // IT staff who sign in. active_yn = 0 means deactivated: they can't sign in.
        Schema::create('security.users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 255);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 20)->default('staff');
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->standardColumns();

            $table->unique('email', 'ux_users_email');
        });

        Schema::create('security.password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 255)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('security.sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index('ix_sessions_user_id');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index('ix_sessions_last_activity');
        });

        Schema::create('security.personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable', 'ix_personal_access_tokens_tokenable');
            $table->text('name');
            $table->string('token', 64);
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index('ix_personal_access_tokens_expires_at');
            $table->timestamps();

            $table->unique('token', 'ux_personal_access_tokens_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security.personal_access_tokens');
        Schema::dropIfExists('security.sessions');
        Schema::dropIfExists('security.password_reset_tokens');

        Schema::table('security.users', function (Blueprint $table) {
            $table->dropForeign('fk_users_created_by');
            $table->dropForeign('fk_users_updated_by');
        });
        Schema::dropIfExists('security.users');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Append-only, so it is the one business table without the standard columns:
     * rows are never updated or deactivated, user_id is the actor and created_at
     * the moment it happened.
     */
    public function up(): void
    {
        Schema::create('audit.audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event', 60);
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('description', 500);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('event', 'ix_audit_logs_event');
            $table->index(['auditable_type', 'auditable_id'], 'ix_audit_logs_auditable');
            $table->index('user_id', 'ix_audit_logs_user_id');
            $table->index('created_at', 'ix_audit_logs_created_at');

            $table->foreign('user_id', 'fk_audit_logs_user')
                ->references('id')->on('security.users')
                ->noActionOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit.audit_logs');
    }
};

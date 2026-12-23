<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('actor_user_id')->nullable();
            $table->string('action', 120);
            $table->string('resource_type', 100);
            $table->uuid('resource_id')->nullable();
            $table->string('application_code', 50);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['actor_user_id', 'created_at'], 'idx_audit_actor');
            $table->index(['resource_type', 'resource_id'], 'idx_audit_resource');
            $table->index(['application_code', 'action', 'created_at'], 'idx_audit_app_action');

            $table->foreign('actor_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->string('channel', 30)->default('in_app');
            $table->string('title', 190);
            $table->text('message');
            $table->text('action_url')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'read_at', 'created_at'], 'idx_notifications_user_unread');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('integration_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event_name', 150);
            $table->string('source_application', 50);
            $table->uuid('aggregate_id');
            $table->string('schema_version', 20)->default('1.0');
            $table->json('payload');
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['status', 'occurred_at'], 'idx_events_status_occurred');
            $table->index(['event_name', 'aggregate_id'], 'idx_events_name_aggregate');
            $table->index(['source_application', 'created_at'], 'idx_events_source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_events');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
    }
};

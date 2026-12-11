<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qa_defects', function (Blueprint $table): void {
            $table->string('business_rule_id', 40)->nullable()->after('code');
            $table->text('stack_trace')->nullable()->after('actual');
            $table->string('trello_card_url', 255)->nullable()->after('screenshot_path');
        });

        Schema::table('qa_test_runs', function (Blueprint $table): void {
            $table->string('cache_mode', 20)->default('normal')->after('runner_type');
            $table->float('flake_rate')->default(0)->after('pass_rate');
        });

        Schema::create('qa_scheduled_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('environment', 20)->default('live');
            $table->string('runner_type', 40)->default('deploy_check');
            $table->string('cache_mode', 20)->default('normal');
            $table->string('cron_expression', 60);
            $table->string('schedule_label', 120);
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('qa_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('actor_name', 100);
            $table->string('actor_role', 40)->default('QA Engineer');
            $table->string('action', 60);
            $table->string('target_type', 60)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('summary', 255);
            $table->text('details')->nullable();
            $table->timestamps();
        });

        Schema::create('qa_webhook_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('channel', 20)->default('slack');
            $table->string('webhook_url', 500);
            $table->boolean('trigger_no_go')->default(true);
            $table->boolean('trigger_regression')->default(true);
            $table->boolean('trigger_pass_rate')->default(true);
            $table->boolean('trigger_scheduled_fail')->default(true);
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_triggered_at')->nullable();
            $table->string('last_status', 60)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_webhook_rules');
        Schema::dropIfExists('qa_audit_logs');
        Schema::dropIfExists('qa_scheduled_jobs');

        Schema::table('qa_test_runs', function (Blueprint $table): void {
            $table->dropColumn(['cache_mode', 'flake_rate']);
        });

        Schema::table('qa_defects', function (Blueprint $table): void {
            $table->dropColumn(['business_rule_id', 'stack_trace', 'trello_card_url']);
        });
    }
};

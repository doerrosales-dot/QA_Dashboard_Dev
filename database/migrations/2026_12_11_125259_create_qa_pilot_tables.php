<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_test_runs', function (Blueprint $table) {
            $table->id();
            $table->string('environment', 24);
            $table->string('runner_type', 40);
            $table->string('command', 255);
            $table->string('status', 24)->default('passed');
            $table->string('gate', 20)->default('GO');
            $table->unsignedInteger('total_tests')->default(0);
            $table->unsignedInteger('passed_tests')->default(0);
            $table->unsignedInteger('failed_tests')->default(0);
            $table->decimal('pass_rate', 5, 2)->default(100.00);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('critical_count')->default(0);
            $table->unsignedInteger('major_count')->default(0);
            $table->unsignedInteger('minor_count')->default(0);
            $table->boolean('cloudflare_challenged')->default(false);
            $table->json('suites_json')->nullable();
            $table->longText('log_output')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('qa_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qa_test_run_id')->nullable()->constrained('qa_test_runs')->nullOnDelete();
            $table->string('code', 40);
            $table->string('title', 200);
            $table->string('suite', 60);
            $table->string('environment', 24)->default('live');
            $table->string('url', 255);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('expected');
            $table->text('actual');
            $table->text('root_cause')->nullable();
            $table->string('severity', 20)->default('Major');
            $table->string('ownership', 40)->default('Frontend - PSLite');
            $table->string('status', 30)->default('Open');
            $table->boolean('cloudflare_flagged')->default(false);
            $table->timestamp('sla_due_at')->nullable();
            $table->timestamps();
        });

        Schema::create('qa_sign_offs', function (Blueprint $table) {
            $table->id();
            $table->string('release_tag', 80);
            $table->string('environment', 24)->default('live');
            $table->string('reviewer_name', 120);
            $table->string('decision', 20)->default('GO');
            $table->json('checklist_json');
            $table->text('notes')->nullable();
            $table->timestamp('signed_at');
            $table->timestamps();
        });

        Schema::create('qa_pilot_milestones', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('week');
            $table->string('week_title', 120);
            $table->string('title', 240);
            $table->string('owner', 80);
            $table->boolean('completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_pilot_milestones');
        Schema::dropIfExists('qa_sign_offs');
        Schema::dropIfExists('qa_defects');
        Schema::dropIfExists('qa_test_runs');
    }
};

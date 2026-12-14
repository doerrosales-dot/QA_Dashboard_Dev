<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_bug_reports', function (Blueprint $table) {
            $table->id();
            $table->string('test_case_id', 120);
            $table->string('module_feature', 255);
            $table->text('description')->nullable();
            $table->string('status', 40)->default('Failed');
            $table->text('page_link')->nullable();
            $table->text('test_procedure')->nullable();
            $table->text('expected_result')->nullable();
            $table->text('actual_result')->nullable();
            $table->text('conclusion')->nullable();
            $table->string('environment', 120)->nullable();
            $table->string('tester', 120)->nullable();
            $table->date('test_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('test_case_id');
            $table->index('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_bug_reports');
    }
};

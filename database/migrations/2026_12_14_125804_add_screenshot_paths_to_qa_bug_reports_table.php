<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qa_bug_reports', function (Blueprint $table) {
            $table->json('screenshot_paths')->nullable()->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('qa_bug_reports', function (Blueprint $table) {
            $table->dropColumn('screenshot_paths');
        });
    }
};
